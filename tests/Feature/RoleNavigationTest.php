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

    public function test_cari_jadwal_menjadi_menu_utama_dan_cari_terapis_menu_sekunder(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('profile.edit'))
            ->assertOk()
            ->assertSeeInOrder([
                'href="'.route('therapists.availability').'"',
                'href="'.route('therapists.search').'"',
            ], false);
    }

    public function test_tombol_utama_beranda_pelanggan_mengarah_ke_cari_jadwal(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('home'))
            ->assertOk()
            ->assertSee('Cari Jadwal Terapis')
            ->assertSee('href="'.route('therapists.availability').'"', false);
    }

    public function test_tombol_utama_beranda_tamu_mengarah_ke_login_dan_terapis_ke_portalnya(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Mulai Pesan Layanan')
            ->assertDontSee('Cari Jadwal Terapis');

        $therapist = $this->createTherapist('approved')->user;

        $this->actingAs($therapist)->get(route('home'))
            ->assertOk()
            ->assertSee('Buka Halaman Saya')
            ->assertDontSee('Cari Jadwal Terapis');
    }

    public function test_tamu_yang_membuka_cari_jadwal_diarahkan_login_lalu_kembali_ke_cari_jadwal(): void
    {
        $this->get(route('therapists.availability'))->assertRedirect(route('login'));

        $customer = User::factory()->create(['password' => bcrypt('password123')]);

        $this->post('/login', ['email' => $customer->email, 'password' => 'password123'])
            ->assertRedirect(route('therapists.availability'));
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

    public function test_admin_melihat_semua_menu_admin_di_navbar_utama_pada_setiap_halaman(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['home', 'admin.dashboard', 'admin.audit-log.index', 'profile.edit'] as $page) {
            $this->actingAs($admin)->get(route($page))
                ->assertOk()
                ->assertSee('href="'.route('admin.services.index').'"', false)
                ->assertSee('href="'.route('admin.commission.edit').'"', false)
                ->assertSee('href="'.route('admin.history').'"', false)
                ->assertSee('href="'.route('admin.therapists.verification').'"', false)
                ->assertSee('href="'.route('admin.transactions.index').'"', false)
                ->assertSee('href="'.route('admin.users.index').'"', false)
                ->assertSee('href="'.route('admin.reviews.index').'"', false)
                ->assertSee('href="'.route('admin.audit-log.index').'"', false)
                ->assertDontSee('admin-tabs', false);
        }
    }

    public function test_navbar_hanya_satu_dan_punya_hamburger_dan_dropdown_di_semua_peran(): void
    {
        $users = [
            User::factory()->create(),
            $this->createTherapist('approved')->user,
            User::factory()->admin()->create(),
        ];

        foreach ($users as $user) {
            $html = $this->actingAs($user)->get(route('home'))->assertOk()->getContent();

            $this->assertSame(1, substr_count($html, 'aria-label="Navigasi Utama"'));
            $this->assertStringContainsString('class="nav-toggle"', $html);
            $this->assertStringContainsString('aria-controls="header-menu"', $html);
            $this->assertStringContainsString('data-nav-more', $html);
        }
    }

    public function test_menu_aktif_ditandai_aria_current(): void
    {
        $therapist = $this->createTherapist('approved')->user;

        $html = $this->actingAs($therapist)->get(route('therapist.orders.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<a href="'.preg_quote(route('therapist.orders.index'), '/').'"\s+aria-current="page"/',
            $html,
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<a href="'.preg_quote(route('terapis.jadwal.index'), '/').'"\s+aria-current="page"/',
            $html,
        );
    }
}
