<?php

declare(strict_types=1);

namespace App\Domains\Cart\Models;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = [
        'cart_id',
        'product_id',
        'product_variant_id',
        'name',
        'sku',
        'variant_label',
        'unit_price',
        'quantity',
        'discount_total',
        'line_total',
        'options',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'line_total' => 'decimal:2',
            'quantity' => 'integer',
            'options' => 'array',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function recalculate(): void
    {
        $this->line_total = round((float) $this->unit_price * $this->quantity - (float) $this->discount_total, 2);
    }
}
