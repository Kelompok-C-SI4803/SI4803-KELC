<?php

namespace App\Http\Controllers\Therapist;

use Illuminate\Http\RedirectResponse;

class EarningsController extends TherapistPortalController
{
    public function index(): RedirectResponse
    {
        return redirect()->route('therapist.orders.index');
    }
}
