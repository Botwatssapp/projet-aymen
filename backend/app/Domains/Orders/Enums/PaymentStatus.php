<?php

declare(strict_types=1);

namespace App\Domains\Orders\Enums;

enum PaymentStatus: string
{
    case UNPAID = 'unpaid';
    case PENDING = 'pending';
    case PAID = 'paid';
    case FAILED = 'failed';
    case REFUNDED = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::UNPAID => 'Non payée',
            self::PENDING => 'Paiement en cours',
            self::PAID => 'Payée',
            self::FAILED => 'Paiement échoué',
            self::REFUNDED => 'Remboursée',
        };
    }

    /**
     * Dérivé du cycle de commande (pas de passerelle en Phase 3.1).
     */
    public static function fromOrderStatus(OrderStatus $status): self
    {
        return match ($status) {
            OrderStatus::PENDING => self::UNPAID,
            OrderStatus::PAYMENT_PENDING => self::PENDING,
            OrderStatus::PAID, OrderStatus::PROCESSING, OrderStatus::SHIPPED, OrderStatus::DELIVERED => self::PAID,
            OrderStatus::PAYMENT_FAILED => self::FAILED,
            OrderStatus::REFUNDED => self::REFUNDED,
            OrderStatus::CANCELLED => self::UNPAID,
        };
    }
}