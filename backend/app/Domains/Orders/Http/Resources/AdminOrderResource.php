<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Resources;

use Illuminate\Http\Request;

/**
 * Détail commande back-office : pas de données carte (last4 / brand).
 *
 * @mixin \App\Domains\Orders\Models\Order
 */
class AdminOrderResource extends OrderResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = parent::toArray($request);

        if ($this->relationLoaded('payments')) {
            $data['payments'] = $this->payments->map(fn ($p) => [
                'id' => $p->uuid,
                'gateway' => $p->gateway,
                'status' => $p->status,
                'amount' => (float) $p->amount,
                'currency' => $p->currency,
            ])->all();
        }

        return $data;
    }
}