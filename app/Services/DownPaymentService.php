<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Transaction;
use App\Support\AuditTrail;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * PBI 12 — Pembayaran uang muka (DP), disimulasikan tanpa gateway.
 */
class DownPaymentService
{
    public function pay(Order $order, string $method): Transaction
    {
        return DB::transaction(function () use ($order, $method) {
            // Kunci baris pesanan: klik ganda menunggu di sini, lalu ditolak di bawah.
            $order = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ($order->status !== 'pending_approval') {
                throw new DomainException('DP hanya bisa dibayar untuk pesanan yang menunggu persetujuan terapis.');
            }

            if ($order->hasPaidDownPayment()) {
                throw new DomainException('DP pesanan ini sudah dibayar.');
            }

            if ($order->isDownPaymentExpired()) {
                throw new DomainException('Batas waktu pembayaran DP sudah lewat. Pesanan ini akan dibatalkan otomatis.');
            }

            // AC3: dibulatkan ke rupiah, DP + sisa selalu sama dengan total.
            $total = (int) round((float) $order->total_amount);
            $dp = (int) round((float) $order->down_payment_amount);

            if ($dp <= 0 || $dp > $total) {
                throw new DomainException('Nominal DP pesanan tidak valid.');
            }

            $order->update([
                'down_payment_amount' => $dp,
                'remaining_amount' => $total - $dp,
            ]);

            $payment = Transaction::create([
                'transaction_number' => 'DP-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'order_id' => $order->id,
                'user_id' => $order->customer_id,
                'type' => 'down_payment',
                'amount' => $dp,
                'payment_method' => $method,
                'status' => 'settled',
                'payment_reference' => 'SIM-'.Str::upper(Str::random(10)),
                'settled_at' => now(),
                'notes' => 'Uang muka (simulasi)',
            ]);

            AuditTrail::record(
                'order.down_payment_paid',
                'order',
                $order->id,
                ['down_payment' => null],
                [
                    'transaction_id' => $payment->id,
                    'amount' => $dp,
                    'remaining_amount' => $total - $dp,
                    'payment_method' => $method,
                ],
            );

            return $payment;
        });
    }
}
