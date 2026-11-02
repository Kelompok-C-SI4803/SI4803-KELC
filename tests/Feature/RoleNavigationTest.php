<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * Setiap fitur harus dapat dicapai dari menu sesuai peran, tanpa mengetik URL.
 */
class RoleNavigationTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    public function test_pelanggan_melihat_menu_cari_terapis_dan_cari_jadwal_di_setiap_halamannya(): void
    {
        $customer = User::factory()->create();

        foreach (['home', 'therapists.search', 'therapists.availability', 'profile.edit'] as $page) {
            $this->actingAs($customer)->get(route($page))
                ->assertOk()
                ->assertSee('href="'.route('therapists.search').'"', false)
                ->assertSee('href="'.route('therapists.availability').'"', false)
                ->assertSee('Keluar')
                ->assertDontSee('href="'.route('terapis.jadwal.index').'"', false);
        }
    }

    public function test_terapis_approved_melihat_menu_portal_di_setiap_halaman_portal(): void
    {
        $therapist = $this->createTherapist('approved')->user;

        foreach (['home', 'terapis.jadwal.index', 'therapist.areas.edit', 'therapist.pricing.edit', 'profile.edit'] as $page) {
            $this->actingAs($therapist)->get(route($page))
                ->assertOk()
                ->assertSee('href="'.route('terapis.jadwal.index').'"', false)
                ->assertSee('href="'.route('therapist.areas.edit').'"', false)
                ->assertSee('href="'.route('therapist.pricing.edit').'"', false)
                ->assertSee('Keluar')
                ->assertDontSee('href="'.route('therapists.availability').'"', false);
        }
    }

    public function test_terapis_pending_hanya_melihat_menu_status_pendaftaran(): void
    {
        $therapist = $this->createTherapist('pending')->user;

        $this->actingAs($therapist)->get(route('therapist.verification-status'))
            ->assertOk()
            ->assertSee('Status Pendaftaran')
            ->assertSee('Keluar')
            ->assertDontSee('href="'.route('terapis.jadwal.index').'"', false);
    }

    public function test_admin_melihat_tautan_dasbor_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'"', false);
    }

    public function test_tamu_tidak_melihat_menu_peran(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('href="'.route('therapists.availability').'"', false)
            ->assertDontSee('href="'.route('terapis.jadwal.index').'"', false);
    }
}
