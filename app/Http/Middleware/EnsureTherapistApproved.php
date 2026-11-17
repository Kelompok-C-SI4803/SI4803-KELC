<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTherapistApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->therapistProfile?->status !== 'approved') {
            return redirect()->route('therapist.verification-status');
        }

        return $next($request);
    }
}
