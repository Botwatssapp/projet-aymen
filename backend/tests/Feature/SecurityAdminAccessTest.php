<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SecurityAdminAccessTest extends TestCase
{
    public function test_guest_cannot_access_admin_ping(): void
    {
        $this->getJson('/api/v1/admin/ping')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_customer_cannot_access_admin_ping(): void
    {
        $token = $this->customerToken();

        $this->withToken($token)
            ->getJson('/api/v1/admin/ping')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_admin_can_access_admin_ping(): void
    {
        $token = $this->adminToken();

        $this->withToken($token)
            ->getJson('/api/v1/admin/ping')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.backoffice', true)
            ->assertJsonPath('data.admin', true);
    }

    public function test_customer_cannot_upload_media(): void
    {
        $token = $this->customerToken();

        $response = $this->withToken($token)->post('/api/v1/media', [
            'file' => UploadedFile::fake()->create('product.pdf', 120, 'application/pdf'),
        ]);

        $response->assertForbidden();
    }

    public function test_customer_cannot_access_admin_me(): void
    {
        $token = $this->customerToken();

        $this->withToken($token)
            ->getJson('/api/v1/admin/me')
            ->assertForbidden();
    }

    public function test_register_cannot_escalate_role(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Evil',
            'last_name' => 'Admin',
            'email' => 'evil@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'role' => 'admin',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);
    }

    public function test_seeded_admin_credentials_are_configurable(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@aurous.test',
            'password' => 'SecretAdmin123!',
            'device_name' => 'phpunit',
        ]);

        $login->assertOk()->assertJsonPath('data.user.email', 'admin@aurous.test');
    }

    private function adminToken(): string
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@aurous.test',
            'password' => 'SecretAdmin123!',
            'device_name' => 'phpunit',
        ]);

        return (string) $response->json('data.token');
    }

    private function customerToken(): string
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'client@aurous.test',
            'password' => 'SecretClient123!',
            'device_name' => 'phpunit',
        ]);

        return (string) $response->json('data.token');
    }
}