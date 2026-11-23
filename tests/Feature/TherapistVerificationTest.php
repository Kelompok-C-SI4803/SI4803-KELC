<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\TherapistDocument;
use App\Models\TherapistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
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

    private function documentFor(TherapistProfile $profile, bool $withFile = true): TherapistDocument
    {
        $path = 'documents/'.$profile->id.'/ktp/test.pdf';
        if ($withFile) {
            Storage::disk('local')->put($path, 'isi dokumen');
        }

        return TherapistDocument::create([
            'therapist_profile_id' => $profile->id,
            'document_type' => 'ktp',
            'document_name' => 'test.pdf',
            'file_path' => $path,
            'file_size' => 11,
            'mime_type' => 'application/pdf',
        ]);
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

        $this->actingAs($customer)
            ->patch("/admin/therapists/{$profile->id}/approve")
            ->assertForbidden();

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

    public function test_approve_and_reject_write_audit_log(): void
    {
        $admin = $this->admin();
        $a = $this->pendingProfile();
        $b = $this->pendingProfile();

        $this->actingAs($admin)->patch("/admin/therapists/{$a->id}/approve");
        $this->actingAs($admin)->patch("/admin/therapists/{$b->id}/reject", [
            'rejection_reason' => 'Dokumen identitas tidak terbaca.',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'therapist.approved',
            'entity_type' => 'therapist_profile',
            'entity_id' => $a->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'therapist.rejected',
            'entity_type' => 'therapist_profile',
            'entity_id' => $b->id,
        ]);
    }

    // AUDIT 8: klik "Setujui" dua kali tidak menimpa verified_at dan tidak membuat log ganda
    public function test_approve_dua_kali_ditolak_dan_tidak_menimpa_data(): void
    {
        $admin = $this->admin();
        $profile = $this->pendingProfile();

        $this->actingAs($admin)->patch("/admin/therapists/{$profile->id}/approve");
        $verifiedPertama = (string) $profile->fresh()->verified_at;

        $this->travel(5)->minutes();

        $this->actingAs($admin)->patch("/admin/therapists/{$profile->id}/approve")
            ->assertRedirect(route('admin.therapists.verification'))
            ->assertSessionHas('error');

        $this->assertSame($verifiedPertama, (string) $profile->fresh()->verified_at);
        $this->assertSame(1, AuditLog::where('action', 'therapist.approved')
            ->where('entity_id', $profile->id)->count());
    }

    // AUDIT 8: tolak dua kali mempertahankan alasan pertama dan tidak membuat log ganda
    public function test_reject_dua_kali_ditolak_dan_alasan_pertama_dipertahankan(): void
    {
        $admin = $this->admin();
        $profile = $this->pendingProfile();

        $this->actingAs($admin)->patch("/admin/therapists/{$profile->id}/reject", [
            'rejection_reason' => 'Dokumen identitas tidak terbaca.',
        ]);

        $this->actingAs($admin)->patch("/admin/therapists/{$profile->id}/reject", [
            'rejection_reason' => 'Alasan lain yang seharusnya tidak dipakai.',
        ])->assertSessionHas('error');

        $this->assertSame('Dokumen identitas tidak terbaca.', $profile->fresh()->rejection_reason);
        $this->assertSame(1, AuditLog::where('action', 'therapist.rejected')
            ->where('entity_id', $profile->id)->count());
    }

    // AUDIT 8: bila pencatatan audit gagal, status tidak boleh berubah (satu transaksi)
    public function test_approve_dibatalkan_bila_pencatatan_audit_gagal(): void
    {
        $profile = $this->pendingProfile();
        $admin = $this->admin();

        AuditLog::creating(function () {
            throw new RuntimeException('Log gagal disimpan.');
        });

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($admin)->patch("/admin/therapists/{$profile->id}/approve");
            $this->fail('Seharusnya melempar exception.');
        } catch (RuntimeException) {
            // diharapkan
        }

        $profile->refresh();
        $this->assertSame('pending', $profile->status);
        $this->assertNull($profile->verified_at);
    }

    // AUDIT 8: terapis yang sebelumnya ditolak masih boleh disetujui (tinjau ulang)
    public function test_terapis_yang_ditolak_masih_dapat_disetujui_ulang(): void
    {
        $admin = $this->admin();
        $profile = $this->pendingProfile();

        $this->actingAs($admin)->patch("/admin/therapists/{$profile->id}/reject", [
            'rejection_reason' => 'Dokumen identitas tidak terbaca.',
        ]);
        $this->actingAs($admin)->patch("/admin/therapists/{$profile->id}/approve")
            ->assertSessionHas('success');

        $profile->refresh();
        $this->assertSame('approved', $profile->status);
        $this->assertNull($profile->rejection_reason);
    }

    public function test_admin_can_view_document_and_it_is_logged(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $doc = $this->documentFor($this->pendingProfile());

        $this->actingAs($admin)->get(route('admin.therapists.documents.download', $doc))->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'therapist.document_viewed',
            'entity_id' => $doc->id,
        ]);
    }

    public function test_guest_and_non_admin_cannot_view_document(): void
    {
        Storage::fake('local');
        $doc = $this->documentFor($this->pendingProfile());
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->get(route('admin.therapists.documents.download', $doc))->assertRedirect('/login');

        $this->actingAs($customer)
            ->get(route('admin.therapists.documents.download', $doc))
            ->assertForbidden();
    }

    public function test_missing_file_returns_404(): void
    {
        Storage::fake('local');
        $doc = $this->documentFor($this->pendingProfile(), false);

        $this->actingAs($this->admin())->get(route('admin.therapists.documents.download', $doc))->assertNotFound();
    }
}
