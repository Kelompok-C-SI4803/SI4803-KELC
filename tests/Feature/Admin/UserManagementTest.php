<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_melihat_daftar_pelanggan_dan_terapis_saja(): void
    {
        $pelanggan = User::factory()->create(['role' => 'customer', 'name' => 'Pelanggan Uji']);
        $admin2 = User::factory()->create(['role' => 'admin', 'name' => 'Admin Lain Uji']);

        $this->actingAs($this->admin())
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Pelanggan Uji')
            ->assertDontSee('Admin Lain Uji');
    }

    public function test_filter_peran(): void
    {
        User::factory()->create(['role' => 'customer', 'name' => 'Pelanggan Uji']);
        User::factory()->create(['role' => 'therapist', 'name' => 'Terapis Uji']);

        $this->actingAs($this->admin())
            ->get(route('admin.users.index', ['role' => 'therapist']))
            ->assertSee('Terapis Uji')
            ->assertDontSee('Pelanggan Uji');
    }

    public function test_admin_menonaktifkan_akun_dengan_alasan_dan_tercatat(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.users.deactivate', $user), ['reason' => 'Melanggar ketentuan layanan'])
            ->assertRedirect();

        $this->assertFalse((bool) $user->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'user.deactivated',
            'entity_id' => $user->id,
        ]);
    }

    public function test_admin_mengaktifkan_kembali_akun(): void
    {
        $user = User::factory()->create(['role' => 'therapist', 'is_active' => false]);

        $this->actingAs($this->admin())
            ->patch(route('admin.users.activate', $user), ['reason' => 'Sudah klarifikasi'])
            ->assertRedirect();

        $this->assertTrue((bool) $user->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.activated', 'entity_id' => $user->id]);
    }

    public function test_alasan_wajib(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->actingAs($this->admin())
            ->patch(route('admin.users.deactivate', $user), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertTrue((bool) $user->fresh()->is_active);
    }

    public function test_menonaktifkan_akun_yang_sudah_nonaktif_ditolak(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'is_active' => false]);

        $this->actingAs($this->admin())
            ->patch(route('admin.users.deactivate', $user), ['reason' => 'Coba lagi saja'])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.deactivated']);
    }

    public function test_akun_admin_tidak_dapat_dinonaktifkan(): void
    {
        $lain = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($this->admin())
            ->patch(route('admin.users.deactivate', $lain), ['reason' => 'Percobaan nonaktif admin'])
            ->assertForbidden();

        $this->assertTrue((bool) $lain->fresh()->is_active);
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->actingAs($this->admin())
            ->patch(route('admin.users.deactivate', $user), ['reason' => 'Melanggar ketentuan layanan']);

        $this->post('/logout');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_pelanggan_tidak_boleh_mengakses(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $target = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($customer)
            ->patch(route('admin.users.deactivate', $target), ['reason' => 'Percobaan tidak sah'])
            ->assertForbidden();
    }
}
