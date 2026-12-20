<?php

namespace App\Http\Controllers\Therapist;

use App\Models\Order;
use App\Services\OrderCancellationService;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends TherapistPortalController
{
    private const ORDER_ALREADY_PROCESSED = 'Pesanan ini sudah diproses.';

    public function index(Request $request): View
    {
        $profile = $this->profile($request);

        $orders = Order::query()
            ->with(['customer', 'service'])
            ->withExists($this->dpPaidFlag())
            ->where('therapist_profile_id', $profile->id)
            ->where('status', 'pending_approval')
            ->orderBy('booking_date')
            ->orderBy('booking_time')
            ->get();

        // PBI 19: pesanan terkonfirmasi hari ini, untuk tombol "Saya sudah tiba".
        // PPLKELC-34: urut tanggal lalu jam (jadwal terdekat dulu), termasuk sesi berjalan dari hari sebelumnya.
        $todayOrders = Order::query()
            ->with(['customer', 'service'])
            ->where('therapist_profile_id', $profile->id)
            ->where(function ($query) {
                $query->where(function ($hariIni) {
                    $hariIni->where('status', 'confirmed')
                        ->whereDate('booking_date', now(Order::TIMEZONE)->toDateString());
                })->orWhereIn('status', ['therapist_arrived', 'in_progress']);
            })
            ->orderBy('booking_date')
            ->orderBy('booking_time')
            ->get();

        // PBI 20: semua pesanan terkonfirmasi, untuk pembatalan darurat.
        $confirmedOrders = Order::query()
            ->with(['customer', 'service'])
            ->where('therapist_profile_id', $profile->id)
            ->where('status', 'confirmed')
            ->orderBy('booking_date')
            ->orderBy('booking_time')
            ->get();

        $request->validate(['filter' => ['nullable', Rule::in(array_keys(self::FILTERS))]]);
        $filter = $request->query('filter');

        $filteredOrders = $filter ? $this->filteredOrders($profile->id, $filter) : null;

        return view('therapists.orders.index', [
            'orders' => $orders,
            'todayOrders' => $todayOrders,
            'confirmedOrders' => $confirmedOrders,
            'filters' => self::FILTERS,
            'filter' => $filter,
            'filteredOrders' => $filteredOrders,
            'statusLabels' => self::STATUS_LABELS,
        ]);
    }

    /** R4 — Filter pesanan di dasbor terapis. */
    public const FILTERS = [
        'hari-ini' => 'Hari ini',
        'besok' => 'Besok',
        'belum-disetujui' => 'Belum disetujui',
        'ditolak' => 'Ditolak',
    ];

    public const STATUS_LABELS = [
        'pending_approval' => 'Menunggu persetujuan',
        'confirmed' => 'Dikonfirmasi',
        'therapist_arrived' => 'Terapis tiba',
        'in_progress' => 'Berlangsung',
        'completed' => 'Selesai',
        'cancelled_by_customer' => 'Dibatalkan pelanggan',
        'cancelled_by_therapist' => 'Ditolak / dibatalkan oleh Anda',
        'customer_no_show' => 'Pelanggan tidak hadir',
    ];

    /** @return Collection<int, Order> */
    private function filteredOrders(int $profileId, string $filter): Collection
    {
        $today = now(Order::TIMEZONE);
        $active = ['pending_approval', 'confirmed', 'therapist_arrived', 'in_progress'];

        return Order::query()
            ->with(['customer', 'service'])
            ->withExists($this->dpPaidFlag())
            ->where('therapist_profile_id', $profileId)
            ->when($filter === 'hari-ini', fn ($q) => $q->whereIn('status', $active)->whereDate('booking_date', $today->toDateString()))
            ->when($filter === 'besok', fn ($q) => $q->whereIn('status', $active)->whereDate('booking_date', $today->copy()->addDay()->toDateString()))
            ->when($filter === 'belum-disetujui', fn ($q) => $q->where('status', 'pending_approval'))
            ->when($filter === 'ditolak', fn ($q) => $q->where('status', 'cancelled_by_therapist'))
            ->when(
                $filter === 'ditolak',
                fn ($q) => $q->orderByDesc('booking_date')->orderByDesc('booking_time'),
                fn ($q) => $q->orderBy('booking_date')->orderBy('booking_time'),
            )
            ->get();
    }

    /**
     * Penanda "DP sudah dibayar" (dp_paid) untuk daftar biasa maupun hasil filter,
     * supaya tombol Terima/Tolak konsisten di kedua tampilan.
     *
     * @return array<string, \Closure>
     */
    private function dpPaidFlag(): array
    {
        return ['transactions as dp_paid' => fn ($query) => $query
            ->where('type', 'down_payment')
            ->where('status', 'settled')];
    }

    public function accept(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwnOrder($request, $order);

        if ($order->status === 'pending_approval' && ! $order->hasPaidDownPayment()) {
            return back()->with('error', 'Pesanan belum bisa diterima karena pelanggan belum membayar DP.');
        }

        try {
            $order->confirm();
        } catch (DomainException) {
            return back()->with('error', self::ORDER_ALREADY_PROCESSED);
        }

        return back()->with('success', "Pesanan {$order->order_number} diterima.");
    }

    public function reject(Request $request, Order $order, OrderCancellationService $cancellationService): RedirectResponse
    {
        return $this->cancelWithReason(
            $request,
            $order,
            $cancellationService,
            'pending_approval',
            [
                'label' => 'penolakan',
                'mismatch' => self::ORDER_ALREADY_PROCESSED,
                'success' => "Pesanan {$order->order_number} ditolak.",
            ],
        );
    }

    /** PBI 20 — Terapis membatalkan pesanan terkonfirmasi secara darurat; DP kembali penuh. */
    public function emergencyCancel(Request $request, Order $order, OrderCancellationService $cancellationService): RedirectResponse
    {
        return $this->cancelWithReason(
            $request,
            $order,
            $cancellationService,
            'confirmed',
            [
                'label' => 'pembatalan',
                'mismatch' => 'Pembatalan darurat hanya untuk pesanan yang sudah terkonfirmasi.',
                'success' => "Pesanan {$order->order_number} dibatalkan. DP pelanggan dikembalikan penuh dan slot dilepas.",
            ],
        );
    }

    /**
     * @param  array{label: string, mismatch: string, success: string}  $messages
     */
    private function cancelWithReason(
        Request $request,
        Order $order,
        OrderCancellationService $cancellationService,
        string $expectedStatus,
        array $messages,
    ): RedirectResponse {
        $this->ensureOwnOrder($request, $order);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => "Alasan {$messages['label']} wajib diisi.",
            'reason.min' => "Alasan {$messages['label']} minimal 5 karakter.",
        ]);

        try {
            $cancelled = DB::transaction(function () use ($order, $data, $expectedStatus, $cancellationService) {
                $current = Order::query()->lockForUpdate()->findOrFail($order->id);

                if ($current->status !== $expectedStatus) {
                    return false;
                }

                $cancellationService->cancelByTherapist($current, $data['reason']);

                return true;
            });
        } catch (DomainException) {
            return back()->with('error', self::ORDER_ALREADY_PROCESSED);
        }

        if (! $cancelled) {
            return back()->with('error', $messages['mismatch']);
        }

        return back()->with('success', $messages['success']);
    }

    /** PBI 19 AC1 — Terapis menandai sudah tiba di lokasi pelanggan. */
    public function arrive(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwnOrder($request, $order);

        if (! $order->canBeMarkedArrived()) {
            return back()->with('error', 'Tanda tiba hanya bisa dikirim untuk pesanan terkonfirmasi pada hari jadwalnya.');
        }

        try {
            $order->markArrived();
        } catch (DomainException) {
            return back()->with('error', self::ORDER_ALREADY_PROCESSED);
        }

        return back()->with('success', "Pesanan {$order->order_number} ditandai sudah tiba. Pelanggan melihatnya di halaman Pesanan Saya.");
    }

    /** PBI 25 AC2 — Terapis menempelkan link "bagikan perjalanan" Gojek/Grab (wajib https). */
    public function saveTrackingUrl(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwnOrder($request, $order);

        $data = $request->validate([
            'driver_tracking_url' => ['required', 'url:https', 'max:500'],
        ], [
            'driver_tracking_url.required' => 'Link perjalanan wajib diisi.',
            'driver_tracking_url.url' => 'Link harus berupa URL yang diawali https://.',
            'driver_tracking_url.max' => 'Link maksimal 500 karakter.',
        ]);

        if ($order->status !== 'confirmed') {
            return back()->with('error', 'Link perjalanan hanya bisa diisi untuk pesanan yang sudah terkonfirmasi.');
        }

        $order->update(['driver_tracking_url' => $data['driver_tracking_url']]);

        return back()->with('success', "Link perjalanan untuk pesanan {$order->order_number} disimpan. Pelanggan sekarang bisa melacak perjalanan Anda.");
    }

    private function ensureOwnOrder(Request $request, Order $order): void
    {
        abort_unless(
            (int) $order->therapist_profile_id === (int) $this->profile($request)->id,
            403
        );
    }
}
