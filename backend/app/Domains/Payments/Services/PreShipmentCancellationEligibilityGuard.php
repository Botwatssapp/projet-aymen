<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Support\Exceptions\DomainException;

/**
 * Garde unique déc. 33 — pré-expédition payée, non expédiée (spec §8, plan Phase 1).
 */
final class PreShipmentCancellationEligibilityGuard
{
    /**
     * @var list<OrderStatus>
     */
    public const ALLOWED_STATUSES = [
        OrderStatus::PAID,
        OrderStatus::PROCESSING,
    ];

    public function assertEligible(Order $order): void
    {
        if ($order->shipped_at !== null) {
            throw new DomainException(
                'Commande déjà expédiée : utiliser le flux retour.',
                422,
                'ORDER_ALREADY_SHIPPED',
            );
        }

        if (in_array($order->status, [OrderStatus::SHIPPED, OrderStatus::DELIVERED], true)) {
            throw new DomainException(
                'Annulation pré-expédition impossible : commande déjà expédiée ou livrée.',
                422,
                'PRE_SHIPMENT_CANCELLATION_NOT_ALLOWED',
            );
        }

        if (! in_array($order->status, self::ALLOWED_STATUSES, true)) {
            throw new DomainException(
                'Annulation pré-expédition impossible depuis ce statut.',
                422,
                'PRE_SHIPMENT_CANCELLATION_NOT_ALLOWED',
            );
        }
    }
}