<?php

namespace App\Http\Controllers;

use App\Models\TherapistSchedule;
use Illuminate\Http\Request;

class ScheduleSearchController extends Controller
{
    public function index(Request $request)
    {
        $day = $request->input('day_of_week');

        // Mengambil jadwal beserta relasi ke profil terapis dan user-nya
        $query = TherapistSchedule::with(['therapistProfile.user']);

        if ($day !== null && $day !== '') {
            $query->where('day_of_week', $day);
        }

        $schedules = $query->get();

        return view('schedules.search', compact('schedules', 'day'));
    }
}
