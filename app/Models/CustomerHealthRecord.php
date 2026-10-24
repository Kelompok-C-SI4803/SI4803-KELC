<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerHealthRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'medical_notes',
        'focus_areas',
        'contraindications',
        'allow_therapist_access',
    ];

    protected function casts(): array
    {
        return [
            'allow_therapist_access' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
}
