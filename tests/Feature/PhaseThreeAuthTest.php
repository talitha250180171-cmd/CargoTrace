<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseThreeAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(UserRole $role): User
    {
        return User::create([
            'name' => 'CargoTrace Test User',
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('TestPassword123!'),
            'role' => $role,
        ]);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = $this->makeUser(UserRole::CUSTOMER);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'TestPassword123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $user = $this->makeUser(UserRole::CUSTOMER);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'WrongPassword123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_public_registration_always_creates_customer(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Attempted Admin',
            'email' => 'attempted-admin@example.test',
            'password' => 'TestPassword123!',
            'password_confirmation' => 'TestPassword123!',
            'device_name' => 'Web Browser',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'attempted-admin@example.test')->firstOrFail();

        $this->assertSame(UserRole::CUSTOMER, $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_non_admin_is_forbidden_from_admin_users_page(): void
    {
        $customer = $this->makeUser(UserRole::CUSTOMER);

        $response = $this->actingAs($customer)->get(route('admin.users.index'));

        $response->assertForbidden();
    }
}
