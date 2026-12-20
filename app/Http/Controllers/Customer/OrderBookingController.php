<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use App\Support\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** PBI 11: formulir pemesanan + kunci slot. */
class OrderBookingController extends Controller
{
    public function create(TimeSlot $timeSlot): View|RedirectResponse
    {
        $profile = $timeSlot->therapistProfile()
            ->with('user:id,name,is_active')
            ->firstOrFail();

        abort_unless(
            $profile->status === 'approved' && $profile->user->is_active,
            404
        );

        if (! TimeSlot::bookable()->whereKey($timeSlot->id)->exists()) {
            return redirect()->route('therapists.show', $profile)
                ->with('error', 'Slot ini sudah tidak tersedia. Silakan pilih slot lain.');
        }

        return view('orders.create', [
            'timeSlot' => $timeSlot,
            'profile' => $profile,
            'services' => $this->eligibleServices($profile, $timeSlot),
            'areas' => $this->eligibleAreas($profile),
            'dpPercent' => $this->dpPercent(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $order = DB::transaction(
            fn () => $this->bookOrder($request, $data)
        );

        return redirect()->route('orders.show', $order)
            ->with('success', 'Pesanan berhasil dibuat dan menunggu persetujuan terapis.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function bookOrder(
        StoreOrderRequest $request,
        array $data
    ): Order {
        $slot = $this->lockBookableSlot((int) $data['time_slot_id']);
        $profile = $this->resolveActiveTherapist($slot);

        $service = $this->resolveEligibleService(
            $profile,
            $slot,
            (int) $data['service_id']
        );

        $area = $this->resolveEligibleArea(
            $profile,
            (int) $data['service_area_id']
        );

        $order = $this->createBookedOrder(
            $request,
            $data,
            compact('slot', 'profile', 'service', 'area')
        );

        $this->markSlotAsBooked($slot);
        $this->saveCustomerLocation($request, $area, $data);
        $this->recordOrderCreation($order);

        return $order;
    }

    private function markSlotAsBooked(TimeSlot $slot): void
    {
        $slot->update(['status' => 'booked']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveCustomerLocation(
        StoreOrderRequest $request,
        mixed $area,
        array $data
    ): void {
        if (! $request->boolean('save_location')) {
            return;
        }

        // PPLKELC-30: koordinat ikut tersimpan di profil bersama wilayah dan alamat.
        $request->user()->forceFill([
            'saved_service_area_id' => $area->id,
            'saved_address' => $data['service_address'],
            'saved_latitude' => $data['service_latitude'],
            'saved_longitude' => $data['service_longitude'],
        ])->save();
    }

    private function recordOrderCreation(Order $order): void
    {
        // Alamat, koordinat, dan catatan sengaja tidak masuk audit log (data pribadi).
        AuditTrail::record(
            'order.created',
            'order',
            $order->id,
            null,
            $order->only([
                'order_number',
                'status',
                'time_slot_id',
                'total_amount',
                'down_payment_amount',
            ])
        );
    }

    private function lockBookableSlot(int $slotId): TimeSlot
    {
        $slot = TimeSlot::bookable()
            ->whereKey($slotId)
            ->lockForUpdate()
            ->first();

        if (! $slot) {
            throw ValidationException::withMessages([
                'time_slot_id' => 'Slot ini sudah tidak tersedia. Silakan pilih slot lain.',
            ]);
        }

        return $slot;
    }

    private function resolveActiveTherapist(
        TimeSlot $slot
    ): TherapistProfile {
        $profile = $slot->therapistProfile()
            ->with('user:id,name,is_active')
            ->firstOrFail();

        abort_unless(
            $profile->status === 'approved' && $profile->user->is_active,
            404
        );

        return $profile;
    }

    private function resolveEligibleService(
        TherapistProfile $profile,
        TimeSlot $slot,
        int $serviceId
    ): Service {
        $service = $this->eligibleServices($profile, $slot)
            ->firstWhere('id', $serviceId);

        if (! $service) {
            throw ValidationException::withMessages([
                'service_id' => 'Layanan ini tidak tersedia untuk slot yang dipilih.',
            ]);
        }

        return $service;
    }

    private function resolveEligibleArea(
        TherapistProfile $profile,
        int $areaId
    ): mixed {
        $area = $this->eligibleAreas($profile)
            ->firstWhere('id', $areaId);

        if (! $area) {
            throw ValidationException::withMessages([
                'service_area_id' => 'Terapis tidak melayani wilayah yang dipilih.',
            ]);
        }

        return $area;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param array{
     *     slot: TimeSlot,
     *     profile: TherapistProfile,
     *     service: Service,
     *     area: mixed
     * } $context
     */
    private function createBookedOrder(
        StoreOrderRequest $request,
        array $data,
        array $context
    ): Order {
        $amounts = $this->calculateBookingAmounts(
            $context['service'],
            $context['area']
        );

        $order = new Order([
            'order_number' => $this->newOrderNumber(),
            'customer_id' => $request->user()->id,
            'therapist_profile_id' => $context['profile']->id,
            'service_id' => $context['service']->id,
            'time_slot_id' => $context['slot']->id,
            'booking_date' => $context['slot']->slot_date,
            'booking_time' => $context['slot']->start_time,
            'duration_minutes' => $context['service']->pivot->duration_minutes,
            'service_address' => $data['service_address'],
            'notes' => $data['notes'] ?? null,
            'total_amount' => $amounts['total'],
            'down_payment_amount' => $amounts['down_payment'],
            'remaining_amount' => $amounts['remaining'],
            'commission_percent' => (float) PlatformSetting::get(
                'platform_commission_percent',
                10
            ),
            'status' => 'pending_approval',
        ]);

        // PPLKELC-30: titik lokasi dari peta OSM.
        $order->forceFill([
            'service_latitude' => $data['service_latitude'],
            'service_longitude' => $data['service_longitude'],
        ])->save();

        return $order;
    }

    /**
     * @return array{
     *     total: float,
     *     down_payment: float,
     *     remaining: float
     * }
     */
    private function calculateBookingAmounts(
        Service $service,
        mixed $area
    ): array {
        $total = (float) $service->pivot->price
            + (float) $area->pivot->transport_fee;

        $downPayment = round(
            $total * $this->dpPercent() / 100,
            2
        );

        return [
            'total' => $total,
            'down_payment' => $downPayment,
            'remaining' => $total - $downPayment,
        ];
    }

    public function show(Order $order): View
    {
        abort_unless($order->customer_id === auth()->id(), 403);

        $order->load([
            'therapistProfile.user:id,name',
            'service:id,name',
        ]);

        return view('orders.show', ['order' => $order]);
    }

    private function eligibleServices(
        TherapistProfile $profile,
        TimeSlot $slot
    ): Collection {
        $slotMinutes = (int) Carbon::parse($slot->start_time)
            ->diffInMinutes(Carbon::parse($slot->end_time));

        return $profile->services()
            ->wherePivot('is_offered', true)
            ->where('services.is_active', true)
            ->orderBy('services.name')
            ->get()
            ->filter(
                fn (Service $s) => (int) $s->pivot->duration_minutes <= $slotMinutes
            )
            ->values();
    }

    private function eligibleAreas(
        TherapistProfile $profile
    ): Collection {
        return $profile->serviceAreas()
            ->where('service_areas.is_active', true)
            ->orderBy('service_areas.district')
            ->get();
    }

    private function dpPercent(): int
    {
        return (int) PlatformSetting::get(
            'min_down_payment_percent',
            30
        );
    }

    private function newOrderNumber(): string
    {
        do {
            $number = 'PN-'.now()->format('Ymd').'-'
                .Str::upper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
