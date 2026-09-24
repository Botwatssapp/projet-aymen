<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Inventory\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = [
            [
                'code' => 'AGA-01',
                'name' => 'Entrepôt principal — Agadir',
                'line1' => 'Zone industrielle Aït Melloul, Lot 214',
                'city' => 'Agadir',
                'postal_code' => '80000',
                'country_code' => 'MA',
                'contact_phone' => '+212528000000',
                'is_active' => true,
                'is_default' => true,
            ],
            [
                'code' => 'CAS-01',
                'name' => 'Dépôt Casablanca',
                'line1' => 'Rue Ibnou Mounir, Maârif',
                'city' => 'Casablanca',
                'postal_code' => '20330',
                'country_code' => 'MA',
                'is_active' => true,
                'is_default' => false,
            ],
        ];

        foreach ($warehouses as $warehouse) {
            Warehouse::updateOrCreate(['code' => $warehouse['code']], $warehouse);
        }
    }
}
