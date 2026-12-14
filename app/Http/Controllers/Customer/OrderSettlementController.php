<?php

namespace App\Http\Controllers\Customer;

use App\Models\Order;
use App\Services\OrderSettlementService;
use App\Services\Payment\MidtransGateway;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * PBI 26 — Pelunasan pesanan oleh pelanggan.
 */
class OrderSettlementController extends CustomerPaymentController
{
    public function show(Request $request, Order $order): View
    {
        $this->authorizeCustomerOrder($request, $order);

        return view('orders.settlement', $this->paymentViewData($order, 'final_payment'));
    }

    public function store(Request $request, Order $order, OrderSettlementService $service, MidtransGateway $gateway): RedirectResponse
    {
        $response = $this->processPayment(
            $request,
            $order,
            fn () => $service->mulaiGateway($order, $gateway),
            fn (string $method) => $service->settle($order, $method),
        );

        return $response ?? redirect()->route('orders.settlement.show', $order)
            ->with('status', 'Pelunasan berhasil. Terima kasih!');
    }
}
