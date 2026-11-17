<?php

namespace App\Http\Controllers\Therapist;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationStatusController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->isTherapist(), 403);

        $profile = $user->therapistProfile;
        abort_unless($profile, 404);

        return view('therapists.verification-status', compact('profile'));
    }
}
