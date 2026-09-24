<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Payments\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            [
                'code' => 'cmi',
                'name' => 'Carte bancaire marocaine (CMI)',
                'gateway' => 'cmi',
                'description' => 'Paiement sécurisé 3D Secure sur la page hébergée par le CMI.',
                'logo_path' => 'payments/cmi.svg',
                'is_active' => true,
                'is_default' => true,
                'requires_redirect' => true,
                'position' => 0,
                'config' => ['supported_cards' => ['visa', 'mastercard', 'cmi']],
            ],
            [
                'code' => 'stripe-card',
                'name' => 'Carte bancaire internationale',
                'gateway' => 'stripe',
                'description' => 'Visa, Mastercard et American Express via Stripe.',
                'logo_path' => 'payments/stripe.svg',
                'is_active' => true,
                'requires_redirect' => false,
                'fee_percent' => 1.40,
                'fee_fixed' => 2.50,
                'position' => 1,
                'config' => ['supported_cards' => ['visa', 'mastercard', 'amex']],
            ],
            [
                'code' => 'paypal',
                'name' => 'PayPal',
                'gateway' => 'paypal',
                'description' => 'Paiement via votre compte PayPal.',
                'logo_path' => 'payments/paypal.svg',
                'is_active' => true,
                'requires_redirect' => true,
                'fee_percent' => 3.40,
                'position' => 2,
            ],
        ];

        foreach ($methods as $method) {
            PaymentMethod::updateOrCreate(['code' => $method['code']], $method);
        }
    }
}
