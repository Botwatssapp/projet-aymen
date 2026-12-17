<?php

declare(strict_types=1);

namespace App\Domains\Payments\Enums;

enum RefundContext: string
{
    case PRE_SHIPMENT_CANCELLATION = 'pre_shipment_cancellation';
    case POST_RETURN_FULL = 'post_return_full';
}