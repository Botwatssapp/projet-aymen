<?php

declare(strict_types=1);

namespace App\Domains\Shipping\Models;

use App\Domains\Inventory\Models\Warehouse;
use App\Domains\Orders\Models\Order;
use App\Support\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    use HasUuid;

    protected $fillable = [
        'order_id',
        'shipping_method_id',
        'warehouse_id',
        'carrier',
        'tracking_number',
        'tracking_url',
        'status',
        'weight',
        'cost',
        'label_url',
        'shipped_at',
        'delivered_at',
        'estimated_delivery_at',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:3',
            'cost' => 'decimal:2',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'estimated_delivery_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class, 'shipping_method_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function tracking(): HasMany
    {
        return $this->hasMany(ShipmentTracking::class)->orderByDesc('occurred_at');
    }
}
