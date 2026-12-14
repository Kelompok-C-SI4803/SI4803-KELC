<?php

namespace App\Services;

use App\Models\TherapistProfile;
use App\Models\TherapistSchedule;
use App\Models\TimeSlot;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TimeSlotGenerator
{
    public const SLOT_MINUTES = 60;

    public const BREAK_MINUTES = 15;

    public const HORIZON_DAYS = 14;

    private CarbonInterface $now;

    public function generate(TherapistProfile $profile, bool $replaceAvailable = false, int $days = self::HORIZON_DAYS): void
    {
        $today = today();
        $last = $today->copy()->addDays($days - 1);
        $schedules = $profile->schedules()->get()->keyBy('day_of_week');
        $this->now = now();

        DB::transaction(function () use ($profile, $replaceAvailable, $days, $today, $last, $schedules) {
            if ($replaceAvailable) {
                $this->deleteAvailableSlots($profile, $today, $last);
            }

            $existing = $this->fetchExistingSlots($profile, $today, $last);
            $rows = $this->buildSlotsForHorizon($profile, $today, $days, [$schedules, $existing]);

            if ($rows !== []) {
                TimeSlot::insertOrIgnore($rows);
            }
        });
    }

    private function deleteAvailableSlots(TherapistProfile $profile, CarbonInterface $today, CarbonInterface $last): void
    {
        $profile->timeSlots()
            ->where('status', 'available')
            ->whereBetween('slot_date', [$today->toDateString(), $last->toDateString()])
            ->delete();
    }

    private function fetchExistingSlots(TherapistProfile $profile, CarbonInterface $today, CarbonInterface $last): Collection
    {
        return $profile->timeSlots()
            ->whereBetween('slot_date', [$today->toDateString(), $last->toDateString()])
            ->get()
            ->groupBy(fn ($slot) => $slot->slot_date->toDateString());
    }

    /**
     * @param  array{0: Collection, 1: Collection}  $calendar
     * @return list<array<string, mixed>>
     */
    private function buildSlotsForHorizon(
        TherapistProfile $profile,
        CarbonInterface $today,
        int $days,
        array $calendar,
    ): array {
        [$schedules, $existing] = $calendar;
        $rows = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $today->copy()->addDays($i);
            $schedule = $schedules->get($date->dayOfWeek);

            if (! $schedule || $schedule->is_day_off) {
                continue;
            }

            $taken = $existing->get($date->toDateString(), collect());
            array_push($rows, ...$this->buildSlotsForDay($profile, $date, $schedule, $taken));
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildSlotsForDay(
        TherapistProfile $profile,
        CarbonInterface $date,
        TherapistSchedule $schedule,
        Collection $taken,
    ): array {
        $rows = [];
        $cursor = $date->copy()->setTimeFromTimeString($schedule->start_time);
        $limit = $date->copy()->setTimeFromTimeString($schedule->end_time);

        while ($cursor->copy()->addMinutes(self::SLOT_MINUTES)->lte($limit)) {
            $slotEnd = $cursor->copy()->addMinutes(self::SLOT_MINUTES);
            $start = $cursor->format('H:i:s');
            $end = $slotEnd->format('H:i:s');

            if ($cursor->gt($this->now) && ! $this->hasOverlap($taken, $start, $end)) {
                $rows[] = [
                    'therapist_profile_id' => $profile->id,
                    'slot_date' => $date->toDateString(),
                    'start_time' => $start,
                    'end_time' => $end,
                    'status' => 'available',
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ];
            }

            $cursor = $slotEnd->copy()->addMinutes(self::BREAK_MINUTES);
        }

        return $rows;
    }

    private function hasOverlap(Collection $taken, string $start, string $end): bool
    {
        return $taken->contains(fn ($t) => $start < $t->end_time && $end > $t->start_time);
    }
}
