<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Users\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

/**
 * Résolution d'une commande pour le client authentifié (UUID ou numéro de commande).
 */
final class OrderCustomerAccessService
{
    public function forCustomer(User $user, string $identifier): Order
    {
        $identifier = trim($identifier);

        if ($identifier === '') {
            throw (new ModelNotFoundException())->setModel(Order::class);
        }

        $order = Order::query()
            ->when(
                Str::isUuid($identifier),
                fn ($query) => $query->where('uuid', $identifier),
                fn ($query) => $query->where('order_number', strtoupper($identifier)),
            )
            ->firstOrFail();

        if ((int) $order->user_id !== (int) $user->getKey()) {
            throw (new ModelNotFoundException())->setModel(Order::class);
        }

        return $order;
    }
}