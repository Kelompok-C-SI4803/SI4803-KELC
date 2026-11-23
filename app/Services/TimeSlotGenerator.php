<?php

namespace App\Services;

use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use Illuminate\Support\Facades\DB;

class TimeSlotGenerator
{
    public const SLOT_MINUTES = 60;

    public const BREAK_MINUTES = 15;

    public const HORIZON_DAYS = 14;

    public function generate(TherapistProfile $profile, bool $replaceAvailable = false, int $days = self::HORIZON_DAYS): void
    {
        $today = today();
        $last = $today->copy()->addDays($days - 1);
        $schedules = $profile->schedules()->get()->keyBy('day_of_week');
        $now = now();

        DB::transaction(function () use ($profile, $replaceAvailable, $days, $today, $last, $schedules, $now) {
            if ($replaceAvailable) {
                $profile->timeSlots()
                    ->where('status', 'available')
                    ->whereBetween('slot_date', [$today->toDateString(), $last->toDateString()])
                    ->delete();
            }

            $existing = $profile->timeSlots()
                ->whereBetween('slot_date', [$today->toDateString(), $last->toDateString()])
                ->get()
                ->groupBy(fn ($slot) => $slot->slot_date->toDateString());

            $rows = [];

            for ($i = 0; $i < $days; $i++) {
                $date = $today->copy()->addDays($i);
                $schedule = $schedules->get($date->dayOfWeek);

                if (! $schedule || $schedule->is_day_off) {
                    continue;
                }

                $taken = $existing->get($date->toDateString(), collect());
                $cursor = $date->copy()->setTimeFromTimeString($schedule->start_time);
                $limit = $date->copy()->setTimeFromTimeString($schedule->end_time);

                while ($cursor->copy()->addMinutes(self::SLOT_MINUTES)->lte($limit)) {
                    $slotEnd = $cursor->copy()->addMinutes(self::SLOT_MINUTES);
                    $start = $cursor->format('H:i:s');
                    $end = $slotEnd->format('H:i:s');
                    $overlaps = $taken->contains(fn ($t) => $start < $t->end_time && $end > $t->start_time);

                    if (! $cursor->lte($now) && ! $overlaps) {
                        $rows[] = [
                            'therapist_profile_id' => $profile->id,
                            'slot_date' => $date->toDateString(),
                            'start_time' => $start,
                            'end_time' => $end,
                            'status' => 'available',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    $cursor = $slotEnd->copy()->addMinutes(self::BREAK_MINUTES);
                }
            }

            if ($rows !== []) {
                TimeSlot::insertOrIgnore($rows);
            }
        });
    }
}
