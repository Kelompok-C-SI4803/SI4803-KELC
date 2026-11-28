<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI 19 AC2 — Halaman "Pesanan Saya" dengan timeline status.
 */
class MyOrderController extends Controller
{
    /** Langkah timeline normal, urut. */
    public const STEPS = [
        'pending_approval' => 'Menunggu persetujuan',
        'confirmed' => 'Dikonfirmasi',
        'therapist_arrived' => 'Terapis tiba',
        'in_progress' => 'Berlangsung',
        'completed' => 'Selesai',
    ];

    public const ENDED_LABELS = [
        'cancelled_by_customer' => 'Dibatalkan oleh Anda',
        'cancelled_by_therapist' => 'Dibatalkan oleh terapis',
        'customer_no_show' => 'Pelanggan tidak hadir',
    ];

    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['therapistProfile.user', 'service'])
            ->withExists(['transactions as dp_paid' => fn ($query) => $query
                ->where('type', 'down_payment')
                ->where('status', 'settled')])
            ->where('customer_id', $request->user()->id)
            ->orderByDesc('booking_date')
            ->orderByDesc('booking_time')
            ->get();

        return view('orders.index', [
            'orders' => $orders,
            'steps' => self::STEPS,
            'endedLabels' => self::ENDED_LABELS,
        ]);
    }
}
