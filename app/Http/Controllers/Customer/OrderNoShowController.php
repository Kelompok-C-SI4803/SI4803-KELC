<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderNoShowService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderNoShowController extends Controller
{
    public function dispute(Request $request, Order $order, OrderNoShowService $service): RedirectResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        try {
            $service->dispute($order);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bantahan Anda tercatat. Terapis akan melanjutkan sesi.');
    }
}
