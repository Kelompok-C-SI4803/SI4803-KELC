<?php

namespace App\Models\Concerns;

use App\Models\TherapistProfile;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTherapistProfile
{
    public function therapistProfile(): BelongsTo
    {
        return $this->belongsTo(TherapistProfile::class);
    }
}
