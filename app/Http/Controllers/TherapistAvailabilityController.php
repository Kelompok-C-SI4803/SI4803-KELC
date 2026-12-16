<?php

namespace App\Http\Controllers;

use App\Models\ServiceArea;
use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class TherapistAvailabilityController extends Controller
{
    public function index(Request $request): View
    {
        $areas = ServiceArea::where('is_active', true)
            ->orderBy('city')->orderBy('district')->orderBy('subdistrict')
            ->get();

        $searched = $request->hasAny(['date', 'time', 'service_area_id']);
        $therapists = collect();
        $recommendations = collect();

        if ($searched) {
            $data = $request->validate([
                'date' => ['required', 'date', 'after_or_equal:today'],
                'time' => ['required', 'date_format:H:i'],
                'service_area_id' => ['required', 'exists:service_areas,id'],
            ]);

            $time = $data['time'].':00';
            $therapists = $this->searchTherapists($data['date'], $time, $data['service_area_id']);

            // Kalau kosong, cari slot terdekat setelah tanggal/jam yang diminta
            if ($therapists->isEmpty()) {
                $recommendations = $this->recommendSlots($data['date'], $time, $data['service_area_id']);
            }
        }

        return view('therapists.availability', compact('areas', 'searched', 'therapists', 'recommendations'));
    }

    // Slot yang available dan mencakup jam yang diminta
    private function matchingSlot(string $date, string $time): Closure
    {
        return fn ($q) => $q->bookable()
            ->where('slot_date', $date)
            ->where('start_time', '<=', $time)
            ->where('end_time', '>', $time);
    }

    private function searchTherapists(string $date, string $time, $areaId): Collection
    {
        $matchingSlot = $this->matchingSlot($date, $time);

        return TherapistProfile::with(['user', 'timeSlots' => $matchingSlot])
            ->where('status', 'approved')
            // AUDIT 4: akun terapis nonaktif tidak boleh tampil
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->whereHas('serviceAreas', fn ($q) => $q->where('service_areas.id', $areaId))
            ->whereHas('timeSlots', $matchingSlot)
            ->get();
    }

    private function recommendSlots(string $date, string $time, $areaId): Collection
    {
        return TimeSlot::bookable()
            ->with('therapistProfile.user')
            ->whereHas('therapistProfile', function ($q) use ($areaId) {
                $q->where('status', 'approved')
                    // AUDIT 4: rekomendasi juga tidak boleh memuat terapis nonaktif
                    ->whereHas('user', fn ($u) => $u->where('is_active', true))
                    ->whereHas('serviceAreas', fn ($q2) => $q2->where('service_areas.id', $areaId));
            })
            ->where(function ($q) use ($date, $time) {
                $q->where('slot_date', '>', $date)
                    ->orWhere(fn ($q2) => $q2->where('slot_date', $date)->where('start_time', '>=', $time));
            })
            ->orderBy('slot_date')->orderBy('start_time')
            ->limit(5)
            ->get();
    }
}
