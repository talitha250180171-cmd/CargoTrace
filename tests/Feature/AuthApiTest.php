<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    public function test_api_login_with_valid_credentials_succeeds(): void
    {
        $user = $this->makeUser(UserRole::OPERATOR, 'operator@test.test');

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertOk();
    }

    public function test_api_login_with_wrong_password_is_rejected(): void
    {
        $user = $this->makeUser(UserRole::OPERATOR, 'operator@test.test');

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertContains($response->status(), [401, 422]);
    }

    public function test_api_register_always_creates_a_customer(): void
    {
        $this->postJson('/api/register', [
            'name' => 'New User',
            'email' => 'new@test.test',
            'password' => 'Str0ngPass!234',
            'password_confirmation' => 'Str0ngPass!234',
            'role' => 'admin',
        ])->assertSuccessful();

        $user = User::where('email', 'new@test.test')->firstOrFail();

        $this->assertTrue($user->isCustomer());
        $this->assertFalse($user->isAdmin());
    }

    public function test_api_user_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }
}
