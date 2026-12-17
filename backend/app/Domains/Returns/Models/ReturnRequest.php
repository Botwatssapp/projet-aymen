<?php

declare(strict_types=1);

namespace App\Domains\Returns\Models;

use App\Domains\Orders\Models\Order;
use App\Domains\Returns\Enums\ReturnRequestStatus;
use App\Domains\Users\Models\User;
use App\Support\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReturnRequest extends Model
{
    use HasUuid;

    protected $fillable = [
        'order_id',
        'user_id',
        'status',
        'reason',
        'delivery_deadline_at',
        'shipping_method',
        'rejection_reason',
        'accepted_at',
        'rejected_at',
        'cancelled_at',
        'received_at',
        'restocked_at',
        'parent_return_request_id',
        'appeal_id',
        'original_return_request_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReturnRequestStatus::class,
            'delivery_deadline_at' => 'datetime',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'received_at' => 'datetime',
            'restocked_at' => 'datetime',
        ];
    }

    public function restockEvents(): HasMany
    {
        return $this->hasMany(ReturnRestockEvent::class);
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReturnRequestItem::class);
    }

    public function inspection(): HasOne
    {
        return $this->hasOne(ReturnInspection::class);
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(ReturnAppeal::class);
    }
}