<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderSettlementService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * PBI 26 — Pelunasan pesanan oleh pelanggan.
 */
class OrderSettlementController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        $order->load(['service', 'therapistProfile.user', 'transactions']);

        return view('orders.settlement', [
            'order' => $order,
            'payment' => $order->transactions->where('type', 'final_payment')->where('status', 'settled')->first(),
            'methods' => OrderSettlementService::METHODS,
        ]);
    }

    public function store(Request $request, Order $order, OrderSettlementService $service): RedirectResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(OrderSettlementService::METHODS))],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
        ]);

        try {
            $service->settle($order, $data['payment_method']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.settlement.show', $order)
            ->with('status', 'Pelunasan berhasil. Terima kasih!');
    }
}
