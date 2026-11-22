<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Support\AuditTrail;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * PBI 26 — Pelunasan sisa pembayaran dan pembagian komisi.
 */
class OrderSettlementService
{
    public const METHODS = [
        'qris' => 'QRIS',
        'bank_transfer' => 'Transfer Bank',
        'e_wallet' => 'E-Wallet',
    ];

    public function settle(Order $order, string $method): Transaction
    {
        return DB::transaction(function () use ($order, $method) {
            // Kunci baris pesanan: klik ganda akan menunggu di sini, lalu ditolak di bawah.
            $order = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ($order->status !== 'completed') {
                throw new DomainException('Pelunasan hanya bisa dilakukan setelah sesi selesai.');
            }

            if ($order->transactions()->where('type', 'final_payment')->where('status', 'settled')->exists()) {
                throw new DomainException('Pesanan ini sudah dilunasi.');
            }

            $total = (int) round((float) $order->total_amount);
            $percent = (float) ($order->commission_percent ?? PlatformSetting::get('platform_commission_percent', 10));
            $commission = (int) round($total * $percent / 100);
            $earning = $total - $commission;

            $payment = Transaction::create([
                'transaction_number' => 'PAY-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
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

            return $payment;
        });
    }
}
