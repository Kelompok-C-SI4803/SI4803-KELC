<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

class TimeSlotIntegrityTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    private function profileWithSchedule(string $status)
    {
        $profile = $this->createTherapist($status);

        foreach (range(0, 6) as $day) {
            $profile->schedules()->create([
                'day_of_week' => $day,
                'start_time' => '08:00',
                'end_time' => '17:00',
                'is_day_off' => false,
            ]);
        }

        return $profile;
    }

    public function test_slot_ganda_pada_terapis_tanggal_dan_jam_yang_sama_ditolak(): void
    {
        $profile = $this->createTherapist();
        $data = ['slot_date' => '2026-11-10', 'start_time' => '08:00', 'end_time' => '09:00', 'status' => 'available'];

        $profile->timeSlots()->create($data);

        $this->expectException(QueryException::class);

        $profile->timeSlots()->create($data);
    }

    public function test_perintah_membuat_slot_untuk_terapis_approved_saja(): void
    {
        $this->travelTo(Carbon::parse('2026-10-26 06:00:00'));
        $approved = $this->profileWithSchedule('approved');
        $pending = $this->profileWithSchedule('pending');

        $this->artisan('slots:generate')->assertSuccessful();

        $this->assertGreaterThan(0, $approved->timeSlots()->count());
        $this->assertSame(0, $pending->timeSlots()->count());
    }

    public function test_perintah_dapat_diulang_tanpa_slot_ganda(): void
    {
        $this->travelTo(Carbon::parse('2026-10-26 06:00:00'));
        $profile = $this->profileWithSchedule('approved');

        $this->artisan('slots:generate')->assertSuccessful();
        $jumlah = $profile->timeSlots()->count();

        $this->artisan('slots:generate')->assertSuccessful();

        $this->assertSame($jumlah, $profile->timeSlots()->count());
    }
}
