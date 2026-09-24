<?php

declare(strict_types=1);

namespace App\Domains\Orders\Enums;

enum OrderStatus: string
{
    case PENDING = 'PENDING';
    case PAYMENT_PENDING = 'PAYMENT_PENDING';
    case PAID = 'PAID';
    case PROCESSING = 'PROCESSING';
    case SHIPPED = 'SHIPPED';
    case DELIVERED = 'DELIVERED';
    case CANCELLED = 'CANCELLED';
    case REFUNDED = 'REFUNDED';
    case PAYMENT_FAILED = 'PAYMENT_FAILED';

    /**
     * Transitions autorisées : toute autre transition est refusée par OrderService.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING => [self::PAYMENT_PENDING, self::PAID, self::CANCELLED, self::PAYMENT_FAILED],
            self::PAYMENT_PENDING => [self::PAID, self::PAYMENT_FAILED, self::CANCELLED],
            self::PAYMENT_FAILED => [self::PAYMENT_PENDING, self::CANCELLED],
            self::PAID => [self::PROCESSING, self::CANCELLED, self::REFUNDED],
            self::PROCESSING => [self::SHIPPED, self::CANCELLED, self::REFUNDED],
            self::SHIPPED => [self::DELIVERED, self::REFUNDED],
            self::DELIVERED => [self::REFUNDED],
            self::CANCELLED, self::REFUNDED => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    public function isPaid(): bool
    {
        return in_array($this, [self::PAID, self::PROCESSING, self::SHIPPED, self::DELIVERED], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente',
            self::PAYMENT_PENDING => 'Paiement en attente',
            self::PAID => 'Payée',
            self::PROCESSING => 'En préparation',
            self::SHIPPED => 'Expédiée',
            self::DELIVERED => 'Livrée',
            self::CANCELLED => 'Annulée',
            self::REFUNDED => 'Remboursée',
            self::PAYMENT_FAILED => 'Paiement échoué',
        };
    }
}
