<?php

namespace App\Http\Controllers;

use App\Models\TherapistProfile;
use Illuminate\View\View;

class TherapistProfileController extends Controller
{
    public function show(TherapistProfile $therapistProfile): View
    {
        abort_unless($therapistProfile->status === 'approved', 404);

        $therapistProfile->load([
            'user:id,name',
            // Hanya nama dokumen. Jangan pernah tampilkan file_path atau nik.
            'documents' => fn ($q) => $q->whereIn('document_type', ['certificate', 'str_terapis']),
            'services' => fn ($q) => $q->wherePivot('is_offered', true)->orderBy('services.name'),
            'serviceAreas',
            'reviews' => fn ($q) => $q->where('is_visible', true)->with('customer:id,name')->latest()->limit(10),
        ]);

        // "Total jam terbang" dihitung dari sesi yang selesai, tanpa kolom baru.
        $therapistProfile->loadSum(
            ['orders as completed_minutes' => fn ($q) => $q->where('status', 'completed')],
            'duration_minutes'
        );

        return view('therapists.show', ['therapist' => $therapistProfile]);
    }
}
