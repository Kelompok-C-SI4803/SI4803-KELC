<?php

namespace App\Http\Controllers\Therapist;

use App\Models\Order;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends TherapistPortalController
{
    public function index(Request $request): View
    {
        $profile = $this->profile($request);

        $orders = Order::query()
            ->with(['customer', 'service'])
            ->withExists(['transactions as dp_paid' => fn ($query) => $query
                ->where('type', 'down_payment')
                ->where('status', 'settled')])
            ->where('therapist_profile_id', $profile->id)
            ->where('status', 'pending_approval')
            ->orderBy('booking_date')
            ->orderBy('booking_time')
            ->get();

        // PBI 19: pesanan terkonfirmasi hari ini, untuk tombol "Saya sudah tiba".
        $todayOrders = Order::query()
            ->with(['customer', 'service'])
            ->where('therapist_profile_id', $profile->id)
            ->where(function ($query) {
                $query->where(function ($hariIni) {
                    $hariIni->where('status', 'confirmed')
                        ->whereDate('booking_date', now(Order::TIMEZONE)->toDateString());
                })->orWhereIn('status', ['therapist_arrived', 'in_progress']); // PBI 23 & 24: sesi yang belum selesai tetap tampil walau hari berganti
            })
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

        // R4: filter cepat hari ini, besok, belum disetujui, ditolak.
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

    public function accept(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwnOrder($request, $order);

        if ($order->status === 'pending_approval' && ! $order->hasPaidDownPayment()) {
            return back()->with('error', 'Pesanan belum bisa diterima karena pelanggan belum membayar DP.');
        }

        try {
            $order->confirm();
        } catch (DomainException) {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        return back()->with('success', "Pesanan {$order->order_number} diterima.");
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwnOrder($request, $order);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        try {
            $rejected = DB::transaction(function () use ($order, $data) {
                $current = Order::query()->lockForUpdate()->findOrFail($order->id);

                if ($current->status !== 'pending_approval') {
                    return false;
                }

                $current->cancelByTherapist($data['reason']);

                return true;
            });
        } catch (DomainException) {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        if (! $rejected) {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        return back()->with('success', "Pesanan {$order->order_number} ditolak.");
    }

    /** PBI 20 — Terapis membatalkan pesanan terkonfirmasi secara darurat; DP kembali penuh. */
    public function emergencyCancel(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwnOrder($request, $order);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan pembatalan wajib diisi.',
            'reason.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        try {
            $dibatalkan = DB::transaction(function () use ($order, $data) {
                $current = Order::query()->lockForUpdate()->findOrFail($order->id);

                if ($current->status !== 'confirmed') {
                    return false;
                }

                $current->cancelByTherapist($data['reason']);

                return true;
            });
        } catch (DomainException) {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        if (! $dibatalkan) {
            return back()->with('error', 'Pembatalan darurat hanya untuk pesanan yang sudah terkonfirmasi.');
        }

        return back()->with('success', "Pesanan {$order->order_number} dibatalkan. DP pelanggan dikembalikan penuh dan slot dilepas.");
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
            return back()->with('error', 'Pesanan ini sudah diproses.');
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
