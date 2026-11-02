<?php

namespace App\Http\Controllers\Terapis;

use App\Http\Controllers\Controller;
use App\Models\TherapistProfile;
use App\Services\TimeSlotGenerator;
use App\Support\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TherapistScheduleController extends Controller
{
    public const DAY_ORDER = [1, 2, 3, 4, 5, 6, 0];

    public const DAY_NAMES = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public function index(Request $request, TimeSlotGenerator $generator)
    {
        $profile = $this->therapistProfile($request);

        $request->validate(['minggu' => ['nullable', 'date_format:Y-m-d']]);

        $generator->generate($profile);

        $weekStart = Carbon::parse($request->input('minggu', 'today'))->startOfWeek(Carbon::MONDAY)->startOfDay();
        $weekDates = collect(range(0, 6))->map(fn ($i) => $weekStart->copy()->addDays($i));

        $slots = $profile->timeSlots()
            ->whereBetween('slot_date', [$weekDates->first()->toDateString(), $weekDates->last()->toDateString()])
            ->orderBy('slot_date')
            ->orderBy('start_time')
            ->get()
            ->groupBy(fn ($slot) => $slot->slot_date->toDateString());

        return view('terapis.jadwal.index', [
            'dayOrder' => self::DAY_ORDER,
            'dayNames' => self::DAY_NAMES,
            'schedules' => $profile->schedules()->get()->keyBy('day_of_week'),
            'weekStart' => $weekStart,
            'weekEnd' => $weekDates->last(),
            'weekDates' => $weekDates,
            'slots' => $slots,
        ]);
    }

    public function update(Request $request, TimeSlotGenerator $generator)
    {
        $profile = $this->therapistProfile($request);

        $rules = [];
        foreach (self::DAY_ORDER as $day) {
            $rules["days.$day.start_time"] = ['required', 'date_format:H:i'];
            $rules["days.$day.end_time"] = ['required', 'date_format:H:i'];
        }
        $request->validate($rules);

        $minutes = fn (string $time) => ((int) substr($time, 0, 2)) * 60 + (int) substr($time, 3, 2);

        $new = [];
        $errors = [];

        foreach (self::DAY_ORDER as $day) {
            $row = [
                'start_time' => $request->input("days.$day.start_time"),
                'end_time' => $request->input("days.$day.end_time"),
                'is_day_off' => $request->boolean("days.$day.is_day_off"),
            ];

            if (! $row['is_day_off'] && $minutes($row['end_time']) - $minutes($row['start_time']) < TimeSlotGenerator::SLOT_MINUTES) {
                $errors["days.$day.end_time"] = self::DAY_NAMES[$day].': jam selesai harus minimal '.TimeSlotGenerator::SLOT_MINUTES.' menit setelah jam mulai.';
            }

            $new[$day] = $row;
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $old = $profile->schedules()->get()->mapWithKeys(fn ($schedule) => [
            $schedule->day_of_week => [
                'start_time' => substr($schedule->start_time, 0, 5),
                'end_time' => substr($schedule->end_time, 0, 5),
                'is_day_off' => $schedule->is_day_off,
            ],
        ])->all();

        DB::transaction(function () use ($profile, $new, $old, $generator) {
            foreach ($new as $day => $row) {
                $profile->schedules()->updateOrCreate(['day_of_week' => $day], $row);
            }

            $generator->generate($profile, replaceAvailable: true);

            AuditTrail::record('schedule.updated', 'therapist_profile', $profile->id, $old, $new);
        });

        return back()->with('status', 'Jam kerja berhasil disimpan dan slot waktu diperbarui.');
    }

    private function therapistProfile(Request $request): TherapistProfile
    {
        $user = $request->user();

        abort_unless($user && $user->isTherapist(), 403);

        return $user->therapistProfile ?? abort(403, 'Profil terapis belum dibuat.');
    }
}
