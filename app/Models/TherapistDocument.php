<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TherapistDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'therapist_profile_id',
        'document_type',
        'document_name',
        'file_path',
        'integrity_hash',
        'file_size',
        'mime_type',
        'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'is_verified' => 'boolean',
        ];
    }

    public function therapistProfile(): BelongsTo
    {
        return $this->belongsTo(TherapistProfile::class);
    }
}
