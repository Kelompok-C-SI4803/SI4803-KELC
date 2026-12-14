<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Transaction;
use App\Services\Payment\MidtransGateway;
use App\Support\AuditTrail;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * PBI 12 + R3 — Pembayaran uang muka (DP): simulasi langsung lunas, atau lewat Midtrans sandbox + webhook.
 */
class DownPaymentService extends BaseOrderPaymentService
{
    /** Simulasi lama (PAYMENT_DRIVER=simulation): DP langsung settled tanpa gateway. */
    public function pay(Order $order, string $method): Transaction
    {
        return DB::transaction(function () use ($order, $method) {
            [$order, $dp, $sisa] = $this->siapkan($order);

            $payment = Transaction::create([
                'transaction_number' => $this->generateNumber($this->transactionPrefix()),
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
                ['transaction_id' => $payment->id, 'amount' => $dp, 'remaining_amount' => $sisa, 'payment_method' => $method],
            );

            return $payment;
        });
    }

    /** R3: buat transaksi pending + Snap sandbox. Mengembalikan URL pembayaran Midtrans. */
    public function mulaiGateway(Order $order, MidtransGateway $gateway): string
    {
        $transaksi = DB::transaction(function () use ($order) {
            [$order, $dp] = $this->siapkan($order);

            return $this->replacePendingTransaction($order, 'down_payment', $dp, 'Uang muka (Midtrans sandbox)');
        });

        $order = $order->fresh();
        $durasi = max(1, (int) ceil(now()->diffInSeconds($order->dpPaymentDeadline(), false) / 60));

        return $this->requestSnapUrl($gateway, $transaksi, $order, [
            'title' => 'Uang muka '.$order->order_number,
            'expiry_minutes' => $durasi,
        ]);
    }

    /** Dipanggil webhook saat Midtrans melaporkan pembayaran berhasil. Aman dipanggil berulang. */
    public function selesaikanDariGateway(Transaction $transaksi, array $payload): void
    {
        $this->completeGatewayTransaction(
            $transaksi,
            $payload,
            [
                'type' => 'down_payment',
                'duplicate_notes' => 'Duplikat: DP sudah dibayar lewat transaksi lain (perlu refund manual)',
                'settled_notes' => 'Uang muka (Midtrans sandbox)',
            ],
            function (Order $order, Transaction $settled): void {
                $this->recordGatewayAuditAndRefundIfInactive($order, $settled);
            },
        );
    }

    private function recordGatewayAuditAndRefundIfInactive(Order $order, Transaction $transaksi): void
    {
        AuditTrail::record(
            'order.down_payment_paid',
            'order',
            $order->id,
            ['down_payment' => null],
            [
                'transaction_id' => $transaksi->id,
                'amount' => $transaksi->amount,
                'payment_method' => $transaksi->payment_method,
                'gateway' => 'midtrans',
            ],
        );

        // Dibayar setelah pesanan tidak aktif (mis. sudah kedaluwarsa): catat pengembalian.
        if ($order->status !== 'pending_approval') {
            $order->refundDownPayment('Pengembalian DP: dibayar setelah pesanan tidak aktif');
        }
    }

    /** Kunci pesanan, validasi, dan bulatkan nominal DP ke rupiah. @return array{0: Order, 1: int, 2: int} */
    private function siapkan(Order $order): array
    {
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

        $total = (int) round((float) $order->total_amount);
        $dp = (int) round((float) $order->down_payment_amount);

        if ($dp <= 0 || $dp > $total) {
            throw new DomainException('Nominal DP pesanan tidak valid.');
        }

        $order->update(['down_payment_amount' => $dp, 'remaining_amount' => $total - $dp]);

        return [$order, $dp, $total - $dp];
    }

    protected function transactionPrefix(): string
    {
        return 'DP';
    }
}
