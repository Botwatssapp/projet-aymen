<?php

declare(strict_types=1);

namespace App\Domains\Payments\Enums;

enum RefundChannel: string
{
    case PSP = 'psp';
    case MANUAL = 'manual';
}