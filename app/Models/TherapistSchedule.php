<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTherapistProfile;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TherapistSchedule extends Model
{
    use BelongsToTherapistProfile;
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'day_of_week' => 'integer',
        'is_day_off' => 'boolean',
    ];
}
