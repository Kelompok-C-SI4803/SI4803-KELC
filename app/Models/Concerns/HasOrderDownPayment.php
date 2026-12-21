<?php

namespace App\Models\Concerns;

use App\Services\OrderCancellationService;
use Carbon\Carbon;

trait HasOrderDownPayment
{
    public function paidDownPaymentAmount(): float
    {
        return (float) $this->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'settled')
            ->sum('amount');
    }

    public function hasPaidDownPayment(): bool
    {
        return $this->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'settled')
            ->exists();
    }

    public function hasPendingDownPayment(): bool
    {
        return $this->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'pending')
            ->exists();
    }

    public function dpPaymentDeadline(): Carbon
    {
        $deadline = $this->created_at->copy()->addMinutes(self::DP_PAYMENT_WINDOW_MINUTES);

        return $deadline->setTimezone(self::TIMEZONE);
    }

    public function isDownPaymentExpired(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return $this->status === 'pending_approval'
            && ! $this->hasPaidDownPayment()
            && $sekarang->greaterThan($this->dpPaymentDeadline());
    }

    public function refundDownPayment(string $catatan = 'Pengembalian DP penuh: pembatalan oleh pelanggan'): void
    {
        app(OrderCancellationService::class)->refundDownPayment($this, $catatan);
    }
}
