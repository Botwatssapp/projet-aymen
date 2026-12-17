<?php

declare(strict_types=1);

namespace App\Domains\Returns\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnRestockEvent extends Model
{
    protected $table = 'return_restock_events';

    protected $fillable = [
        'return_request_id',
        'order_item_id',
        'quantity',
        'stock_movement_id',
        'performed_by_user_id',
        'performed_at',
    ];

    protected function casts(): array
    {
        return [
            'performed_at' => 'datetime',
        ];
    }

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(ReturnRequest::class);
    }
}