<?php

namespace App\Models\Concerns;

use App\Support\AuditTrail;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

trait HasOrderStateMachine
{
    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function confirm(): static
    {
        return $this->transitionTo('confirmed', 'order.confirmed');
    }

    public function markArrived(): static
    {
        return $this->transitionTo('therapist_arrived', 'order.arrived');
    }

    public function start(): static
    {
        return $this->transitionTo('in_progress', 'order.started', ['started_at' => now()]);
    }

    public function finish(): static
    {
        return $this->transitionTo('completed', 'order.completed', ['completed_at' => now()]);
    }

    public function cancel(string $oleh, string $alasan): static
    {
        $status = match ($oleh) {
            'customer' => 'cancelled_by_customer',
            'therapist' => 'cancelled_by_therapist',
            default => throw new InvalidArgumentException('Pembatal harus customer atau therapist.'),
        };

        return DB::transaction(function () use ($status, $alasan) {
            $this->transitionTo($status, 'order.cancelled', ['cancellation_reason' => $alasan]);

            $slot = $this->timeSlot;

            if ($slot?->status === 'booked') {
                $slot->update(['status' => 'available']);
            }

            return $this;
        });
    }

    public function markNoShow(string $keterangan): static
    {
        if (blank($keterangan)) {
            throw new InvalidArgumentException('Keterangan pelanggan tidak ada di lokasi wajib diisi.');
        }

        return $this->transitionTo('customer_no_show', 'order.no_show', ['cancellation_reason' => $keterangan]);
    }

    private function transitionTo(string $to, string $action, array $extra = []): static
    {
        DB::transaction(function () use ($to, $action, $extra) {
            $current = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $current->canTransitionTo($to)) {
                throw new DomainException("Pesanan berstatus {$current->status} tidak dapat diubah menjadi {$to}.");
            }

            $from = $current->status;
            $current->update(['status' => $to] + $extra);

            AuditTrail::record($action, 'order', $current->id, ['status' => $from], ['status' => $to] + $extra);
        });

        return $this->refresh();
    }
}
