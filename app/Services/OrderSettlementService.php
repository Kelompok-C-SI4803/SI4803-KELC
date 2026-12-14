<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Services\Payment\MidtransGateway;
use App\Support\AuditTrail;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * PBI 26 + R3 — Pelunasan sisa pembayaran dan pembagian komisi.
 */
class OrderSettlementService extends BaseOrderPaymentService
{
    public const METHODS = [
        'qris' => 'QRIS',
        'bank_transfer' => 'Transfer Bank',
        'e_wallet' => 'E-Wallet',
    ];

    private const SNAP_EXPIRY_MINUTES = 1440;

    /** Simulasi lama (PAYMENT_DRIVER=simulation): langsung lunas. */
    public function settle(Order $order, string $method): Transaction
    {
        return DB::transaction(function () use ($order, $method) {
            $order = $this->kunciDanPeriksa($order);

            $payment = Transaction::create([
                'transaction_number' => $this->generateNumber($this->transactionPrefix()),
                'order_id' => $order->id,
                'user_id' => $order->customer_id,
                'type' => 'final_payment',
                'amount' => $order->remaining_amount,
                'payment_method' => $method,
                'status' => 'settled',
                'payment_reference' => 'SIM-'.Str::upper(Str::random(10)),
                'settled_at' => now(),
                'notes' => 'Pelunasan (simulasi)',
            ]);

            $this->terapkanPelunasan($order, $payment);

            return $payment;
        });
    }

    /** R3: buat transaksi pending + Snap sandbox. Mengembalikan URL pembayaran Midtrans. */
    public function mulaiGateway(Order $order, MidtransGateway $gateway): string
    {
        $transaksi = DB::transaction(function () use ($order) {
            $order = $this->kunciDanPeriksa($order);

            if ((int) round((float) $order->remaining_amount) <= 0) {
                throw new DomainException('Tidak ada sisa pembayaran yang harus dilunasi.');
            }

            return $this->replacePendingTransaction($order, 'final_payment', $order->remaining_amount, 'Pelunasan (Midtrans sandbox)');
        });

        return $this->requestSnapUrl($gateway, $transaksi, $order->fresh(), [
            'title' => 'Pelunasan '.$order->order_number,
            'expiry_minutes' => self::SNAP_EXPIRY_MINUTES,
        ]);
    }

    /** Dipanggil webhook saat Midtrans melaporkan pelunasan berhasil. Aman dipanggil berulang. */
    public function selesaikanDariGateway(Transaction $transaksi, array $payload): void
    {
        $this->completeGatewayTransaction(
            $transaksi,
            $payload,
            [
                'type' => 'final_payment',
                'duplicate_notes' => 'Duplikat: pesanan sudah dilunasi lewat transaksi lain (perlu refund manual)',
                'settled_notes' => 'Pelunasan (Midtrans sandbox)',
            ],
            function (Order $order, Transaction $settled): void {
                $this->terapkanPelunasan($order, $settled);
            },
        );
    }

    private function kunciDanPeriksa(Order $order): Order
    {
        // Kunci baris pesanan: klik ganda menunggu di sini, lalu ditolak di bawah.
        $order = Order::query()->lockForUpdate()->findOrFail($order->getKey());

        if ($order->status !== 'completed') {
            throw new DomainException('Pelunasan hanya bisa dilakukan setelah sesi selesai.');
        }

        if ($order->transactions()->where('type', 'final_payment')->where('status', 'settled')->exists()) {
            throw new DomainException('Pesanan ini sudah dilunasi.');
        }

        return $order;
    }

    /** Hitung komisi, simpan di pesanan, tambah saldo terapis, catat audit. */
    private function terapkanPelunasan(Order $order, Transaction $payment): void
    {
        $total = (int) round((float) $order->total_amount);
        $percent = (float) ($order->commission_percent ?? PlatformSetting::get('platform_commission_percent', 10));
        $commission = (int) round($total * $percent / 100);
        $earning = $total - $commission;

        $order->forceFill([
            'commission_percent' => $percent,
            'platform_commission' => $commission,
            'therapist_earning' => $earning,
        ])->save();

        $therapist = TherapistProfile::query()->lockForUpdate()->findOrFail($order->therapist_profile_id);
        $therapist->increment('balance', $earning);

        AuditTrail::record(
            'order.settled',
            'order',
            $order->id,
            ['final_payment' => null],
            [
                'transaction_id' => $payment->id,
                'amount' => $payment->amount,
                'commission_percent' => $percent,
                'platform_commission' => $commission,
                'therapist_earning' => $earning,
            ],
        );
    }

    protected function transactionPrefix(): string
    {
        return 'PAY';
    }
}
