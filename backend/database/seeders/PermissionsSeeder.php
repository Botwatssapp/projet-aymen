<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Auth\Models\Permission;
use App\Domains\Auth\Models\Role;
use Illuminate\Database\Seeder;

class PermissionsSeeder extends Seeder
{
    /**
     * Permissions groupées par domaine fonctionnel.
     *
     * @var array<string, array<string, string>>
     */
    private const PERMISSIONS = [
        'catalog' => [
            'catalog.view' => 'Consulter le catalogue back-office',
            'catalog.manage' => 'Créer et modifier produits, marques et catégories',
            'catalog.publish' => 'Publier ou dépublier un produit',
        ],
        'inventory' => [
            'inventory.view' => 'Consulter les stocks',
            'inventory.manage' => 'Ajuster les stocks et mouvements',
        ],
        'orders' => [
            'orders.view' => 'Consulter toutes les commandes',
            'orders.manage' => 'Modifier le statut des commandes',
            'orders.manage_shipping' => 'Mettre à jour expédition et suivi',
            'orders.refund' => 'Rembourser une commande',
            'orders.returns.manage' => 'Gérer les retours et inspections',
        ],
        'payments' => [
            'payments.view' => 'Consulter les paiements',
            'payments.manage' => 'Gérer les moyens de paiement',
        ],
        'shipping' => [
            'shipping.view' => 'Consulter les expéditions',
            'shipping.manage' => 'Gérer zones, méthodes et expéditions',
        ],
        'reviews' => [
            'reviews.moderate' => 'Modérer les avis clients',
        ],
        'promotions' => [
            'promotions.manage' => 'Gérer coupons et promotions',
        ],
        'cms' => [
            'cms.manage' => 'Gérer articles, pages et menus',
        ],
        'media' => [
            'media.manage' => 'Téléverser et supprimer des médias',
        ],
        'users' => [
            'users.view' => 'Consulter les comptes clients',
            'users.manage' => 'Créer et modifier les comptes',
            'users.assign_roles' => 'Attribuer des rôles',
        ],
        'analytics' => [
            'analytics.view' => 'Consulter les statistiques',
        ],
    ];

    /**
     * Le gestionnaire gère l'opérationnel, pas la configuration sensible.
     *
     * @var list<string>
     */
    private const MANAGER_PERMISSIONS = [
        'catalog.view', 'catalog.manage', 'catalog.publish',
        'inventory.view', 'inventory.manage',
        'orders.view', 'orders.manage', 'orders.manage_shipping', 'orders.returns.manage', 'orders.refund',
        'payments.view',
        'shipping.view', 'shipping.manage',
        'reviews.moderate',
        'promotions.manage',
        'cms.manage',
        'media.manage',
        'users.view',
        'analytics.view',
    ];

    public function run(): void
    {
        $created = [];

        foreach (self::PERMISSIONS as $group => $permissions) {
            foreach ($permissions as $slug => $name) {
                $created[$slug] = Permission::updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'group' => $group],
                );
            }
        }

        $admin = Role::where('slug', Role::ADMIN)->first();
        $manager = Role::where('slug', Role::MANAGER)->first();

        // L'admin reçoit tout ; hasPermission() lui accorde de toute façon l'accès.
        $admin?->permissions()->sync(collect($created)->map->getKey()->values()->all());

        $manager?->permissions()->sync(
            collect($created)
                ->only(self::MANAGER_PERMISSIONS)
                ->map->getKey()
                ->values()
                ->all()
        );
    }
}
