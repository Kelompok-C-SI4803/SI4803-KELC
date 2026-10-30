<?php

namespace App\Http\Controllers;

use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use Illuminate\View\View;

class TherapistProfileController extends Controller
{
    /** Jumlah hari ke depan yang slot jadwalnya ditampilkan di profil. */
    private const SCHEDULE_WINDOW_DAYS = 7;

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

        $availableSlotsByDate = $therapistProfile->timeSlots()
            ->where('status', 'available')
            ->whereBetween('slot_date', [
                today()->addDay()->toDateString(),
                today()->addDays(self::SCHEDULE_WINDOW_DAYS)->toDateString(),
            ])
            ->orderBy('slot_date')
            ->orderBy('start_time')
            ->get()
            ->groupBy(fn (TimeSlot $slot): string => $slot->slot_date->toDateString());

        return view('therapists.show', [
            'therapist' => $therapistProfile,
            'availableSlotsByDate' => $availableSlotsByDate,
        ]);
    }
}
