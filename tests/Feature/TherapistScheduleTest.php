<?php

namespace Tests\Feature;

use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TherapistScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function terapis(): array
    {
        $user = User::factory()->create(['role' => 'therapist']);
        $profile = TherapistProfile::create(['user_id' => $user->id, 'status' => 'approved']);

        return [$user, $profile];
    }

    private function payload(array $override = []): array
    {
        $days = [];
        foreach (range(0, 6) as $day) {
            $days[$day] = ['start_time' => '08:00', 'end_time' => '12:00'];
        }
        $days[0]['is_day_off'] = '1';

        return ['days' => array_replace_recursive($days, $override)];
    }

    public function test_jam_kerja_tersimpan_dan_slot_terbentuk_dengan_jeda(): void
    {
        $this->travelTo(Carbon::parse('2026-10-26 06:00:00'));
        [$user, $profile] = $this->terapis();

        $this->actingAs($user)->put(route('terapis.jadwal.update'), $this->payload())->assertRedirect();

        $this->assertSame(7, $profile->schedules()->count());

        $senin = $profile->timeSlots()->whereDate('slot_date', '2026-10-26')->orderBy('start_time')->get();
        $this->assertSame(['08:00', '09:15', '10:30'], $senin->map(fn ($s) => substr($s->start_time, 0, 5))->all());
        $this->assertSame(0, $profile->timeSlots()->whereDate('slot_date', '2026-11-01')->count());
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'schedule.updated']);
    }

    public function test_jam_selesai_harus_setelah_jam_mulai(): void
    {
        [$user] = $this->terapis();

        $this->actingAs($user)
            ->put(route('terapis.jadwal.update'), $this->payload([1 => ['end_time' => '07:00']]))
            ->assertSessionHasErrors('days.1.end_time');
    }

    public function test_slot_diblokir_tidak_bisa_dipesan_dan_tercatat_di_audit(): void
    {
        $this->travelTo(Carbon::parse('2026-10-26 06:00:00'));
        [$user, $profile] = $this->terapis();
        $this->actingAs($user)->put(route('terapis.jadwal.update'), $this->payload());

        $slot = $profile->timeSlots()->whereDate('slot_date', '2026-10-26')->orderBy('start_time')->firstOrFail();
        $this->assertSame(1, TimeSlot::bookable()->whereKey($slot->id)->count());

        $this->actingAs($user)->patch(route('terapis.jadwal.slot.update', $slot), ['status' => 'blocked'])->assertRedirect();

        $this->assertSame('blocked', $slot->fresh()->status);
        $this->assertSame(0, TimeSlot::bookable()->whereKey($slot->id)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'slot.blocked', 'entity_type' => 'time_slot', 'entity_id' => $slot->id]);
    }

    public function test_slot_yang_sudah_dipesan_tidak_bisa_diubah(): void
    {
        $this->travelTo(Carbon::parse('2026-10-26 06:00:00'));
        [$user, $profile] = $this->terapis();

        $slot = $profile->timeSlots()->create([
            'slot_date' => '2026-10-27',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'status' => 'booked',
        ]);

        $this->actingAs($user)
            ->patch(route('terapis.jadwal.slot.update', $slot), ['status' => 'blocked'])
            ->assertSessionHasErrors('slot');

        $this->assertSame('booked', $slot->fresh()->status);
    }

    public function test_terapis_lain_tidak_boleh_mengubah_slot(): void
    {
        $this->travelTo(Carbon::parse('2026-10-26 06:00:00'));
        [, $profile] = $this->terapis();
        [$lain] = $this->terapis();

        $slot = $profile->timeSlots()->create([
            'slot_date' => '2026-10-27',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'status' => 'available',
        ]);

        $this->actingAs($lain)
            ->patch(route('terapis.jadwal.slot.update', $slot), ['status' => 'blocked'])
            ->assertForbidden();
    }

    public function test_pelanggan_tidak_boleh_membuka_halaman_jadwal(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('terapis.jadwal.index'))->assertForbidden();
    }
}
