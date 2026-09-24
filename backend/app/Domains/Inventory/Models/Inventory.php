<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Models;

use App\Domains\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    protected $table = 'inventories';

    protected $fillable = [
        'product_variant_id',
        'quantity',
        'reserved',
        'low_stock_threshold',
        'backorder_allowed',
        'restock_expected_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reserved' => 'integer',
            'low_stock_threshold' => 'integer',
            'backorder_allowed' => 'boolean',
            'restock_expected_at' => 'datetime',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** Quantité réellement vendable. */
    public function available(): int
    {
        return max(0, $this->quantity - $this->reserved);
    }

    public function isLowStock(): bool
    {
        return $this->available() <= $this->low_stock_threshold;
    }

    public function canFulfill(int $quantity): bool
    {
        return $this->backorder_allowed || $this->available() >= $quantity;
    }
}
