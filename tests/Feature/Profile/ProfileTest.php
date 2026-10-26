<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed_for_authenticated_users(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
        ]);

        $response = $this->actingAs($user)->get('/profile');

        $response->assertStatus(200);
        $response->assertSee('Budi Santoso');
        $response->assertSee('budi@example.com');
        $response->assertSee('Manajemen Profil Pengguna');
    }

    public function test_guest_cannot_view_profile_page(): void
    {
        $response = $this->get('/profile');

        $response->assertRedirect('/login');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@example.com',
            'phone' => '08123456789',
        ]);

        $response = $this->actingAs($user)->put('/profile', [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'phone' => '08999999999',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals('Nama Baru', $user->fresh()->name);
        $this->assertEquals('baru@example.com', $user->fresh()->email);
        $this->assertEquals('08999999999', $user->fresh()->phone);
    }

    public function test_email_must_be_unique_when_updating_profile(): void
    {
        User::factory()->create([
            'email' => 'terdaftar@example.com',
        ]);

        $user = User::factory()->create([
            'email' => 'saya@example.com',
        ]);

        $response = $this->actingAs($user)->put('/profile', [
            'name' => 'Saya Baru',
            'email' => 'terdaftar@example.com',
            'phone' => '08123456789',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertEquals('saya@example.com', $user->fresh()->email);
    }

    public function test_avatar_can_be_uploaded(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $file = UploadedFile::fake()->create('avatar.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($user)->put('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? '08123456789',
            'avatar' => $file,
        ]);

        $response->assertSessionHas('success');
        $user->refresh();

        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
    }

    public function test_user_can_update_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password-lama123'),
        ]);

        $response = $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password-lama123',
            'password' => 'password-baru123',
            'password_confirmation' => 'password-baru123',
        ]);

        $response->assertSessionHas('success');
        $this->assertTrue(Hash::check('password-baru123', $user->fresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password-lama123'),
        ]);

        $response = $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'salah-password',
            'password' => 'password-baru123',
            'password_confirmation' => 'password-baru123',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertFalse(Hash::check('password-baru123', $user->fresh()->password));
    }
}
