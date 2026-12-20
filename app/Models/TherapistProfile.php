<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TherapistProfile extends Model
{
    use HasFactory;

    protected $hidden = [
        'nik',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'years_of_experience' => 'integer',
        'nik' => 'encrypted',
        'verified_at' => 'datetime',
        'balance' => 'decimal:2',
        'reward_points' => 'integer',
        'average_rating' => 'decimal:2',
        'total_reviews' => 'integer',
        'is_available' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TherapistDocument::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'therapist_services')
            ->withPivot(['price', 'duration_minutes', 'is_offered'])
            ->withTimestamps();
    }

    public function serviceAreas(): BelongsToMany
    {
        return $this->belongsToMany(ServiceArea::class, 'therapist_service_areas')
            ->withPivot(['transport_fee'])
            ->withTimestamps();
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(TherapistSchedule::class);
    }

    public function timeSlots(): HasMany
    {
        return $this->hasMany(TimeSlot::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function recalculateRating(): void
    {
        $stats = $this->reviews()
            ->visible()
            ->selectRaw('COUNT(*) as total, AVG(rating) as average')
            ->first();

        $total = (int) $stats->total;

        $this->forceFill([
            'total_reviews' => $total,
            'average_rating' => $total > 0 ? round((float) $stats->average, 2) : 0,
        ])->save();
    }
}
