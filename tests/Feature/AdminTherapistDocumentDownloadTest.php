<?php

namespace Tests\Feature;

use App\Models\TherapistDocument;
use App\Models\TherapistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTherapistDocumentDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_a_private_therapist_document(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $therapist = User::factory()->therapist()->create();
        $profile = $therapist->therapistProfile()->create();
        $filePath = 'documents/'.$profile->id.'/ktp/identity.pdf';
        $contents = 'private identity document';
        Storage::disk('local')->put($filePath, $contents);
        $document = $profile->documents()->create([
            'document_type' => 'ktp',
            'document_name' => 'identity.pdf',
            'file_path' => $filePath,
            'integrity_hash' => hash('sha256', $contents),
            'mime_type' => 'application/pdf',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.therapists.documents.download', [$profile, $document]));

        $response->assertDownload('identity.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($contents, $response->streamedContent());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'therapist_document.downloaded',
            'entity_type' => 'TherapistDocument',
            'entity_id' => $document->id,
        ]);
    }

    public function test_guest_cannot_download_a_therapist_document(): void
    {
        $profile = $this->createTherapistProfile();
        $document = $this->createDocument($profile, 'documents/'.$profile->id.'/ktp/identity.pdf');

        $response = $this->get(route('admin.therapists.documents.download', [$profile, $document]));

        $response->assertRedirect(route('login'));
    }

    public function test_non_admin_users_cannot_download_a_therapist_document(): void
    {
        $profile = $this->createTherapistProfile();
        $document = $this->createDocument($profile, 'documents/'.$profile->id.'/ktp/identity.pdf');

        foreach (['customer', 'therapist'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('admin.therapists.documents.download', [$profile, $document]))
                ->assertForbidden();
        }
    }

    public function test_document_must_belong_to_the_requested_therapist(): void
    {
        $profile = $this->createTherapistProfile();
        $otherProfile = $this->createTherapistProfile();
        $document = $this->createDocument($otherProfile, 'documents/'.$otherProfile->id.'/ktp/identity.pdf');

        $response = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.therapists.documents.download', [$profile, $document]));

        $response->assertNotFound();
    }

    public function test_document_path_must_stay_inside_its_private_profile_directory(): void
    {
        $profile = $this->createTherapistProfile();
        $document = $this->createDocument($profile, 'documents/'.$profile->id.'/ktp/../identity.pdf');

        $response = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.therapists.documents.download', [$profile, $document]));

        $response->assertNotFound();
    }

    public function test_document_download_is_rejected_when_integrity_hash_does_not_match(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $profile = $this->createTherapistProfile();
        $filePath = 'documents/'.$profile->id.'/ktp/identity.pdf';
        Storage::disk('local')->put($filePath, 'tampered document');
        $document = $profile->documents()->create([
            'document_type' => 'ktp',
            'document_name' => 'identity.pdf',
            'file_path' => $filePath,
            'integrity_hash' => hash('sha256', 'original document'),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.therapists.documents.download', [$profile, $document]));

        $response->assertInternalServerError();
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'therapist_document.downloaded',
            'entity_id' => $document->id,
        ]);
    }

    private function createTherapistProfile(): TherapistProfile
    {
        $therapist = User::factory()->therapist()->create();

        return $therapist->therapistProfile()->create();
    }

    private function createDocument(TherapistProfile $profile, string $filePath): TherapistDocument
    {
        return $profile->documents()->create([
            'document_type' => 'ktp',
            'document_name' => 'identity.pdf',
            'file_path' => $filePath,
            'mime_type' => 'application/pdf',
        ]);
    }
}
