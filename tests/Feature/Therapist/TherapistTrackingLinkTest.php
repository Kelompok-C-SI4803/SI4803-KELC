<?php

namespace Tests\Feature\Therapist;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * PBI 25 — Pesan ojek online dan bagikan posisi terapis.
 */
class TherapistTrackingLinkTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    private const LINK = 'https://maps.google.com/?q=-6.9175,107.6191';

    public function test_terapis_pemilik_bisa_menyimpan_link_https(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->confirmed()->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.tracking', $order), ['driver_tracking_url' => self::LINK])
            ->assertSessionHas('success');

        $this->assertSame(self::LINK, $order->fresh()->driver_tracking_url);
    }

    public function test_terapis_lain_tidak_bisa_mengisi_link(): void
    {
        $pemilik = $this->createTherapist();
        $lain = $this->createTherapist();
        $order = Order::factory()->confirmed()->create(['therapist_profile_id' => $pemilik->id]);

        $this->actingAs($lain->user)
            ->patch(route('therapist.orders.tracking', $order), ['driver_tracking_url' => self::LINK])
            ->assertForbidden();

        $this->assertNull($order->fresh()->driver_tracking_url);
    }

    public function test_link_selain_https_ditolak(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->confirmed()->create(['therapist_profile_id' => $profile->id]);

        foreach (['http://maps.google.com/?q=1,2', 'javascript:alert(1)', 'bukan-url'] as $link) {
            $this->actingAs($profile->user)
                ->patch(route('therapist.orders.tracking', $order), ['driver_tracking_url' => $link])
                ->assertSessionHasErrors('driver_tracking_url');
        }

        $this->assertNull($order->fresh()->driver_tracking_url);
    }

    public function test_link_hanya_bisa_diisi_untuk_pesanan_confirmed(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->create(['therapist_profile_id' => $profile->id, 'status' => 'pending_approval']);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.tracking', $order), ['driver_tracking_url' => self::LINK])
            ->assertSessionHas('error');

        $this->assertNull($order->fresh()->driver_tracking_url);
    }

    public function test_hanya_pelanggan_pemilik_yang_melihat_tombol_lacak(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->confirmed()->create([
            'therapist_profile_id' => $profile->id,
            'driver_tracking_url' => self::LINK,
        ]);

        $this->actingAs($order->customer)
            ->get(route('orders.mine'))
            ->assertSee('Lacak perjalanan terapis')
            ->assertSee(self::LINK, false);

        $lain = User::factory()->create(['role' => 'customer']);
        $this->actingAs($lain)
            ->get(route('orders.mine'))
            ->assertDontSee('Lacak perjalanan terapis');
    }
}
