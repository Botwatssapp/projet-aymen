<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Users\Models\User;
use App\Support\Exceptions\DomainException;
use Illuminate\Support\Str;

class OrderAddressResolver
{
    /**
     * @return array<string, string|null>
     */
    public function snapshotForUser(User $user, string $addressUuid, bool $allowBilling = false): array
    {
        if (! Str::isUuid($addressUuid)) {
            throw new DomainException('Adresse de livraison invalide.', 422, 'ADDRESS_INVALID');
        }

        $query = $user->addresses()->where('uuid', $addressUuid);

        if ($allowBilling) {
            $query->billing();
        } else {
            $query->shipping();
        }

        $address = $query->first();

        if ($address === null) {
            throw new DomainException('Adresse introuvable.', 404, 'ADDRESS_NOT_FOUND');
        }

        return $address->toSnapshot();
    }
}