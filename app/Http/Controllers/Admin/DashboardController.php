<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Service;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Models\User;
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

    public function __invoke(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::in(array_keys(self::ORDER_STATUSES))],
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

        $orders = Order::query()
            ->with(['customer', 'therapistProfile.user', 'service'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.dashboard', [
            'stats' => $stats,
            'orders' => $orders,
            'statusLabels' => self::ORDER_STATUSES,
        ]);
    }
}
