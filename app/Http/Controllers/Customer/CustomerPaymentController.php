<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderSettlementService;
use App\Services\Payment\MidtransGateway;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

abstract class CustomerPaymentController extends Controller
{
    protected function authorizeCustomerOrder(Request $request, Order $order): void
    {
        abort_unless($order->customer_id === $request->user()->id, 403);
    }

    /**
     * @return array<string, mixed>
     */
    protected function paymentViewData(Order $order, string $transactionType): array
    {
        $order->load(['service', 'therapistProfile.user', 'transactions']);

        return [
            'order' => $order,
            'payment' => $order->transactions->where('type', $transactionType)->where('status', 'settled')->first(),
            'pendingPayment' => $order->transactions->where('type', $transactionType)->where('status', 'pending')->first(),
            'methods' => OrderSettlementService::METHODS,
            'gatewayEnabled' => MidtransGateway::enabled(),
        ];
    }

    /**
     * @param  callable(): string  $startGateway
     * @param  callable(string): void  $payManually
     */
    protected function processPayment(
        Request $request,
        Order $order,
        callable $startGateway,
        callable $payManually,
    ): ?RedirectResponse {
        $this->authorizeCustomerOrder($request, $order);

        if (MidtransGateway::enabled()) {
            try {
                return redirect()->away($startGateway());
            } catch (DomainException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(OrderSettlementService::METHODS))],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
        ]);

        try {
            $payManually($data['payment_method']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return null;
    }
}
