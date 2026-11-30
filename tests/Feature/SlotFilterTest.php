<?php

namespace Tests\Feature;

use App\Models\ServiceArea;
use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlotFilterTest extends TestCase
{
    use RefreshDatabase;

    private TherapistProfile $profile;

    private ServiceArea $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->area = ServiceArea::create([
            'city' => 'Bandung',
            'district' => 'Coblong',
            'subdistrict' => 'Dago',
            'is_active' => true,
        ]);

        $this->profile = TherapistProfile::factory()->create([
            'user_id' => User::factory()->therapist(),
            'status' => 'approved',
        ]);

        $this->profile->serviceAreas()->attach($this->area->id, ['transport_fee' => 10000]);
    }

    private function slot(string $start, string $end, string $status = 'available'): TimeSlot
    {
        return TimeSlot::factory()->create([
            'therapist_profile_id' => $this->profile->id,
            'slot_date' => today()->addDay()->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'status' => $status,
        ]);
    }

    private function search(string $time)
    {
        return $this->actingAs(User::factory()->create())
            ->get(route('therapists.availability', [
                'date' => today()->addDay()->toDateString(),
                'time' => $time,
                'service_area_id' => $this->area->id,
            ]));
    }

    private function link(TimeSlot $slot): string
    {
        return 'href="'.route('orders.create', $slot).'"';
    }

    public function test_slot_hasil_filter_bisa_langsung_dipilih(): void
    {
        $slot = $this->slot('10:00:00', '11:00:00');

        $this->search('10:00')
            ->assertOk()
            ->assertSee($this->link($slot), false);
    }

    public function test_slot_terisi_tidak_bisa_dipilih(): void
    {
        $available = $this->slot('10:00:00', '11:00:00');
        $booked = $this->slot('09:30:00', '10:30:00', 'booked');

        $this->search('10:00')
            ->assertOk()
            ->assertSee($this->link($available), false)
            ->assertDontSee($this->link($booked), false);
    }

    public function test_slot_rekomendasi_bisa_langsung_dipilih(): void
    {
        $slot = $this->slot('13:00:00', '14:00:00');

        $this->search('08:00')
            ->assertOk()
            ->assertSee('Rekomendasi slot terdekat')
            ->assertSee($this->link($slot), false);
    }
}
