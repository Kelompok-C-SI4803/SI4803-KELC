<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * PPLKELC-63 — Bilah hitam di atas halaman sudah dihapus dari semua layout.
 */
class SiteHeaderTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    public function test_bilah_hitam_tidak_ada_di_beranda_dan_halaman_auth(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('class="top-bar"', false);
        $this->get(route('login'))->assertOk()->assertDontSee('class="top-bar"', false);
    }

    public function test_bilah_hitam_tidak_ada_di_halaman_pelanggan_terapis_dan_admin(): void
    {
        $pelanggan = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $terapis = $this->createTherapist();

        $this->actingAs($pelanggan)->get(route('orders.mine'))
            ->assertOk()->assertDontSee('class="top-bar"', false);
        $this->actingAs($terapis->user)->get(route('therapist.orders.index'))
            ->assertOk()->assertDontSee('class="top-bar"', false);
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()->assertDontSee('class="top-bar"', false);
    }
}
