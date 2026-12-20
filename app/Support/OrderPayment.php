<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Transaction;
use Carbon\Carbon;

/**
 * Status pembayaran satu pesanan (DP atau pelunasan) untuk tampilan.
 * Satu sumber kebenaran untuk semua halaman, supaya tombol Bayar tidak muncul lagi setelah dibayar.
 * Penolakan pembayaran ganda yang sebenarnya ada di DownPaymentService / OrderSettlementService.
 */
final class OrderPayment
{
    public const PAID = 'paid';

    public const PENDING = 'pending';

    public const EXPIRED = 'expired';

    public const UNPAID = 'unpaid';

    public const REFUNDED = 'refunded';

    public const UNAVAILABLE = 'unavailable';

    private function __construct(
        public readonly string $type,
        public readonly string $state,
        public readonly int $amount,
        public readonly ?Transaction $settled = null,
        public readonly ?Carbon $deadline = null,
    ) {}

    public static function downPayment(Order $order): self
    {
        $dp = self::rupiah($order->down_payment_amount);
        $paid = self::latest($order, 'down_payment', 'settled');

        if ($paid !== null) {
            return new self('down_payment', self::PAID, self::rupiah($paid->amount), $paid);
        }

        if (self::latest($order, 'down_payment', 'refunded') !== null) {
            return new self('down_payment', self::REFUNDED, $dp);
        }

        if ($order->status !== 'pending_approval') {
            return new self('down_payment', self::UNAVAILABLE, $dp);
        }

        $deadline = $order->dpPaymentDeadline();

        $state = match (true) {
            now()->greaterThan($deadline) => self::EXPIRED,
            self::latest($order, 'down_payment', 'pending') !== null => self::PENDING,
            default => self::UNPAID,
        };

        return new self('down_payment', $state, $dp, null, $deadline);
    }

    public static function settlement(Order $order): self
    {
        $remaining = self::rupiah($order->remaining_amount);
        $paid = self::latest($order, 'final_payment', 'settled');

        if ($paid !== null) {
            return new self('final_payment', self::PAID, self::rupiah($paid->amount), $paid);
        }

        if ($order->status !== 'completed' || $remaining <= 0) {
            return new self('final_payment', self::UNAVAILABLE, $remaining);
        }

        $state = self::latest($order, 'final_payment', 'pending') !== null ? self::PENDING : self::UNPAID;

        return new self('final_payment', $state, $remaining);
    }

    /** Tombol Bayar hanya boleh tampil pada status ini. */
    public function canPay(): bool
    {
        return $this->state === self::UNPAID;
    }

    public function paidAt(): ?Carbon
    {
        return $this->settled?->settled_at?->copy()->timezone(Order::TIMEZONE);
    }

    private static function latest(Order $order, string $type, string $status): ?Transaction
    {
        return $order->transactions->where('type', $type)->where('status', $status)->sortByDesc('id')->first();
    }

    private static function rupiah(float|int|string|null $nilai): int
    {
        return (int) round((float) $nilai);
    }
}
