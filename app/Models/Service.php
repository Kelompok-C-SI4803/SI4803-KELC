<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'default_duration_minutes' => 'integer',
        'base_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function therapists(): BelongsToMany
    {
        return $this->belongsToMany(TherapistProfile::class, 'therapist_services')
            ->withPivot(['price', 'duration_minutes', 'is_offered'])
            ->withTimestamps();
    }
}
