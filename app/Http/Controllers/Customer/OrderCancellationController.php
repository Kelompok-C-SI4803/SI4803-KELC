<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * PBI 14/16 — Pembatalan pesanan oleh pelanggan: bebas sampai 48 jam, dengan kompensasi terapis
 * antara 48 dan 24 jam, tidak bisa batal di bawah 24 jam.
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

        try {
            $order->cancelByCustomer(
                $data['reason'] ?? null,
                kompensasiDisetujui: $request->boolean('acknowledge_compensation'),
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $this->pesanSukses($order));
    }

    private function pesanSukses(Order $order): string
    {
        $kompensasi = (float) $order->transactions()->where('type', 'cancellation_compensation')->sum('amount');
        $refund = (float) $order->transactions()->where('type', 'refund')->sum('amount');

        if ($kompensasi > 0) {
            return 'Pesanan dibatalkan. '.$this->rupiah($kompensasi).' dari DP menjadi kompensasi terapis'
                .($refund > 0 ? ' dan '.$this->rupiah($refund).' dikembalikan kepada Anda.' : '.');
        }

        return $refund > 0 ? 'Pesanan dibatalkan. DP akan dikembalikan penuh.' : 'Pesanan dibatalkan.';
    }

    private function rupiah(float $nilai): string
    {
        return 'Rp '.number_format($nilai, 0, ',', '.');
    }
}
