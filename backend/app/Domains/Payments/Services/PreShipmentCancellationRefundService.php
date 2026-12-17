<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Enums\RefundChannel;
use App\Domains\Payments\Enums\RefundContext;
use App\Domains\Payments\Models\Refund;
use App\Domains\Users\Models\User;
final class PreShipmentCancellationRefundService
{
    public function __construct(
        private readonly RefundService $refunds,
    ) {}

    /**
     * @param  array<string, mixed>  $manualEvidence
     */
    public function cancelAndRefund(
        Order $order,
        RefundChannel $channel,
        User $staff,
        ?string $idempotencyKey = null,
        ?string $externalReference = null,
        array $manualEvidence = [],
        ?string $reason = null,
    ): Refund {
        return $this->refunds->executeFullRefund(
            $order,
            RefundContext::PRE_SHIPMENT_CANCELLATION,
            $channel,
            $staff,
            $idempotencyKey,
            $externalReference,
            $manualEvidence,
            $reason ?? 'Annulation pré-expédition remboursée.',
            new PreShipmentRefundExecutionGrant(),
        );
    }
}