<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Shipping\Models\Shipment;
use App\Domains\Shipping\Models\ShipmentTracking;
use App\Domains\Users\Models\User;
use Illuminate\Support\Facades\DB;

class AdminOrderShippingService
{
    /**
     * @param  array{carrier?: ?string, tracking_number?: ?string, tracking_url?: ?string, shipment_status?: ?string}  $data
     */
    public function updateShipping(Order $order, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($order, $data, $actor): Shipment {
            $shipment = $order->shipments()->latest('id')->first();

            if ($shipment === null) {
                $shipment = new Shipment(['order_id' => $order->getKey(), 'status' => 'pending']);
            }

            $shipment->fill([
                'carrier' => $data['carrier'] ?? $shipment->carrier,
                'tracking_number' => $data['tracking_number'] ?? $shipment->tracking_number,
                'tracking_url' => $data['tracking_url'] ?? $shipment->tracking_url,
            ]);

            if (! empty($data['shipment_status'])) {
                $shipment->status = (string) $data['shipment_status'];
            }

            if ($shipment->tracking_number && ! $shipment->shipped_at) {
                $shipment->shipped_at = now();
            }

            $shipment->save();

            ShipmentTracking::create([
                'shipment_id' => $shipment->getKey(),
                'status' => $shipment->status,
                'description' => 'Mise à jour expédition back-office.',
                'occurred_at' => now(),
                'raw' => [
                    'actor_id' => $actor->getKey(),
                    'tracking_number' => $shipment->tracking_number,
                ],
            ]);

            return $shipment->fresh();
        });
    }
}