<?php

declare(strict_types=1);

namespace App\Domains\Returns\Services;

use App\Domains\Orders\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Fenêtre retour V1 : 7 jours calendaires à partir de la livraison enregistrée (spec §5.7).
 * L'appel d'appel ne prolonge pas ce délai (spec returns / appels).
 */
final class ReturnDeliveryWindowEligibility
{
    public function windowDays(): int
    {
        return max(1, (int) config('returns.window_days', 7));
    }

    public function deadlineAt(Order $order): ?CarbonInterface
    {
        $deliveredAt = $order->delivered_at;

        if ($deliveredAt === null) {
            return null;
        }

        $tz = config('app.timezone', 'UTC');

        return $deliveredAt
            ->copy()
            ->timezone($tz)
            ->startOfDay()
            ->addDays($this->windowDays())
            ->endOfDay();
    }

    public function isWithinWindow(Order $order, ?CarbonInterface $now = null): bool
    {
        $deadline = $this->deadlineAt($order);
        if ($deadline === null) {
            return false;
        }

        $now = $now ?? Carbon::now($deadline->getTimezone());

        return $now->lte($deadline);
    }

    /**
     * Code bloquant machine spec §5.6, ou null si la fenêtre est encore ouverte.
     */
    public function blockingReason(Order $order, ?CarbonInterface $now = null): ?string
    {
        if ($order->delivered_at === null) {
            return 'RETURN_WINDOW_EXPIRED';
        }

        if (! $this->isWithinWindow($order, $now)) {
            return 'RETURN_WINDOW_EXPIRED';
        }

        return null;
    }
}