<?php

namespace Tests\Feature;

use App\Models\ServiceArea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Data hasil `migrate:fresh --seed` harus langsung bisa didemokan: terapis Ahmad tampil di pencarian pelanggan.
 */
class SeededDemoDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_pelanggan_melihat_terapis_ahmad_di_cari_terapis(): void
    {
        $customer = User::where('email', 'pelanggan.siti@pijatnetra.id')->firstOrFail();

        $this->actingAs($customer)->get(route('therapists.search'))
            ->assertOk()
            ->assertSee('Terapis Ahmad Hidayat')
            ->assertDontSee('Terapis Budi Santoso');
    }

    public function test_pelanggan_menemukan_ahmad_di_cari_jadwal_besok(): void
    {
        $customer = User::where('email', 'pelanggan.siti@pijatnetra.id')->firstOrFail();
        $coblong = ServiceArea::where('district', 'Coblong')->firstOrFail();

        $this->actingAs($customer)->get(route('therapists.availability', [
            'date' => now()->addDay()->toDateString(),
            'time' => '08:30',
            'service_area_id' => $coblong->id,
        ]))->assertOk()->assertSee('Terapis Ahmad Hidayat');
    }

    public function test_profil_ahmad_menampilkan_layanan_dan_jadwal_tersedia(): void
    {
        $ahmad = User::where('email', 'terapis.ahmad@pijatnetra.id')->firstOrFail()->therapistProfile;

        $this->get(route('therapists.show', $ahmad))
            ->assertOk()
            ->assertSee('Pijat Tradisional Kebugaran')
            ->assertSee('Jadwal Tersedia')
            ->assertDontSee('Belum ada slot yang tersedia');
    }
}
