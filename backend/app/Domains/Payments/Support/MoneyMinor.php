<?php

declare(strict_types=1);

namespace App\Domains\Payments\Support;

/**
 * Montants MAD en centimes (2 décimales schema) — égalité stricte spec §7.1.
 */
final class MoneyMinor
{
    public static function fromDecimal(string|float|int $amount): int
    {
        return (int) round((string) $amount * 100, 0, PHP_ROUND_HALF_UP);
    }

    public static function toDecimal(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }
}