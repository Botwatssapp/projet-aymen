<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Enums\OrderStatus;

/**
 * Politique S1 : seule l'annulation libère la réservation non payée.
 * PAYMENT_FAILED conserve le quota commande (pas de release).
 * Post-paiement : pas de release (réservation consommée par commit / out).
 */
class OrderInventoryTransitionPolicy
{
    public function shouldReleaseUncommittedReservation(OrderStatus $from, OrderStatus $target): bool
    {
        if ($target === OrderStatus::PAID) {
            return false;
        }

        if ($target !== OrderStatus::CANCELLED) {
            return false;
        }

        if ($from->isPaid()) {
            return false;
        }

        return true;
    }
}