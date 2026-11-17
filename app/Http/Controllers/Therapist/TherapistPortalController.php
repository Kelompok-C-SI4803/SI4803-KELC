<?php

namespace App\Http\Controllers\Therapist;

use App\Http\Controllers\Controller;
use App\Models\TherapistProfile;
use Illuminate\Http\Request;

abstract class TherapistPortalController extends Controller
{
    protected function profile(Request $request): TherapistProfile
    {
        $user = $request->user();
        abort_unless($user && $user->isTherapist() && $user->therapistProfile, 403);

        return $user->therapistProfile;
    }
}
