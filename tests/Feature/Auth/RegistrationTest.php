<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Buat Akun Baru');
        $response->assertSee('Pelanggan');
        $response->assertSee('Mitra Terapis');
    }

    public function test_new_users_can_register_as_customer(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pelanggan Baru',
            'email' => 'pelanggan@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('profile.edit'));

        $this->assertDatabaseHas('users', [
            'name' => 'Pelanggan Baru',
            'email' => 'pelanggan@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'is_active' => true,
        ]);
    }

    public function test_new_users_can_register_as_therapist_and_profile_is_created(): void
    {
        Storage::fake('local');

        $response = $this->post('/register', [
            'name' => 'Calon Terapis',
            'email' => 'terapis@example.com',
            'phone' => '089876543210',
            'role' => 'therapist',
            'bio' => 'Terapis berpengalaman dalam pijat tradisional dan terapi relaksasi.',
            'years_of_experience' => 5,
            'nik' => '3201010101010001',
            'document_ktp' => UploadedFile::fake()->create('ktp.pdf', 200, 'application/pdf'),
            'document_certificate' => UploadedFile::fake()->create('certificate.jpg', 300, 'image/jpeg'),
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('therapist.verification-status'));

        $user = User::where('email', 'terapis@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('therapist', $user->role);

        $this->assertDatabaseHas('therapist_profiles', [
            'user_id' => $user->id,
            'status' => 'pending',
            'bio' => 'Terapis berpengalaman dalam pijat tradisional dan terapi relaksasi.',
            'years_of_experience' => 5,
        ]);
        $this->assertDatabaseCount('therapist_documents', 2);
    }

    public function test_users_cannot_register_with_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'duplikat@example.com',
        ]);

        $response = $this->post('/register', [
            'name' => 'Nama Lain',
            'email' => 'duplikat@example.com',
            'phone' => '08111222333',
            'role' => 'customer',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_users_cannot_register_without_password_confirmation(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '08111222333',
            'role' => 'customer',
            'password' => 'password123',
            'password_confirmation' => 'password-beda',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_users_cannot_register_with_short_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '08111222333',
            'role' => 'customer',
            'password' => '123',
            'password_confirmation' => '123',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_welcome_screen_contains_registration_links(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee(route('register'));
        $response->assertSee(route('register', ['role' => 'therapist']));
        $response->assertSee('Daftar Akun');
    }
}
