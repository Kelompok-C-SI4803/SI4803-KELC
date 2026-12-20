<?php

namespace App\Models\Concerns;

use App\Models\PlatformSetting;
use App\Models\TimeSlot;
use App\Services\OrderCancellationService;
use App\Services\OrderRescheduleService;
use Carbon\Carbon;

trait HasOrderPolicy
{
    public function cancellationZone(?Carbon $sekarang = null): string
    {
        $sekarang ??= now();

        if (! in_array($this->status, self::CUSTOMER_CANCELLABLE_STATUSES, true)) {
            return 'unavailable';
        }

        if ($sekarang->lessThanOrEqualTo($this->cancellationDeadline())) {
            return 'free';
        }

        if ($sekarang->lessThanOrEqualTo($this->cancellationCutoff())) {
            return 'compensation';
        }

        return 'closed';
    }

    public function canBeCancelledByCustomer(?Carbon $sekarang = null): bool
    {
        return in_array($this->cancellationZone($sekarang), ['free', 'compensation'], true);
    }

    public function cancellationCutoffHours(): int
    {
        $jam = (int) PlatformSetting::get('cancellation_cutoff_hours', self::CANCELLATION_CUTOFF_HOURS);

        return max(0, min($jam, self::CANCELLATION_DEADLINE_HOURS));
    }

    public function cancellationCutoff(): Carbon
    {
        return $this->scheduledStart()->subHours($this->cancellationCutoffHours());
    }

    public function cancellationCompensationPercent(): float
    {
        $persen = (float) PlatformSetting::get('cancellation_compensation_percent', self::CANCELLATION_COMPENSATION_PERCENT);

        return max(0.0, min(100.0, $persen));
    }

    public function cancellationCompensationPercentLabel(): string
    {
        return rtrim(rtrim(number_format($this->cancellationCompensationPercent(), 2, ',', ''), '0'), ',');
    }

    public function cancellationCompensationFor(float|int|string $dp): int
    {
        return (int) round((float) $dp * $this->cancellationCompensationPercent() / 100);
    }

    public function compensationIfCancelledNow(?Carbon $sekarang = null): int
    {
        return $this->cancellationZone($sekarang) === 'compensation'
            ? $this->cancellationCompensationFor($this->paidDownPaymentAmount())
            : 0;
    }

    public function canBeRescheduledByCustomer(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return in_array($this->status, self::CUSTOMER_CANCELLABLE_STATUSES, true)
            && $sekarang->lessThanOrEqualTo($this->cancellationDeadline());
    }

    public function slotFitsDuration(TimeSlot $slot): bool
    {
        $menit = (int) Carbon::parse($slot->start_time)->diffInMinutes(Carbon::parse($slot->end_time));

        return $menit >= (int) $this->duration_minutes;
    }

    public function rescheduleTo(TimeSlot $slotBaru, ?Carbon $sekarang = null): static
    {
        app(OrderRescheduleService::class)->reschedule($this, $slotBaru, $sekarang);

        return $this;
    }

    public function cancelByCustomer(?string $alasan = null, ?Carbon $sekarang = null, bool $kompensasiDisetujui = false): static
    {
        app(OrderCancellationService::class)->cancelByCustomer($this, $alasan, $sekarang, $kompensasiDisetujui);

        return $this->refresh();
    }

    public function cancelByTherapist(string $alasan): static
    {
        app(OrderCancellationService::class)->cancelByTherapist($this, $alasan);

        return $this->refresh();
    }

    public function therapistCancelPointPenalty(): int
    {
        return max(0, (int) PlatformSetting::get('therapist_cancel_penalty_points', self::THERAPIST_CANCEL_POINT_PENALTY));
    }
}
