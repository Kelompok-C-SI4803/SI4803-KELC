<?php

namespace App\Http\Controllers\Therapist;

use App\Models\Order;
use App\Services\OrderSessionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * PBI 23 & 24 — Terapis meminta mulai / selesai sesi.
 */
class OrderSessionController extends TherapistPortalController
{
    public function start(Request $request, Order $order, OrderSessionService $service): RedirectResponse
    {
        $this->ensureOwnOrder($request, $order);

        try {
            $service->requestStart($order);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Permintaan mulai sesi {$order->order_number} terkirim. Menunggu konfirmasi pelanggan.");
    }

    public function end(Request $request, Order $order, OrderSessionService $service): RedirectResponse
    {
        $this->ensureOwnOrder($request, $order);

        try {
            $service->requestEnd($order);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Permintaan selesai sesi {$order->order_number} terkirim. Menunggu konfirmasi pelanggan.");
    }

    private function ensureOwnOrder(Request $request, Order $order): void
    {
        abort_unless(
            (int) $order->therapist_profile_id === (int) $this->profile($request)->id,
            403
        );
    }
}
