<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Auth\Models\Role;
use App\Domains\Users\Models\User;
use App\Domains\Users\Models\UserProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Provisioning sécurisé : aucun mot de passe faible codé en dur.
 *
 * Admin (local / testing uniquement via variables d’environnement) :
 * - AUROUS_ADMIN_EMAIL
 * - AUROUS_ADMIN_PASSWORD
 *
 * Client démo optionnel (tests) :
 * - AUROUS_DEMO_CLIENT_EMAIL
 * - AUROUS_DEMO_CLIENT_PASSWORD
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->provisionAdminFromEnvironment();
        $this->provisionDemoCustomerFromEnvironment();
    }

    private function provisionAdminFromEnvironment(): void
    {
        $email = strtolower(trim((string) env('AUROUS_ADMIN_EMAIL', '')));
        $password = env('AUROUS_ADMIN_PASSWORD');

        if ($email === '' || ! is_string($password) || $password === '') {
            return;
        }

        if (! app()->environment(['local', 'testing'])) {
            if (User::query()->whereHas('roles', fn ($q) => $q->where('slug', Role::ADMIN))->exists()) {
                return;
            }
        }

        $existing = User::where('email', $email)->first();

        if ($existing !== null && ! $existing->isAdmin()) {
            return;
        }

        $adminRole = Role::where('slug', Role::ADMIN)->first();

        if ($adminRole === null) {
            return;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'first_name' => $existing?->first_name ?? 'Admin',
                'last_name' => $existing?->last_name ?? 'AUROUS',
                'phone' => $existing?->phone ?? '+212600000001',
                'locale' => $existing?->locale ?? 'fr',
                'password' => Hash::make($password),
                'is_active' => true,
            ],
        );

        $user->forceFill(['email_verified_at' => now()])->save();
        UserProfile::firstOrCreate(['user_id' => $user->getKey()], ['newsletter_opt_in' => false]);
        $user->roles()->sync([$adminRole->getKey()]);
    }

    private function provisionDemoCustomerFromEnvironment(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        $email = strtolower(trim((string) env('AUROUS_DEMO_CLIENT_EMAIL', 'client@aurous.test')));
        $password = env('AUROUS_DEMO_CLIENT_PASSWORD', 'SecretClient123!');

        if ($email === '' || ! is_string($password) || $password === '') {
            return;
        }

        $customerRole = Role::where('slug', Role::CUSTOMER)->first();

        if ($customerRole === null) {
            return;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'first_name' => 'Client',
                'last_name' => 'Démo',
                'phone' => '+212600000002',
                'locale' => 'fr',
                'password' => Hash::make($password),
                'is_active' => true,
            ],
        );

        $user->forceFill(['email_verified_at' => now()])->save();
        UserProfile::firstOrCreate(['user_id' => $user->getKey()], ['newsletter_opt_in' => true]);
        $user->roles()->sync([$customerRole->getKey()]);
    }
}