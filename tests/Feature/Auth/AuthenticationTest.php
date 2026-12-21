<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Selamat Datang Kembali');
        $response->assertSee('Alamat Email');
        $response->assertSee('Kata Sandi');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'email' => 'pengguna@example.com',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'pengguna@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('therapists.availability'));
    }

    public function test_admin_is_redirected_to_admin_dashboard_after_login(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_therapist_is_redirected_to_schedule_portal_after_login(): void
    {
        User::factory()->therapist()->create([
            'email' => 'terapis@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'email' => 'terapis@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('terapis.jadwal.index'));
    }

    public function test_login_redirects_to_intended_url_when_present(): void
    {
        User::factory()->create([
            'email' => 'pengguna@example.com',
            'password' => 'password123',
        ]);

        $response = $this->withSession(['url.intended' => route('profile.edit')])->post('/login', [
            'email' => 'pengguna@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('profile.edit'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'pengguna@example.com',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'pengguna@example.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_inactive_users_cannot_authenticate(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'nonaktif@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'email' => 'nonaktif@example.com',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_inactive_account_with_wrong_password_gets_generic_message(): void
    {
        User::factory()->inactive()->create([
            'email' => 'nonaktif@example.com',
            'password' => 'password123',
        ]);

        $this->post('/login', [
            'email' => 'nonaktif@example.com',
            'password' => 'salah-sandi',
        ])->assertSessionHasErrors([
            'email' => 'Kombinasi email dan kata sandi yang Anda masukkan tidak sesuai.',
        ]);

        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->actingAs($user);

        $user->update(['is_active' => false]);

        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_users_are_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'spam@example.com',
            'password' => 'correct-pass',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/login', [
                'email' => 'spam@example.com',
                'password' => 'wrong-pass',
            ]);
            $response->assertSessionHasErrors('email');
        }

        // 6th attempt should hit rate limiter
        $sixthResponse = $this->post('/login', [
            'email' => 'spam@example.com',
            'password' => 'wrong-pass',
        ]);

        $sixthResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_login_dengan_ingat_saya_memasang_cookie_dan_token(): void
    {
        $user = User::factory()->create([
            'email' => 'pengguna@example.com',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'pengguna@example.com',
            'password' => 'password123',
            'remember' => 'on',
        ]);

        $this->assertAuthenticated();
        $response->assertCookie(Auth::guard('web')->getRecallerName());
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_login_tanpa_ingat_saya_tidak_memasang_cookie_remember(): void
    {
        User::factory()->create([
            'email' => 'pengguna@example.com',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'pengguna@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
    }
}
