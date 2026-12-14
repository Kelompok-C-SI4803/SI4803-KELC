<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTherapistProfile;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TherapistDocument extends Model
{
    use BelongsToTherapistProfile;
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'file_size' => 'integer',
        'is_verified' => 'boolean',
    ];
}
