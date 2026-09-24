<?php

declare(strict_types=1);

namespace App\Domains\Shipping\Services;

use App\Domains\Shipping\Models\ShippingMethod;
use App\Domains\Shipping\Models\ShippingZone;
use App\Support\Exceptions\DomainException;
use Illuminate\Support\Collection;

class ShippingService
{
    /**
     * Méthodes disponibles pour un pays donné.
     *
     * @return Collection<int, ShippingMethod>
     */
    public function availableMethods(string $countryCode): Collection
    {
        return ShippingZone::query()
            ->active()
            ->with(['methods' => fn ($q) => $q->active()])
            ->get()
            ->filter(fn (ShippingZone $zone) => $zone->covers($countryCode))
            ->flatMap(fn (ShippingZone $zone) => $zone->methods)
            ->sortBy('position')
            ->values();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function quote(string $countryCode, float $cartTotal, float $weightKg = 0): array
    {
        return $this->availableMethods($countryCode)
            ->map(fn (ShippingMethod $method) => [
                'code' => $method->code,
                'name' => $method->name,
                'carrier' => $method->carrier,
                'description' => $method->description,
                'cost' => $method->costFor($cartTotal, $weightKg),
                'min_days' => $method->min_days,
                'max_days' => $method->max_days,
            ])
            ->all();
    }

    public function resolve(string $methodCode, string $countryCode): ShippingMethod
    {
        $method = $this->availableMethods($countryCode)->firstWhere('code', $methodCode);

        if (! $method instanceof ShippingMethod) {
            throw new DomainException(
                'Ce mode de livraison n\'est pas disponible pour le pays sélectionné.',
                422,
                'SHIPPING_METHOD_UNAVAILABLE',
            );
        }

        return $method;
    }
}
