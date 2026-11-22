<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\DownPaymentService;
use App\Services\OrderSettlementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * PBI 12 — Pembayaran uang muka (DP) oleh pelanggan.
 */
class OrderDownPaymentController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        $order->load(['service', 'therapistProfile.user', 'transactions']);

        $total = max((float) $order->total_amount, 1);

        return view('orders.down-payment', [
            'order' => $order,
            'payment' => $order->transactions->where('type', 'down_payment')->where('status', 'settled')->first(),
            'methods' => OrderSettlementService::METHODS,
            'dpPercent' => (int) round((float) $order->down_payment_amount / $total * 100),
        ]);
    }

    public function store(Request $request, Order $order, DownPaymentService $service): RedirectResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(OrderSettlementService::METHODS))],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
        ]);

        try {
            $service->pay($order, $data['payment_method']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'DP berhasil dibayar. Pesanan menunggu persetujuan terapis.');
    }
}
