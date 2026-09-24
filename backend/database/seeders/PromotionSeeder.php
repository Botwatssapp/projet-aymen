<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Catalog\Models\Category;
use App\Domains\Catalog\Models\Product;
use App\Domains\Promotions\Models\Coupon;
use App\Domains\Promotions\Models\Promotion;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            [
                'code' => 'BIENVENUE10',
                'description' => '10 % de remise sur votre première commande.',
                'type' => Coupon::TYPE_PERCENT,
                'value' => 10,
                'min_cart_total' => 200,
                'max_discount' => 150,
                'usage_limit_per_user' => 1,
                'first_order_only' => true,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addYear(),
            ],
            [
                'code' => 'ARGAN50',
                'description' => '50 MAD de remise dès 500 MAD d\'achat.',
                'type' => Coupon::TYPE_FIXED,
                'value' => 50,
                'min_cart_total' => 500,
                'usage_limit' => 500,
                'usage_limit_per_user' => 2,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(3),
            ],
            [
                'code' => 'LIVRAISONOFFERTE',
                'description' => 'Frais de livraison offerts sans minimum.',
                'type' => Coupon::TYPE_FREE_SHIPPING,
                'value' => 0,
                'usage_limit' => 1000,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonth(),
            ],
        ];

        foreach ($coupons as $coupon) {
            Coupon::updateOrCreate(['code' => $coupon['code']], $coupon + ['is_active' => true, 'currency' => 'MAD']);
        }

        $promotion = Promotion::updateOrCreate(
            ['slug' => 'rituel-hammam-printemps'],
            [
                'name' => 'Rituel hammam — offre de printemps',
                'description' => '15 % sur la sélection Savons & Hammam.',
                'type' => 'percent',
                'value' => 15,
                'priority' => 10,
                'starts_at' => now()->subDays(3),
                'ends_at' => now()->addWeeks(6),
                'is_active' => true,
            ],
        );

        $category = Category::where('slug', 'savons-hammam')->first();

        if ($category !== null) {
            $promotion->categories()->sync([$category->getKey()]);
        }

        $promotion->products()->sync(
            Product::whereIn('slug', ['savon-noir-beldi-eucalyptus', 'ghassoul-rhassoul-argile'])
                ->pluck('id')
                ->all()
        );
    }
}
