<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * PBI 33-B — pengujian middleware RBAC `role:*`.
 */
class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('role:admin')->get('/_rbac/admin', fn () => 'admin-ok');
        Route::middleware('role:customer')->get('/_rbac/customer', fn () => 'customer-ok');
        Route::middleware('role:admin,therapist')->get('/_rbac/staff', fn () => 'staff-ok');
        Route::middleware('role')->get('/_rbac/no-role', fn () => 'never');
    }

    private function user(string $role, bool $active = true): User
    {
        return User::create([
            'name' => 'Pengguna '.$role,
            'email' => $role.'-'.uniqid().'@example.test',
            'role' => $role,
            'password' => 'password123',
            'is_active' => $active,
        ]);
    }

    public function test_guest_is_rejected(): void
    {
        $response = $this->get('/_rbac/admin');

        if (Route::has('login')) {
            $response->assertRedirect(route('login'));
        } else {
            $response->assertUnauthorized();
        }
    }

    public function test_user_with_matching_role_is_allowed(): void
    {
        $this->actingAs($this->user('admin'))->get('/_rbac/admin')->assertOk()->assertSee('admin-ok');
        $this->actingAs($this->user('customer'))->get('/_rbac/customer')->assertOk()->assertSee('customer-ok');
    }

    public function test_user_with_other_role_is_forbidden(): void
    {
        $this->actingAs($this->user('customer'))->get('/_rbac/admin')->assertForbidden();
        $this->actingAs($this->user('therapist'))->get('/_rbac/customer')->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/_rbac/customer')->assertForbidden();
    }

    public function test_multiple_roles_can_be_listed(): void
    {
        $this->actingAs($this->user('admin'))->get('/_rbac/staff')->assertOk();
        $this->actingAs($this->user('therapist'))->get('/_rbac/staff')->assertOk();
        $this->actingAs($this->user('customer'))->get('/_rbac/staff')->assertForbidden();
    }

    public function test_inactive_account_is_forbidden_even_with_correct_role(): void
    {
        $this->actingAs($this->user('admin', active: false))->get('/_rbac/admin')->assertForbidden();
    }

    public function test_middleware_without_roles_denies_everyone(): void
    {
        $this->actingAs($this->user('admin'))->get('/_rbac/no-role')->assertForbidden();
    }
}
