<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Service;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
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

        return view('admin.dashboard', compact('stats'));
    }
}
