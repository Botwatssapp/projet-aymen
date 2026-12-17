<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Auth\Models\Role;
use App\Domains\Users\Models\User;
use Tests\TestCase;

class ProvisionAdminCommandTest extends TestCase
{
    public function test_provisions_new_administrator_account(): void
    {
        $email = 'provision-new@aurous.test';
        $password = 'SecureAdmin123!';

        $this->artisan('aurous:provision-admin', [
            '--email' => $email,
            '--password' => $password,
        ])->assertSuccessful();

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->isAdmin());
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(1, $user->roles()->count());
        $this->assertTrue($user->hasRole(Role::ADMIN));
    }

    public function test_updates_existing_administrator_password_and_role(): void
    {
        $adminRole = Role::where('slug', Role::ADMIN)->firstOrFail();
        $email = 'provision-update@aurous.test';

        $user = User::factory()->create(['email' => $email]);
        $user->roles()->sync([$adminRole->getKey()]);

        $this->artisan('aurous:provision-admin', [
            '--email' => $email,
            '--password' => 'AnotherSecure9!',
        ])->assertSuccessful();

        $user->refresh();
        $this->assertTrue($user->isAdmin());
        $this->assertSame(1, $user->roles()->count());
    }

    public function test_rejects_weak_password(): void
    {
        $this->artisan('aurous:provision-admin', [
            '--email' => 'weak@aurous.test',
            '--password' => 'short',
        ])->assertFailed();

        $this->assertNull(User::where('email', 'weak@aurous.test')->first());
    }

    public function test_rejects_promoting_existing_customer_email(): void
    {
        $this->artisan('aurous:provision-admin', [
            '--email' => 'client@aurous.test',
            '--password' => 'SecureAdmin123!',
        ])->assertFailed();

        $client = User::where('email', 'client@aurous.test')->firstOrFail();
        $this->assertFalse($client->isAdmin());
    }

    public function test_login_works_after_provisioning(): void
    {
        $email = 'provision-login@aurous.test';
        $password = 'LoginCheck123!';

        $this->artisan('aurous:provision-admin', [
            '--email' => $email,
            '--password' => $password,
        ])->assertSuccessful();

        $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => $password,
            'device_name' => 'phpunit',
        ])->assertOk()
            ->assertJsonPath('data.user.email', $email);
    }
}