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
        $profile = $timeSlot->therapistProfile()->with('user:id,name,is_active')->firstOrFail();
        abort_unless($profile->status === 'approved' && $profile->user->is_active, 404);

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

        $order = DB::transaction(function () use ($data, $request) {
            // Kunci baris slot supaya dua pelanggan tidak bisa memesan slot yang sama.
            $slot = TimeSlot::bookable()->whereKey($data['time_slot_id'])->lockForUpdate()->first();

            if (! $slot) {
                throw ValidationException::withMessages([
                    'time_slot_id' => 'Slot ini sudah tidak tersedia. Silakan pilih slot lain.',
                ]);
            }

            $profile = $slot->therapistProfile()->with('user:id,is_active')->firstOrFail();
            abort_unless($profile->status === 'approved' && $profile->user->is_active, 404);

            $service = $this->eligibleServices($profile, $slot)->firstWhere('id', (int) $data['service_id']);
            if (! $service) {
                throw ValidationException::withMessages([
                    'service_id' => 'Layanan ini tidak tersedia untuk slot yang dipilih.',
                ]);
            }

            $area = $this->eligibleAreas($profile)->firstWhere('id', (int) $data['service_area_id']);
            if (! $area) {
                throw ValidationException::withMessages([
                    'service_area_id' => 'Terapis tidak melayani wilayah yang dipilih.',
                ]);
            }

            // total = tarif + transport, DP sesuai pengaturan platform, sisa = total - DP
            $total = (float) $service->pivot->price + (float) $area->pivot->transport_fee;
            $dp = round($total * $this->dpPercent() / 100, 2);
            // Komisi dikunci saat pesan, supaya perubahan pengaturan nanti tidak memengaruhi pesanan ini.
            $commissionPercent = (float) PlatformSetting::get('platform_commission_percent', 10);

            $order = Order::create([
                'order_number' => $this->newOrderNumber(),
                'customer_id' => $request->user()->id,
                'therapist_profile_id' => $profile->id,
                'service_id' => $service->id,
                'time_slot_id' => $slot->id,
                'booking_date' => $slot->slot_date,
                'booking_time' => $slot->start_time,
                'duration_minutes' => $service->pivot->duration_minutes,
                'service_address' => $data['service_address'],
                'notes' => $data['notes'] ?? null,
                'total_amount' => $total,
                'down_payment_amount' => $dp,
                'remaining_amount' => $total - $dp,
                'commission_percent' => $commissionPercent,
                'status' => 'pending_approval',
            ]);

            $slot->update(['status' => 'booked']);

            // R1: simpan wilayah + alamat supaya pesanan berikutnya tidak perlu diisi ulang.
            if ($request->boolean('save_location')) {
                $request->user()->update([
                    'saved_service_area_id' => $area->id,
                    'saved_address' => $data['service_address'],
                ]);
            }

            // Alamat dan catatan sengaja tidak masuk audit log (data pribadi).
            AuditTrail::record('order.created', 'order', $order->id, null, $order->only([
                'order_number', 'status', 'time_slot_id', 'total_amount', 'down_payment_amount',
            ]));

            return $order;
        });

        return redirect()->route('orders.show', $order)
            ->with('success', 'Pesanan berhasil dibuat dan menunggu persetujuan terapis.');
    }

    public function show(Order $order): View
    {
        abort_unless($order->customer_id === auth()->id(), 403);

        $order->load(['therapistProfile.user:id,name', 'service:id,name']);

        return view('orders.show', ['order' => $order]);
    }

    private function eligibleServices(TherapistProfile $profile, TimeSlot $slot): Collection
    {
        $slotMinutes = (int) Carbon::parse($slot->start_time)->diffInMinutes(Carbon::parse($slot->end_time));

        return $profile->services()
            ->wherePivot('is_offered', true)
            ->where('services.is_active', true)
            ->orderBy('services.name')
            ->get()
            ->filter(fn (Service $s) => (int) $s->pivot->duration_minutes <= $slotMinutes)
            ->values();
    }

    private function eligibleAreas(TherapistProfile $profile): Collection
    {
        return $profile->serviceAreas()
            ->where('service_areas.is_active', true)
            ->orderBy('service_areas.district')
            ->get();
    }

    private function dpPercent(): int
    {
        return (int) PlatformSetting::get('min_down_payment_percent', 30);
    }

    private function newOrderNumber(): string
    {
        do {
            $number = 'PN-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
