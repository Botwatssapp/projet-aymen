<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // L'ordre compte : rôles et référentiels avant le catalogue.
        $this->call([
            RolesSeeder::class,
            PermissionsSeeder::class,
            AdminUserSeeder::class,
            CountrySeeder::class,
            WarehouseSeeder::class,
            CategorySeeder::class,
            CatalogSeeder::class,
            ShippingSeeder::class,
            PaymentMethodSeeder::class,
            PromotionSeeder::class,
            CmsSeeder::class,
        ]);
    }
}
