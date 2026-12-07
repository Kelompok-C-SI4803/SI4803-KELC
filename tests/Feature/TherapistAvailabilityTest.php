<?php

namespace Tests\Feature;

use App\Models\ServiceArea;
use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TherapistAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private function area(string $subdistrict = 'Coblong'): ServiceArea
    {
        return ServiceArea::create([
            'city' => 'Bandung',
            'district' => 'Coblong',
            'subdistrict' => $subdistrict,
            'postal_code' => '40132',
            'is_active' => true,
        ]);
    }

    private function therapist(string $name, ServiceArea $area, string $status = 'approved'): TherapistProfile
    {
        $user = User::factory()->create(['role' => 'therapist', 'name' => $name]);
        $profile = TherapistProfile::create(['user_id' => $user->id, 'status' => $status]);
        $profile->serviceAreas()->attach($area->id, ['transport_fee' => 10000]);

        return $profile;
    }

    private function slot(TherapistProfile $profile, string $date, string $start, string $end, string $status = 'available'): TimeSlot
    {
        return TimeSlot::create([
            'therapist_profile_id' => $profile->id,
            'slot_date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'status' => $status,
        ]);
    }

    private function search(ServiceArea $area, string $date, string $time = '10:00')
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        return $this->actingAs($customer)->get(route('therapists.availability', [
            'date' => $date,
            'time' => $time,
            'service_area_id' => $area->id,
        ]));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/cari-terapis')->assertRedirect('/login');
    }

    public function test_therapist_and_admin_cannot_open_page(): void
    {
        $therapist = User::factory()->create(['role' => 'therapist', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($therapist)->get('/cari-terapis')->assertForbidden();
        $this->actingAs($admin)->get('/cari-terapis')->assertForbidden();
    }

    public function test_shows_approved_therapist_with_available_slot(): void
    {
        $area = $this->area();
        $date = now()->addDays(2)->toDateString();
        $profile = $this->therapist('Terapis Budi', $area);
        $this->slot($profile, $date, '09:00:00', '11:00:00');

        $this->search($area, $date)->assertOk()->assertSee('Terapis Budi');
    }

    public function test_excludes_pending_therapist(): void
    {
        $area = $this->area();
        $date = now()->addDays(2)->toDateString();
        $profile = $this->therapist('Terapis Pending', $area, 'pending');
        $this->slot($profile, $date, '09:00:00', '11:00:00');

        $this->search($area, $date)->assertOk()->assertDontSee('Terapis Pending');
    }

    // AUDIT 4: terapis dengan akun nonaktif tidak boleh muncul di hasil pencarian
    public function test_excludes_inactive_therapist_account(): void
    {
        $area = $this->area();
        $date = now()->addDays(2)->toDateString();
        $profile = $this->therapist('Terapis Nonaktif', $area);
        $profile->user->update(['is_active' => false]);
        $this->slot($profile, $date, '09:00:00', '11:00:00');

        $this->search($area, $date)->assertOk()->assertDontSee('Terapis Nonaktif');
    }

    // AUDIT 4: terapis nonaktif juga tidak boleh muncul di rekomendasi slot terdekat
    public function test_inactive_therapist_is_not_in_slot_recommendations(): void
    {
        $area = $this->area();
        $profile = $this->therapist('Terapis Nonaktif Sore', $area);
        $profile->user->update(['is_active' => false]);
        $this->slot($profile, now()->addDays(3)->toDateString(), '14:00:00', '16:00:00');

        $this->search($area, now()->addDays(2)->toDateString())
            ->assertOk()
            ->assertSee('Tidak ada terapis tersedia')
            ->assertDontSee('Terapis Nonaktif Sore');
    }

    public function test_excludes_therapist_from_other_area(): void
    {
        $area = $this->area('Coblong');
        $otherArea = $this->area('Dago');
        $date = now()->addDays(2)->toDateString();
        $profile = $this->therapist('Terapis Luar', $otherArea);
        $this->slot($profile, $date, '09:00:00', '11:00:00');

        $this->search($area, $date)->assertOk()->assertDontSee('Terapis Luar');
    }

    public function test_excludes_booked_slot(): void
    {
        $area = $this->area();
        $date = now()->addDays(2)->toDateString();
        $profile = $this->therapist('Terapis Penuh', $area);
        $this->slot($profile, $date, '09:00:00', '11:00:00', 'booked');

        $this->search($area, $date)->assertOk()->assertDontSee('Terapis Penuh');
    }

    public function test_shows_nearest_slot_recommendation_when_empty(): void
    {
        $area = $this->area();
        $profile = $this->therapist('Terapis Sore', $area);
        $this->slot($profile, now()->addDays(3)->toDateString(), '14:00:00', '16:00:00');

        $this->search($area, now()->addDays(2)->toDateString())
            ->assertOk()
            ->assertSee('Tidak ada terapis tersedia')
            ->assertSee('Rekomendasi slot terdekat')
            ->assertSee('Terapis Sore');
    }

    public function test_bulan_pada_kartu_jadwal_memakai_bahasa_indonesia(): void
    {
        $this->travelTo(Carbon::parse('2026-11-18 10:00:00', 'Asia/Jakarta'));

        $area = $this->area();
        $profile = $this->therapist('Terapis Desember', $area);
        $this->slot($profile, '2026-12-01', '09:00:00', '11:00:00');

        $this->search($area, '2026-12-01')
            ->assertOk()
            ->assertSee('01 Des 2026')
            ->assertDontSee('01 Dec 2026');
    }

    public function test_validation_requires_all_fields(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->actingAs($customer)->get('/cari-terapis?date=')
            ->assertSessionHasErrors(['date', 'time', 'service_area_id']);
    }
}
