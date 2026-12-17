<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Users\Models\User;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    public function test_user_can_register_and_receive_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Test',
            'last_name' => 'AUROUS',
            'email' => 'test@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'device_name' => 'phpunit',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'test@example.com')
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Login',
            'last_name' => 'Test',
            'email' => 'login@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'Secret123',
            'device_name' => 'phpunit',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_logout_revokes_bearer_token(): void
    {
        $register = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Out',
            'last_name' => 'User',
            'email' => 'logout@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $token = (string) $register->json('data.token');
        $user = User::query()->where('email', 'logout@example.com')->firstOrFail();

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertSame(0, $user->fresh()->tokens()->count());
        $this->assertNull(PersonalAccessToken::findToken($token));
    }

    public function test_authenticated_user_can_fetch_profile(): void
    {
        $register = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Me',
            'last_name' => 'User',
            'email' => 'me@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $token = $register->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'me@example.com');
    }
}
