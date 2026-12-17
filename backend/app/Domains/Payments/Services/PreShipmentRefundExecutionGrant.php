<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

/**
 * Jeton interne : seul {@see PreShipmentCancellationRefundService} peut déclencher
 * {@see RefundContext::PRE_SHIPMENT_CANCELLATION} via {@see RefundService}.
 */
final class PreShipmentRefundExecutionGrant
{
}