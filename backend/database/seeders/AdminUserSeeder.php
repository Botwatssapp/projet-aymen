<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Auth\Models\Role;
use App\Domains\Users\Models\User;
use App\Domains\Users\Models\UserProfile;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'email' => 'admin@aurous.com',
                'first_name' => 'Admin',
                'last_name' => 'AUROUS',
                'role' => Role::ADMIN,
            ],
            [
                'email' => 'manager@aurous.com',
                'first_name' => 'Gestion',
                'last_name' => 'AUROUS',
                'role' => Role::MANAGER,
            ],
            [
                'email' => 'client@aurous.com',
                'first_name' => 'Client',
                'last_name' => 'Démo',
                'role' => Role::CUSTOMER,
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'first_name' => $account['first_name'],
                    'last_name' => $account['last_name'],
                    'phone' => '+212600000000',
                    'locale' => 'fr',
                    // Mot de passe de démonstration : à changer en production.
                    'password' => 'password',
                    'is_active' => true,
                ],
            );

            $user->forceFill(['email_verified_at' => now()])->save();

            UserProfile::firstOrCreate(['user_id' => $user->getKey()], ['newsletter_opt_in' => true]);

            $user->assignRole($account['role']);
        }
    }
}
