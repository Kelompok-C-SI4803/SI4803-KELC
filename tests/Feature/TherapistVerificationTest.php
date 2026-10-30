<?php

namespace Tests\Feature;

use App\Models\TherapistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TherapistVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function pendingProfile(): TherapistProfile
    {
        $user = User::factory()->create(['role' => 'therapist']);

        return TherapistProfile::create(['user_id' => $user->id, 'status' => 'pending']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_guest_cannot_access_verification_routes(): void
    {
        $profile = $this->pendingProfile();

        $this->get('/admin/therapists/verification')->assertRedirect('/login');
        $this->patch("/admin/therapists/{$profile->id}/approve")->assertRedirect('/login');
        $this->assertSame('pending', $profile->fresh()->status);
    }

    public function test_non_admin_cannot_approve(): void
    {
        $profile = $this->pendingProfile();
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $response = $this->actingAs($customer)->patch("/admin/therapists/{$profile->id}/approve");

        $this->assertContains($response->getStatusCode(), [302, 403, 404]);
        $this->assertSame('pending', $profile->fresh()->status);
    }

    public function test_admin_can_approve_and_fields_are_filled(): void
    {
        $profile = $this->pendingProfile();
        $admin = $this->admin();

        $this->actingAs($admin)->patch("/admin/therapists/{$profile->id}/approve")
            ->assertRedirect(route('admin.therapists.verification'));

        $profile->refresh();
        $this->assertSame('approved', $profile->status);
        $this->assertNotNull($profile->verified_at);
        $this->assertSame($admin->id, $profile->verified_by);
    }

    public function test_reject_requires_reason(): void
    {
        $profile = $this->pendingProfile();

        $this->actingAs($this->admin())->patch("/admin/therapists/{$profile->id}/reject", [])
            ->assertSessionHasErrors('rejection_reason');
        $this->assertSame('pending', $profile->fresh()->status);
    }

    public function test_reject_saves_reason(): void
    {
        $profile = $this->pendingProfile();

        $this->actingAs($this->admin())->patch("/admin/therapists/{$profile->id}/reject", [
            'rejection_reason' => 'Dokumen identitas tidak terbaca.',
        ])->assertRedirect(route('admin.therapists.verification'));

        $profile->refresh();
        $this->assertSame('rejected', $profile->status);
        $this->assertSame('Dokumen identitas tidak terbaca.', $profile->rejection_reason);
    }
}