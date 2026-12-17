<?php

declare(strict_types=1);

namespace App\Domains\Orders\Contracts;

/**
 * Jeton interne — seul le domaine Payments peut émettre via RefundService.
 */
interface OrderRefundTransitionGrant
{
}