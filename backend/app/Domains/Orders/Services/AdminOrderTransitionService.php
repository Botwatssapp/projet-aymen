<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Users\Models\User;
use App\Support\Exceptions\DomainException;

/**
 * Transitions back-office : cycle existant, sans forcer paiement / remboursement.
 */
class AdminOrderTransitionService
{
    /** Interdits au back-office (passerelles dédiées). */
    private const BLOCKED_TARGETS = [
        OrderStatus::PAID,
        OrderStatus::REFUNDED,
    ];

    public function __construct(
        private readonly OrderService $orders,
    ) {}

    /**
     * @return list<OrderStatus>
     */
    public function allowedTargets(Order $order): array
    {
        return array_values(array_filter(
            $order->status->allowedTransitions(),
            fn (OrderStatus $target) => ! in_array($target, self::BLOCKED_TARGETS, true),
        ));
    }

    /**
     * @return list<string>
     */
    public function allowedTargetValues(Order $order): array
    {
        return array_map(fn (OrderStatus $s) => $s->value, $this->allowedTargets($order));
    }

    public function transition(Order $order, OrderStatus $target, ?string $comment, User $actor): Order
    {
        $allowed = $this->allowedTargets($order);

        if (! in_array($target, $allowed, true)) {
            throw new DomainException(
                sprintf(
                    'Le statut « %s » n’est pas autorisé depuis « %s » pour le back-office.',
                    $target->value,
                    $order->status->value,
                ),
                422,
                'INVALID_STATUS_TRANSITION',
            );
        }

        return $this->orders->transitionTo(
            $order,
            $target,
            $comment ?? 'Mise à jour via back-office.',
            $actor,
        );
    }
}