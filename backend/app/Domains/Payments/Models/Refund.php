<?php

declare(strict_types=1);

namespace App\Domains\Payments\Models;

use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Enums\RefundChannel;
use App\Domains\Payments\Enums\RefundContext;
use App\Domains\Users\Models\User;
use App\Support\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    use HasUuid;

    protected $fillable = [
        'payment_id',
        'order_id',
        'amount',
        'currency',
        'reason',
        'status',
        'channel',
        'psp_gateway',
        'refund_context',
        'idempotency_key',
        'external_reference',
        'evidence_media_ids',
        'gateway_payload',
        'failure_code',
        'failure_message',
        'gateway_reference',
        'user_id',
        'initiated_by_user_id',
        'processed_at',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'channel' => RefundChannel::class,
            'refund_context' => RefundContext::class,
            'evidence_media_ids' => 'array',
            'gateway_payload' => 'array',
            'processed_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by_user_id');
    }
}