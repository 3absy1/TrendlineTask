<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthJwtTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_returns_token_and_user(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated();
        $response->assertJsonStructure([
            'access_token',
            'token_type',
            'expires_in',
            'user' => ['id', 'name', 'email'],
        ]);
        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    }

    public function test_login_success_and_failure(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'secret-pass-99',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'wrong',
        ])->assertUnauthorized();

        $ok = $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'secret-pass-99',
        ]);

        $ok->assertOk();
        $ok->assertJsonPath('user.email', 'login@example.com');
    }

    public function test_profile_and_logout_require_token(): void
    {
        $this->getJson('/api/v1/auth/profile')->assertUnauthorized();

        $user = User::factory()->create();
        $token = auth('api')->login($user);

        $this->withToken($token)
            ->getJson('/api/v1/auth/profile')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();
    }
}
