<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Transaction;
use App\Services\Payment\MidtransGateway;
use App\Support\AuditTrail;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * PBI 12 + R3 — Pembayaran uang muka (DP): simulasi langsung lunas, atau lewat Midtrans sandbox + webhook.
 */
class DownPaymentService
{
    /** Simulasi lama (PAYMENT_DRIVER=simulation): DP langsung settled tanpa gateway. */
    public function pay(Order $order, string $method): Transaction
    {
        return DB::transaction(function () use ($order, $method) {
            [$order, $dp, $sisa] = $this->siapkan($order);

            $payment = Transaction::create([
                'transaction_number' => $this->nomor(),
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

            // Klik "Bayar" berulang: transaksi pending lama diganti yang baru.
            $order->transactions()
                ->where('type', 'down_payment')
                ->where('status', 'pending')
                ->update(['status' => 'failed', 'notes' => 'Digantikan transaksi pembayaran baru']);

            return Transaction::create([
                'transaction_number' => $this->nomor(),
                'order_id' => $order->id,
                'user_id' => $order->customer_id,
                'type' => 'down_payment',
                'amount' => $dp,
                'payment_method' => 'midtrans',
                'status' => 'pending',
                'notes' => 'Uang muka (Midtrans sandbox)',
            ]);
        });

        $order = $order->fresh();
        $durasi = max(1, (int) ceil(now()->diffInSeconds($order->dpPaymentDeadline(), false) / 60));

        try {
            $snap = $gateway->createSnap($transaksi, $order, 'Uang muka '.$order->order_number, $durasi);
        } catch (Throwable $e) {
            report($e);
            $snap = [];
        }

        if (empty($snap['redirect_url'])) {
            $transaksi->update(['status' => 'failed', 'notes' => 'Gagal membuat pembayaran di Midtrans']);

            throw new DomainException('Gateway pembayaran sedang tidak dapat dihubungi. Coba lagi sebentar.');
        }

        return $snap['redirect_url'];
    }

    /** Dipanggil webhook saat Midtrans melaporkan pembayaran berhasil. Aman dipanggil berulang. */
    public function selesaikanDariGateway(Transaction $transaksi, array $payload): void
    {
        DB::transaction(function () use ($transaksi, $payload) {
            $transaksi = Transaction::query()->lockForUpdate()->findOrFail($transaksi->id);

            if (! in_array($transaksi->status, ['pending', 'failed'], true)) {
                return;
            }

            $order = Order::query()->lockForUpdate()->findOrFail($transaksi->order_id);

            if ($order->transactions()->where('type', 'down_payment')->where('status', 'settled')->exists()) {
                $transaksi->update(['status' => 'failed', 'notes' => 'Duplikat: DP sudah dibayar lewat transaksi lain (perlu refund manual)']);

                return;
            }

            $transaksi->update([
                'status' => 'settled',
                'payment_method' => Str::limit((string) ($payload['payment_type'] ?? 'midtrans'), 32, ''),
                'payment_reference' => $payload['transaction_id'] ?? null,
                'settled_at' => now(),
                'notes' => 'Uang muka (Midtrans sandbox)',
            ]);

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
        });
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

    private function nomor(): string
    {
        return 'DP-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6));
    }
}
