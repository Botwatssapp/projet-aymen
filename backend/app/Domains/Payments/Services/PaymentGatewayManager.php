<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Payments\Contracts\PaymentGatewayInterface;
use App\Domains\Payments\Gateways\CMIGateway;
use App\Domains\Payments\Gateways\PayPalGateway;
use App\Domains\Payments\Gateways\StripeGateway;
use App\Support\Exceptions\DomainException;

class PaymentGatewayManager
{
    /**
     * @var array<string, class-string<PaymentGatewayInterface>>
     */
    private const GATEWAYS = [
        'stripe' => StripeGateway::class,
        'paypal' => PayPalGateway::class,
        'cmi' => CMIGateway::class,
    ];

    /** @var array<string, PaymentGatewayInterface> */
    private array $resolved = [];

    public function gateway(string $name): PaymentGatewayInterface
    {
        $name = strtolower($name);

        if (! isset(self::GATEWAYS[$name])) {
            throw new DomainException("Passerelle de paiement « {$name} » inconnue.", 422, 'UNKNOWN_GATEWAY');
        }

        return $this->resolved[$name] ??= app(self::GATEWAYS[$name]);
    }

    /**
     * @return list<string>
     */
    public function available(): array
    {
        return array_values(array_filter(
            array_keys(self::GATEWAYS),
            fn (string $name): bool => $this->gateway($name)->isConfigured(),
        ));
    }
}
