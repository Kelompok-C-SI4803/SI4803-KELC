<?php

namespace Tests\Feature;

use App\Models\TherapistProfile;
use App\Models\User;
use App\Services\TimeSlotGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * PBI 8 AC2: jam kerja dipecah otomatis menjadi slot 60 menit dengan jeda istirahat 15 menit.
 */
class TimeSlotGeneratorTest extends TestCase
{
    use RefreshDatabase;

    // Senin, 06:00 -> seluruh jam kerja hari itu masih di masa depan.
    private const SENIN = '2026-10-26';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::SENIN.' 06:00:00'));
    }

    private function terapisDenganJamKerja(string $mulai, string $selesai): TherapistProfile
    {
        $user = User::factory()->create(['role' => 'therapist']);
        $profile = TherapistProfile::create(['user_id' => $user->id, 'status' => 'approved']);

        foreach (range(0, 6) as $day) {
            $profile->schedules()->create([
                'day_of_week' => $day,
                'start_time' => $mulai,
                'end_time' => $selesai,
                'is_day_off' => $day !== 1, // hanya Senin yang aktif
            ]);
        }

        return $profile;
    }

    /** @return array<int, array{string, string}> */
    private function slotSenin(TherapistProfile $profile): array
    {
        return $profile->timeSlots()
            ->whereDate('slot_date', self::SENIN)
            ->orderBy('start_time')
            ->get()
            ->map(fn ($slot) => [substr($slot->start_time, 0, 5), substr($slot->end_time, 0, 5)])
            ->all();
    }

    public function test_konstanta_slot_60_menit_dan_jeda_15_menit(): void
    {
        $this->assertSame(60, TimeSlotGenerator::SLOT_MINUTES);
        $this->assertSame(15, TimeSlotGenerator::BREAK_MINUTES);
    }

    public function test_setiap_slot_berdurasi_60_menit_dengan_jeda_15_menit_di_antaranya(): void
    {
        $profile = $this->terapisDenganJamKerja('08:00', '12:00');

        app(TimeSlotGenerator::class)->generate($profile);

        $this->assertSame([['08:00', '09:00'], ['09:15', '10:15'], ['10:30', '11:30']], $this->slotSenin($profile));
    }

    public function test_slot_terakhir_tidak_melewati_jam_selesai(): void
    {
        // 08:00-11:30 -> slot ke-3 (10:30-11:30) pas, tidak ada slot ke-4.
        $profile = $this->terapisDenganJamKerja('08:00', '11:30');

        app(TimeSlotGenerator::class)->generate($profile);

        $this->assertSame([['08:00', '09:00'], ['09:15', '10:15'], ['10:30', '11:30']], $this->slotSenin($profile));

        // 08:00-11:29 -> slot ke-3 akan berakhir 11:30 (> 11:29), jadi tidak dibuat.
        $profile2 = $this->terapisDenganJamKerja('08:00', '11:29');
        app(TimeSlotGenerator::class)->generate($profile2);

        $this->assertSame([['08:00', '09:00'], ['09:15', '10:15']], $this->slotSenin($profile2));
    }

    public function test_jam_kerja_lebih_pendek_dari_60_menit_tidak_menghasilkan_slot(): void
    {
        $profile = $this->terapisDenganJamKerja('08:00', '08:45');

        app(TimeSlotGenerator::class)->generate($profile);

        $this->assertSame([], $this->slotSenin($profile));
    }

    public function test_hari_libur_tidak_menghasilkan_slot_dan_semua_slot_berstatus_available(): void
    {
        $profile = $this->terapisDenganJamKerja('08:00', '12:00');

        app(TimeSlotGenerator::class)->generate($profile);

        $this->assertSame(0, $profile->timeSlots()->whereDate('slot_date', '2026-10-27')->count()); // Selasa libur
        $this->assertSame(0, $profile->timeSlots()->where('status', '!=', 'available')->count());
    }

    public function test_generate_dua_kali_tidak_membuat_slot_ganda(): void
    {
        $profile = $this->terapisDenganJamKerja('08:00', '12:00');

        app(TimeSlotGenerator::class)->generate($profile);
        app(TimeSlotGenerator::class)->generate($profile);

        $this->assertCount(3, $this->slotSenin($profile));
    }

    public function test_slot_yang_sudah_lewat_tidak_dibuat(): void
    {
        $profile = $this->terapisDenganJamKerja('08:00', '12:00');
        $this->travelTo(Carbon::parse(self::SENIN.' 09:30:00'));

        app(TimeSlotGenerator::class)->generate($profile);

        // 08:00 dan 09:15 sudah lewat; tersisa 10:30.
        $this->assertSame([['10:30', '11:30']], $this->slotSenin($profile));
    }

    public function test_ganti_jam_kerja_mempertahankan_slot_blocked_dan_tidak_menumpuk(): void
    {
        $profile = $this->terapisDenganJamKerja('08:00', '12:00');
        $generator = app(TimeSlotGenerator::class);
        $generator->generate($profile);

        $profile->timeSlots()->whereDate('slot_date', self::SENIN)->where('start_time', '09:15:00')->update(['status' => 'blocked']);

        $generator->generate($profile, replaceAvailable: true);

        $this->assertSame(1, $profile->timeSlots()->where('status', 'blocked')->count());
        $this->assertCount(3, $this->slotSenin($profile)); // tidak ada slot ganda di atas slot blocked
    }
}
