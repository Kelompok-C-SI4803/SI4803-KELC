<?php

namespace App\Models;

use App\Support\AuditTrail;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class Order extends Model
{
    use HasFactory;

    public const TRANSITIONS = [
        'pending_approval' => ['confirmed', 'cancelled_by_customer', 'cancelled_by_therapist'],
        'confirmed' => ['therapist_arrived', 'cancelled_by_customer', 'cancelled_by_therapist'],
        'therapist_arrived' => ['in_progress', 'customer_no_show'],
        'in_progress' => ['completed'],
    ];

    protected $fillable = [
        'order_number',
        'customer_id',
        'therapist_profile_id',
        'service_id',
        'time_slot_id',
        'booking_date',
        'booking_time',
        'duration_minutes',
        'service_address',
        'notes',
        'total_amount',
        'down_payment_amount',
        'remaining_amount',
        'platform_commission',
        'therapist_earning',
        'status',
        'started_at',
        'completed_at',
        'cancellation_reason',
        'driver_tracking_url',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'duration_minutes' => 'integer',
            'total_amount' => 'decimal:2',
            'down_payment_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'platform_commission' => 'decimal:2',
            'therapist_earning' => 'decimal:2',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function therapistProfile(): BelongsTo
    {
        return $this->belongsTo(TherapistProfile::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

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
