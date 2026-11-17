<?php

namespace Tests\Feature;

use App\Models\TherapistProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TherapistRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_includes_accessible_live_validation(): void
    {
        $response = $this->get('/register?role=therapist');

        $response->assertOk()
            ->assertSee('action="'.route('register').'"', false)
            ->assertSee('name="bio"', false)
            ->assertSee('name="years_of_experience"', false)
            ->assertSee('name="nik"', false)
            ->assertSee('name="document_ktp"', false)
            ->assertSee('name="document_certificate"', false);

        $this->get('/therapist/register')->assertNotFound();
    }

    public function test_therapist_registration_creates_pending_profile_and_documents(): void
    {
        Storage::fake('local');

        $response = $this->post('/register', [
            'name' => 'Rina Terapis',
            'email' => 'rina@example.com',
            'phone' => '+628123456789',
            'role' => 'therapist',
            'bio' => 'Terapis berpengalaman dalam pijat tradisional dan terapi relaksasi.',
            'years_of_experience' => 5,
            'nik' => '3201010101010001',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'document_ktp' => UploadedFile::fake()->create('ktp.pdf', 200, 'application/pdf'),
            'document_certificate' => UploadedFile::fake()->create('certificate.jpg', 300, 'image/jpeg'),
        ]);

        $response->assertRedirect(route('therapist.verification-status'));

        $this->assertDatabaseHas('users', [
            'email' => 'rina@example.com',
            'role' => 'therapist',
        ]);

        $profile = TherapistProfile::whereHas('user', fn ($query) => $query->where('email', 'rina@example.com'))->firstOrFail();

        $this->assertSame('3201010101010001', $profile->nik);
        $this->assertSame('Terapis berpengalaman dalam pijat tradisional dan terapi relaksasi.', $profile->bio);
        $this->assertSame(5, $profile->years_of_experience);
        $this->assertNotSame('3201010101010001', DB::table('therapist_profiles')->where('id', $profile->id)->value('nik'));
        $this->assertDatabaseHas('therapist_profiles', [
            'id' => $profile->id,
            'status' => 'pending',
            'bio' => 'Terapis berpengalaman dalam pijat tradisional dan terapi relaksasi.',
            'years_of_experience' => 5,
        ]);

        $this->assertDatabaseCount('therapist_documents', 2);
        foreach ($profile->documents as $document) {
            $storedContents = Storage::disk('local')->get($document->file_path);

            $this->assertSame(hash('sha256', $storedContents), $document->integrity_hash);
        }
    }

    public function test_therapist_registration_requires_valid_documents(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Rina Terapis',
            'email' => 'rina@example.com',
            'phone' => '+628123456789',
            'role' => 'therapist',
            'bio' => 'Terapis berpengalaman dalam pijat tradisional dan terapi relaksasi.',
            'years_of_experience' => 5,
            'nik' => '3201010101010001',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'document_ktp' => UploadedFile::fake()->create('invalid.txt', 10, 'text/plain'),
            'document_certificate' => UploadedFile::fake()->create('certificate.jpg', 300, 'image/jpeg'),
        ]);

        $response->assertSessionHasErrors(['document_ktp']);
        $this->assertDatabaseMissing('users', ['email' => 'rina@example.com']);
    }

    public function test_therapist_registration_requires_profile_and_verification_information(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Rina Terapis',
            'email' => 'rina@example.com',
            'phone' => '+628123456789',
            'role' => 'therapist',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertSessionHasErrors([
            'bio',
            'years_of_experience',
            'nik',
            'document_ktp',
            'document_certificate',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'rina@example.com']);
    }
}
