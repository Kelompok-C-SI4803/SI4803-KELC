<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderSessionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * PBI 23 & 24 — Pelanggan mengonfirmasi mulai / selesai sesi.
 */
class OrderSessionController extends Controller
{
    public function confirmStart(Request $request, Order $order, OrderSessionService $service): RedirectResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        try {
            $service->confirmStart($order);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Sesi dimulai. Selamat menikmati layanan.');
    }

    public function confirmEnd(Request $request, Order $order, OrderSessionService $service): RedirectResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        try {
            $service->confirmEnd($order);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Sesi selesai. Silakan lanjut ke pembayaran dan pelunasan.');
    }
}
