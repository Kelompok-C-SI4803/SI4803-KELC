<?php

namespace App\Http\Controllers\Therapist;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\TherapistProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $profile = TherapistProfile::where('user_id', $request->user()->id)->firstOrFail();

        $query = Review::where('therapist_profile_id', $profile->id)
            ->where('is_visible', true);

        $total = (clone $query)->count();
        $average = (clone $query)->avg('rating');
        $reviews = $query->latest()->simplePaginate(10);

        return view('therapists.reviews.index', compact('reviews', 'total', 'average'));
    }
}
