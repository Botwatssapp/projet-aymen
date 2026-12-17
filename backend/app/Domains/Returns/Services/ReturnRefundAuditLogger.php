<?php

declare(strict_types=1);

namespace App\Domains\Returns\Services;

use App\Domains\Returns\Models\ReturnRefundAuditLog;
use App\Domains\Users\Models\User;
use Illuminate\Database\Eloquent\Model;

final class ReturnRefundAuditLogger
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function record(
        string $action,
        Model $auditable,
        ?User $actor,
        array $payload = [],
        string $actorType = 'staff',
    ): ReturnRefundAuditLog {
        return ReturnRefundAuditLog::create([
            'auditable_type' => $auditable->getMorphClass(),
            'auditable_id' => $auditable->getKey(),
            'action' => $action,
            'actor_type' => $actorType,
            'actor_id' => $actor?->getKey(),
            'payload' => $payload,
            'occurred_at' => now(),
        ]);
    }
}