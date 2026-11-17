<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TimeSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'therapist_profile_id',
        'slot_date',
        'start_time',
        'end_time',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'slot_date' => 'date',
        ];
    }

    public function therapistProfile(): BelongsTo
    {
        return $this->belongsTo(TherapistProfile::class);
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    public function scopeBookable(Builder $query): Builder
    {
        return $query->where('status', 'available')
            ->where(function (Builder $q) {
                $q->where('slot_date', '>', today()->toDateString())
                    ->orWhere(function (Builder $q2) {
                        $q2->where('slot_date', today()->toDateString())
                            ->where('start_time', '>', now()->format('H:i:s'));
                    });
            });
    }
}
