<?php

namespace App\Http\Controllers\Customer;

use App\Models\Order;
use App\Services\DownPaymentService;
use App\Services\Payment\MidtransGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI 12 — Pembayaran uang muka (DP) oleh pelanggan.
 */
class OrderDownPaymentController extends CustomerPaymentController
{
    public function show(Request $request, Order $order): View
    {
        $this->authorizeCustomerOrder($request, $order);

        $total = max((float) $order->total_amount, 1);

        return view('orders.down-payment', [
            ...$this->paymentViewData($order, 'down_payment'),
            'dpPercent' => (int) round((float) $order->down_payment_amount / $total * 100),
        ]);
    }

    public function store(Request $request, Order $order, DownPaymentService $service, MidtransGateway $gateway): RedirectResponse
    {
        $response = $this->processPayment(
            $request,
            $order,
            fn () => $service->mulaiGateway($order, $gateway),
            fn (string $method) => $service->pay($order, $method),
        );

        return $response ?? redirect()->route('orders.show', $order)
            ->with('success', 'DP berhasil dibayar. Pesanan menunggu persetujuan terapis.');
    }
}
