<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Auth\Models\Role;
use Illuminate\Database\Seeder;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'slug' => Role::ADMIN,
                'name' => 'Administrateur',
                'description' => 'Accès complet au back-office et à la configuration.',
                'level' => 100,
            ],
            [
                'slug' => Role::MANAGER,
                'name' => 'Gestionnaire',
                'description' => 'Gestion du catalogue, des commandes et du contenu.',
                'level' => 50,
            ],
            [
                'slug' => Role::CUSTOMER,
                'name' => 'Client',
                'description' => 'Compte client de la boutique.',
                'level' => 10,
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
