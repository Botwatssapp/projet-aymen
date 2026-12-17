<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Contracts\OrderRefundTransitionGrant;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Users\Models\User;
use App\Support\Exceptions\DomainException;

final class OrderRefundStateApplier
{
    public function __construct(
        private readonly OrderService $orders,
    ) {}

    public function applyPostReturnRefunded(
        Order $order,
        OrderRefundTransitionGrant $grant,
        ?User $actor = null,
    ): Order {
        $this->assertGrant($grant);

        return $this->orders->transitionToWithRefundGrant(
            $order,
            OrderStatus::REFUNDED,
            'Remboursement intégral confirmé (post-retour).',
            $actor,
            $grant,
        );
    }

    public function applyPreShipmentCancelled(
        Order $order,
        OrderRefundTransitionGrant $grant,
        ?User $actor = null,
    ): Order {
        $this->assertGrant($grant);

        return $this->orders->transitionToWithRefundGrant(
            $order,
            OrderStatus::CANCELLED,
            'Annulation pré-expédition avec remboursement confirmé.',
            $actor,
            $grant,
        );
    }

    private function assertGrant(OrderRefundTransitionGrant $grant): void
    {
        if (! $grant instanceof \App\Domains\Payments\Services\RefundServiceOrderGrant) {
            throw new DomainException('Transition remboursement non autorisée.', 403, 'REFUND_TRANSITION_FORBIDDEN');
        }
    }
}