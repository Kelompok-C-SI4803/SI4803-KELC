<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\TherapistProfile;
use App\Models\User;
use App\Support\AuditTrail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_record_menyimpan_pengguna_dan_menyembunyikan_data_sensitif(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $terapis = User::factory()->create(['role' => 'therapist']);
        $profile = TherapistProfile::create(['user_id' => $terapis->id]);

        $this->actingAs($admin);
        AuditTrail::record('therapist.approved', 'therapist_profile', $profile->id, ['status' => 'pending', 'nik' => '3273000000000001'], ['status' => 'approved']);

        $log = AuditLog::firstOrFail();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('therapist_profile', $log->entity_type);
        $this->assertSame($profile->id, $log->entity_id);
        $this->assertSame('[disembunyikan]', $log->old_values['nik']);
        $this->assertSame('approved', $log->new_values['status']);
    }

    public function test_admin_dapat_melihat_halaman_log(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        AuditTrail::record('slot.blocked', 'time_slot');

        $this->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSee('slot.blocked')
            ->assertSee('href="'.route('admin.audit-log.index').'"', false);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.audit-log.index'))->assertRedirect(route('login'));
    }

    public function test_therapist_ditolak(): void
    {
        $therapist = User::factory()->create(['role' => 'therapist']);

        $this->actingAs($therapist)->get(route('admin.audit-log.index'))->assertForbidden();
    }

    public function test_non_admin_ditolak(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('admin.audit-log.index'))->assertForbidden();
    }
}
