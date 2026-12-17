<?php

declare(strict_types=1);

namespace App\Domains\Returns\Enums;

enum ReturnRequestStatus: string
{
    case PENDING = 'PENDING';
    case CANCELLED = 'CANCELLED';
    case ACCEPTED = 'ACCEPTED';
    case REJECTED = 'REJECTED';
    case IN_TRANSIT = 'IN_TRANSIT';
    case RECEIVED = 'RECEIVED';
    case CLOSED_ELIGIBLE = 'CLOSED_ELIGIBLE';
    case RESTOCKED = 'RESTOCKED';

    /**
     * Statuts qui comptent dans allocated_qty (spec §5.1).
     *
     * @return list<self>
     */
    public static function allocatedStatuses(): array
    {
        return [
            self::PENDING,
            self::ACCEPTED,
            self::IN_TRANSIT,
            self::RECEIVED,
        ];
    }
}