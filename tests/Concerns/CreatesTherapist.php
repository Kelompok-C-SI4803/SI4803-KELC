<?php

namespace Tests\Concerns;

use App\Models\TherapistProfile;
use App\Models\User;

trait CreatesTherapist
{
    protected function createTherapist(string $status = 'approved'): TherapistProfile
    {
        $user = User::factory()->create(['role' => 'therapist']);

        return TherapistProfile::create([
            'user_id' => $user->id,
            'bio' => 'Terapis pijat tunanetra bersertifikat.',
            'years_of_experience' => 5,
            'status' => $status,
        ]);
    }
}
