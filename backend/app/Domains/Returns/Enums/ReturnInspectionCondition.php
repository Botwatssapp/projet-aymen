<?php

declare(strict_types=1);

namespace App\Domains\Returns\Enums;

enum ReturnInspectionCondition: string
{
    case UNOPENED = 'UNOPENED';
    case GOOD = 'GOOD';
    case DAMAGED = 'DAMAGED';
    case USED = 'USED';
    case INCOMPLETE = 'INCOMPLETE';

    public function isRefundEligible(): bool
    {
        return in_array($this, [self::UNOPENED, self::GOOD], true);
    }
}