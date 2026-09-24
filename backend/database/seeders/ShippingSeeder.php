<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Shipping\Models\ShippingMethod;
use App\Domains\Shipping\Models\ShippingZone;
use Illuminate\Database\Seeder;

class ShippingSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            [
                'code' => 'MA',
                'name' => 'Maroc',
                'description' => 'Livraison dans tout le Royaume.',
                'country_codes' => ['MA'],
                'position' => 0,
                'methods' => [
                    [
                        'code' => 'pickup-agadir',
                        'name' => 'Retrait en boutique (Agadir)',
                        'description' => 'Retrait gratuit à notre atelier d\'Agadir, du lundi au samedi.',
                        'carrier' => 'AUROUS',
                        'type' => 'pickup',
                        'base_cost' => 0,
                        'min_days' => 1,
                        'max_days' => 2,
                    ],
                    [
                        'code' => 'ma-standard',
                        'name' => 'Livraison standard',
                        'description' => 'Livraison à domicile en 2 à 4 jours ouvrés.',
                        'carrier' => 'Amana',
                        'type' => 'price',
                        'base_cost' => 35.00,
                        'free_above' => 600.00,
                        'min_days' => 2,
                        'max_days' => 4,
                    ],
                    [
                        'code' => 'ma-express',
                        'name' => 'Livraison express 24h',
                        'description' => 'Expédition le jour même pour toute commande avant 14h.',
                        'carrier' => 'CTM Messagerie',
                        'type' => 'flat',
                        'base_cost' => 79.00,
                        'min_days' => 1,
                        'max_days' => 1,
                    ],
                ],
            ],
            [
                'code' => 'EU',
                'name' => 'Union européenne & Suisse',
                'description' => 'France, Belgique, Espagne, Suisse.',
                'country_codes' => ['FR', 'BE', 'ES', 'CH'],
                'position' => 1,
                'methods' => [
                    [
                        'code' => 'eu-standard',
                        'name' => 'Colis international suivi',
                        'description' => 'Livraison en 5 à 8 jours ouvrés, suivi inclus.',
                        'carrier' => 'DHL',
                        'type' => 'weight',
                        'base_cost' => 120.00,
                        'cost_per_kg' => 45.00,
                        'free_above' => 1500.00,
                        'min_days' => 5,
                        'max_days' => 8,
                    ],
                    [
                        'code' => 'eu-express',
                        'name' => 'Express international',
                        'description' => 'Livraison en 2 à 3 jours ouvrés.',
                        'carrier' => 'DHL Express',
                        'type' => 'weight',
                        'base_cost' => 260.00,
                        'cost_per_kg' => 60.00,
                        'min_days' => 2,
                        'max_days' => 3,
                    ],
                ],
            ],
            [
                'code' => 'INTL',
                'name' => 'Reste du monde',
                'description' => 'Amérique du Nord et Golfe.',
                'country_codes' => ['CA', 'US', 'AE'],
                'position' => 2,
                'methods' => [
                    [
                        'code' => 'intl-standard',
                        'name' => 'Colis international',
                        'description' => 'Livraison en 8 à 15 jours ouvrés. Droits de douane à la charge du destinataire.',
                        'carrier' => 'DHL',
                        'type' => 'weight',
                        'base_cost' => 220.00,
                        'cost_per_kg' => 80.00,
                        'min_days' => 8,
                        'max_days' => 15,
                    ],
                ],
            ],
        ];

        foreach ($zones as $zoneData) {
            $methods = $zoneData['methods'];
            unset($zoneData['methods']);

            $zone = ShippingZone::updateOrCreate(['code' => $zoneData['code']], $zoneData + ['is_active' => true]);

            foreach ($methods as $position => $method) {
                ShippingMethod::updateOrCreate(
                    ['shipping_zone_id' => $zone->getKey(), 'code' => $method['code']],
                    $method + ['position' => $position, 'is_active' => true],
                );
            }
        }
    }
}
