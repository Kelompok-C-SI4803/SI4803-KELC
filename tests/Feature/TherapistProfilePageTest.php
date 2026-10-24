<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

class TherapistProfilePageTest extends TestCase
{
    use CreatesTherapist, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_profil_terapis_approved_menampilkan_detail(): void
    {
        $profile = $this->createTherapist('approved');
        $service = Service::create([
            'name' => 'Pijat Tradisional', 'slug' => 'pijat-tradisional',
            'default_duration_minutes' => 60, 'base_price' => 100000, 'is_active' => true,
        ]);
        $profile->services()->attach($service->id, ['price' => 120000, 'duration_minutes' => 90, 'is_offered' => true]);

        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'order_number' => 'T-0001', 'customer_id' => $customer->id,
            'therapist_profile_id' => $profile->id, 'service_id' => $service->id,
            'booking_date' => '2026-10-01', 'booking_time' => '10:00:00', 'duration_minutes' => 90,
            'service_address' => 'Bandung', 'total_amount' => 120000, 'status' => 'completed',
        ]);
        Review::create([
            'order_id' => $order->id, 'customer_id' => $customer->id,
            'therapist_profile_id' => $profile->id, 'rating' => 5,
            'comment' => 'Terapisnya ramah sekali', 'is_visible' => true,
        ]);

        $this->get(route('therapists.show', $profile))
            ->assertOk()
            ->assertSee($profile->user->name)
            ->assertSee('Terapis pijat tunanetra bersertifikat.')
            ->assertSee('90 menit')
            ->assertSee('Rp 120.000')
            ->assertSee('Terapisnya ramah sekali');
    }

    public function test_profil_terapis_belum_approved_menghasilkan_404(): void
    {
        $profile = $this->createTherapist('pending');

        $this->get(route('therapists.show', $profile))->assertNotFound();
    }
}
