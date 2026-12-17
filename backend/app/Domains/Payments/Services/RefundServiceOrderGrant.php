<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Orders\Contracts\OrderRefundTransitionGrant;

/** @internal Émis uniquement par RefundService. */
final class RefundServiceOrderGrant implements OrderRefundTransitionGrant
{
}