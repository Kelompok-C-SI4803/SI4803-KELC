<?php

namespace Tests\Feature;

use App\Models\TherapistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TherapistVerificationStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_therapist_sees_waiting_for_admin_message(): void
    {
        $therapist = $this->createTherapistProfile('pending');

        $response = $this->actingAs($therapist->user)
            ->get(route('therapist.verification-status'));

        $response->assertOk()
            ->assertSee('Menunggu Verifikasi Admin');
    }

    public function test_rejected_therapist_sees_the_rejection_reason(): void
    {
        $therapist = $this->createTherapistProfile(
            'rejected',
            'Sertifikat keahlian tidak terbaca. Silakan unggah ulang.',
        );

        $response = $this->actingAs($therapist->user)
            ->get(route('therapist.verification-status'));

        $response->assertOk()
            ->assertSee('Pendaftaran Ditolak')
            ->assertSee('Sertifikat keahlian tidak terbaca. Silakan unggah ulang.');
    }

    public function test_pending_therapist_login_uses_the_therapist_home_url(): void
    {
        $therapist = $this->createTherapistProfile('pending');

        $response = $this->post(route('login'), [
            'email' => $therapist->user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('terapis.jadwal.index'));
    }

    public function test_unapproved_therapist_is_redirected_from_schedule_pricing_and_area_features(): void
    {
        $routes = [
            ['GET', route('therapist.areas.edit')],
            ['PUT', route('therapist.areas.update')],
            ['GET', route('therapist.pricing.edit')],
            ['PUT', route('therapist.pricing.update')],
            ['GET', route('terapis.jadwal.index')],
            ['PUT', route('terapis.jadwal.update')],
        ];

        foreach (['pending', 'rejected'] as $status) {
            $therapist = $this->createTherapistProfile($status);
            $this->actingAs($therapist->user);

            foreach ($routes as [$method, $url]) {
                $this->call($method, $url)
                    ->assertRedirect(route('therapist.verification-status'));
            }
        }
    }

    public function test_approved_therapist_can_access_the_pricing_feature(): void
    {
        $therapist = $this->createTherapistProfile('approved');

        $response = $this->actingAs($therapist->user)
            ->get(route('therapist.pricing.edit'));

        $response->assertOk();
    }

    public function test_admin_rejection_saves_a_reason_for_the_therapist(): void
    {
        $therapist = $this->createTherapistProfile('pending');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->patch(
            route('admin.therapists.reject', $therapist->id),
            ['rejection_reason' => 'Identitas tidak terbaca.'],
        );

        $response->assertRedirect(route('admin.therapists.verification'));
        $this->assertDatabaseHas('therapist_profiles', [
            'id' => $therapist->id,
            'status' => 'rejected',
            'rejection_reason' => 'Identitas tidak terbaca.',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'therapist.rejected',
            'entity_type' => 'therapist_profile',
            'entity_id' => $therapist->id,
        ]);
    }

    public function test_admin_approval_updates_status_and_records_an_audit_entry(): void
    {
        $therapist = $this->createTherapistProfile('pending');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->patch(
            route('admin.therapists.approve', $therapist->id),
        );

        $response->assertRedirect(route('admin.therapists.verification'));
        $this->assertDatabaseHas('therapist_profiles', [
            'id' => $therapist->id,
            'status' => 'approved',
            'verified_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'therapist.approved',
            'entity_type' => 'therapist_profile',
            'entity_id' => $therapist->id,
        ]);
    }

    public function test_admin_cannot_reject_a_therapist_without_a_reason(): void
    {
        $therapist = $this->createTherapistProfile('pending');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->patch(
            route('admin.therapists.reject', $therapist->id),
        );

        $response->assertSessionHasErrors(['rejection_reason']);
        $this->assertDatabaseHas('therapist_profiles', [
            'id' => $therapist->id,
            'status' => 'pending',
        ]);
    }

    private function createTherapistProfile(string $status, ?string $rejectionReason = null): TherapistProfile
    {
        $therapist = User::factory()->therapist()->create();

        return $therapist->therapistProfile()->create([
            'status' => $status,
            'rejection_reason' => $rejectionReason,
        ]);
    }
}
