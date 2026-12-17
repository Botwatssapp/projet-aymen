<?php

declare(strict_types=1);

namespace App\Domains\Returns\Models;

use App\Support\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ReturnRefundAuditLog extends Model
{
    use HasUuid;

    protected $table = 'return_refund_audit_logs';

    protected $fillable = [
        'auditable_type',
        'auditable_id',
        'action',
        'actor_type',
        'actor_id',
        'payload',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}