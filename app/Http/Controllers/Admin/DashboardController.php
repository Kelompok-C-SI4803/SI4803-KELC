<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Service;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Models\User;
use App\Support\OrderListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public const ORDER_STATUSES = [
        'pending_approval' => 'Menunggu persetujuan',
        'confirmed' => 'Dikonfirmasi',
        'therapist_arrived' => 'Terapis tiba',
        'in_progress' => 'Sesi berlangsung',
        'completed' => 'Selesai',
        'cancelled_by_customer' => 'Dibatalkan pelanggan',
        'cancelled_by_therapist' => 'Dibatalkan terapis',
        'customer_no_show' => 'Pelanggan tidak hadir',
    ];

    /** PPLKELC-34: pilihan urutan tabel pesanan admin. */
    public const SORTS = [
        'default' => 'Aktif dulu (jadwal terdekat)',
        'jadwal' => 'Jadwal (terbaru)',
        'dibuat' => 'Tanggal dibuat (terbaru)',
        'status' => 'Status',
    ];

    public function __invoke(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::in(array_keys(self::ORDER_STATUSES))],
            'urut' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ]);

        $settled = Transaction::where('status', 'settled');

        $completed = Order::where('status', 'completed');

        $stats = [
            'users' => User::count(),
            'therapists_approved' => TherapistProfile::where('status', 'approved')->count(),
            'therapists_pending' => TherapistProfile::where('status', 'pending')->count(),
            'transactions' => (clone $settled)->count(),
            // Hanya pembayaran masuk dari pelanggan (bukan refund / penarikan saldo)
            'payments_total' => (float) (clone $settled)
                ->whereIn('type', ['down_payment', 'final_payment'])
                ->sum('amount'),
            'commission_total' => (float) (clone $completed)->sum('platform_commission'),
            'earning_total' => (float) (clone $completed)->sum('therapist_earning'),
            'settled_orders' => Order::whereHas('transactions', fn ($q) => $q->where('type', 'final_payment')->where('status', 'settled'))->count(),
            'orders' => Order::count(),
            'services_active' => Service::where('is_active', true)->count(),
        ];

        $sort = $request->input('urut', 'default');

        $query = Order::query()
            ->with(['customer', 'therapistProfile.user', 'service'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')));

        $orders = $this->sorted($query, $sort)
            ->paginate(10)
            ->withQueryString();

        return view('admin.dashboard', [
            'stats' => $stats,
            'orders' => $orders,
            'statusLabels' => self::ORDER_STATUSES,
            'sorts' => self::SORTS,
            'sort' => $sort,
        ]);
    }

    private function sorted($query, string $sort)
    {
        return match ($sort) {
            'jadwal' => $query
                ->orderByDesc('orders.booking_date')
                ->orderByDesc('orders.booking_time')
                ->orderByDesc('orders.id'),
            'dibuat' => $query
                ->orderByDesc('orders.created_at')
                ->orderByDesc('orders.id'),
            'status' => $this->orderedByStatus($query),
            default => OrderListing::applyDefaultOrder($query),
        };
    }

    /** Urut sesuai alur status (menunggu, dikonfirmasi, ..., batal), lalu yang terbaru. */
    private function orderedByStatus($query)
    {
        $statuses = array_keys(self::ORDER_STATUSES);
        $cases = implode(' ', array_map(fn ($i) => "WHEN ? THEN {$i}", array_keys($statuses)));

        return $query
            ->orderByRaw("CASE orders.status {$cases} ELSE 99 END ASC", $statuses)
            ->orderByDesc('orders.id');
    }
}
