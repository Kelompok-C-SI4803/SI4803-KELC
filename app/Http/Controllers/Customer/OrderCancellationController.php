<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * PBI 14 — Pembatalan pesanan oleh pelanggan (maksimal H-2).
 */
class OrderCancellationController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        // Hanya pemilik pesanan yang boleh membatalkan.
        abort_unless($order->customer_id === $request->user()->id, 403);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        // Dicek sebelum batal, karena pembatalan menandai DP sebagai refunded.
        $dpPaid = $order->hasPaidDownPayment();

        try {
            $order->cancelByCustomer($data['reason'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $dpPaid ? 'Pesanan dibatalkan. DP akan dikembalikan penuh.' : 'Pesanan dibatalkan.');
    }
}
