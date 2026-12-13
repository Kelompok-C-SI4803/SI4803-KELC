<?php

namespace Database\Factories;

use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class TimeSlotFactory extends Factory
{
    protected $model = TimeSlot::class;

    protected static int $urutan = 0;

    public function definition(): array
    {
        $n = static::$urutan++ % 35; // 5 hari x 7 slot, tetap di dalam jendela jadwal profil

        // 7 slot per hari (08:00-20:00, tiap 2 jam), mulai besok, tidak pernah bentrok
        $mulai = Carbon::today()
            ->addDays(1 + intdiv($n, 7))
            ->setTime(8 + ($n % 7) * 2, 0);

        return [
            'therapist_profile_id' => TherapistProfile::factory(),
            'slot_date' => $mulai->toDateString(),
            'start_time' => $mulai->format('H:i:s'),
            'end_time' => $mulai->copy()->addHour()->format('H:i:s'),
            'status' => 'available',
        ];
    }

    public function booked(): static
    {
        return $this->state(fn () => ['status' => 'booked']);
    }
}
