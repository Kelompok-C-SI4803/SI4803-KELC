<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TherapistRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_includes_accessible_live_validation(): void
    {
        $response = $this->get('/therapist/register');

        $response->assertOk()
            ->assertSee('id="therapist-registration-form"', false)
            ->assertSee('id="email-error"', false)
            ->assertSee('function validateField(field)', false)
            ->assertSee('Konfirmasi password harus sama dengan password.', false);
    }

    public function test_therapist_registration_creates_pending_profile_and_documents(): void
    {
        Storage::fake('local');

        $response = $this->post('/therapist/register', [
            'name' => 'Rina Terapis',
            'email' => 'rina@example.com',
            'phone' => '+628123456789',
            'nik' => '3201010101010001',
            'years_of_experience' => 5,
            'bio' => 'Saya adalah terapis dengan pengalaman 5 tahun dalam terapi manual dan relaksasi.',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'document_ktp' => UploadedFile::fake()->create('ktp.pdf', 200, 'application/pdf'),
            'document_certificate' => UploadedFile::fake()->create('certificate.jpg', 300, 'image/jpeg'),
        ]);

        $response->assertRedirect(route('therapist.register'));

        $this->assertDatabaseHas('users', [
            'email' => 'rina@example.com',
            'role' => 'therapist',
        ]);

        $this->assertDatabaseHas('therapist_profiles', [
            'nik' => '3201010101010001',
            'status' => 'pending',
        ]);

        $this->assertDatabaseCount('therapist_documents', 2);
        $this->assertDatabaseHas('therapist_documents', [
            'document_type' => 'ktp',
        ]);
        $this->assertDatabaseHas('therapist_documents', [
            'document_type' => 'certificate',
        ]);
    }

    public function test_therapist_registration_requires_valid_documents(): void
    {
        $response = $this->from('/therapist/register')->post('/therapist/register', [
            'name' => 'Rina Terapis',
            'email' => 'rina@example.com',
            'phone' => '+628123456789',
            'nik' => '3201010101010001',
            'years_of_experience' => 5,
            'bio' => 'Saya adalah terapis dengan pengalaman 5 tahun.',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'document_ktp' => UploadedFile::fake()->create('invalid.txt', 10, 'text/plain'),
            'document_certificate' => UploadedFile::fake()->create('certificate.jpg', 300, 'image/jpeg'),
        ]);

        $response->assertSessionHasErrors(['document_ktp']);
        $this->assertDatabaseMissing('users', ['email' => 'rina@example.com']);
    }
}
