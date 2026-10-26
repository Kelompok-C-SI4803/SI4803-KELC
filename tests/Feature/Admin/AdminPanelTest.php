<?php

namespace Tests\Feature\Admin;

use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\TherapistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function makeService(array $override = []): Service
    {
        return Service::create(array_merge([
            'name' => 'Pijat Uji Coba',
            'slug' => 'pijat-uji-coba',
            'default_duration_minutes' => 60,
            'base_price' => 100000,
            'is_active' => true,
        ], $override));
    }

    public function test_guest_cannot_open_admin_dashboard(): void
    {
        $this->assertContains($this->get('/admin')->getStatusCode(), [302, 401]);
    }

    public function test_non_admin_gets_403(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_admin_sees_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertSee('Dasbor Admin')
            ->assertSee('Total Pengguna')
            ->assertSee('Terapis Terverifikasi');
    }

    public function test_admin_can_create_service_and_it_is_logged(): void
    {
        $this->actingAs($this->admin())->post(route('admin.services.store'), [
            'name' => 'Pijat Baru',
            'default_duration_minutes' => 90,
            'base_price' => 150000,
            'is_active' => 1,
        ])->assertRedirect(route('admin.services.index'));

        $this->assertDatabaseHas('services', ['name' => 'Pijat Baru', 'slug' => 'pijat-baru']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'service.created', 'entity_type' => 'service']);
    }

    public function test_duplicate_service_name_is_rejected(): void
    {
        $this->makeService();

        $this->actingAs($this->admin())->post(route('admin.services.store'), [
            'name' => 'Pijat Uji Coba',
            'default_duration_minutes' => 60,
            'base_price' => 90000,
        ])->assertSessionHasErrors('name');
    }

    public function test_admin_can_update_service(): void
    {
        $service = $this->makeService();

        $this->actingAs($this->admin())->put(route('admin.services.update', $service), [
            'name' => 'Pijat Uji Coba',
            'default_duration_minutes' => 60,
            'base_price' => 120000,
            'is_active' => 0,
        ])->assertRedirect(route('admin.services.index'));

        $service->refresh();
        $this->assertSame(120000, (int) $service->base_price);
        $this->assertFalse($service->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'service.updated', 'entity_id' => $service->id]);
    }

    public function test_service_used_by_therapist_cannot_be_deleted(): void
    {
        $service = $this->makeService();
        $profile = TherapistProfile::create(['user_id' => User::factory()->create(['role' => 'therapist'])->id]);
        $profile->services()->attach($service->id, ['price' => 100000, 'duration_minutes' => 60]);

        $this->actingAs($this->admin())->delete(route('admin.services.destroy', $service))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('services', ['id' => $service->id]);
    }

    public function test_unused_service_can_be_deleted(): void
    {
        $service = $this->makeService();

        $this->actingAs($this->admin())->delete(route('admin.services.destroy', $service))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('services', ['id' => $service->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'service.deleted']);
    }

    public function test_admin_can_update_commission_and_it_is_logged(): void
    {
        PlatformSetting::create([
            'key' => 'platform_commission_percent',
            'value' => '10',
            'description' => 'Persentase komisi bagi hasil platform (%)',
        ]);

        $this->actingAs($this->admin())->put(route('admin.commission.update'), [
            'platform_commission_percent' => '12.50',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('platform_settings', [
            'key' => 'platform_commission_percent',
            'value' => '12.5',
            'description' => 'Persentase komisi bagi hasil platform (%)',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'commission.updated']);
    }

    public function test_commission_out_of_range_is_rejected(): void
    {
        PlatformSetting::create(['key' => 'platform_commission_percent', 'value' => '10']);

        $this->actingAs($this->admin())->put(route('admin.commission.update'), [
            'platform_commission_percent' => '80',
        ])->assertSessionHasErrors('platform_commission_percent');

        $this->assertSame('10', PlatformSetting::get('platform_commission_percent'));
    }

    public function test_history_page_shows_logged_changes(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.services.store'), [
            'name' => 'Pijat Riwayat',
            'default_duration_minutes' => 60,
            'base_price' => 80000,
        ]);

        $this->actingAs($admin)->get(route('admin.history'))
            ->assertOk()
            ->assertSee('Layanan ditambahkan')
            ->assertSee('Pijat Riwayat');
    }
}
