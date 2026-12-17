<?php

declare(strict_types=1);

namespace App\Domains\Payments\Http\Controllers;

use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Services\PaymentReconciliationWorkflowService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminPaymentReconciliationController
{
    public function propose(Request $request, string $uuid): JsonResponse
    {
        $order = Order::query()->where('uuid', $uuid)->firstOrFail();

        $payload = $request->validate([
            'evidence_refs' => ['sometimes', 'array'],
            'evidence_refs.*' => ['string', 'max:255'],
            'paid_total_after' => ['sometimes', 'integer', 'min:0'],
            'notes' => ['sometimes', 'string', 'max:2000'],
        ]);

        $log = app(PaymentReconciliationWorkflowService::class)->propose(
            $order,
            $request->user(),
            $payload,
        );

        return ApiResponse::success(['audit_log_id' => $log->uuid, 'action' => $log->action]);
    }

    public function approve(Request $request, string $uuid): JsonResponse
    {
        $order = Order::query()->where('uuid', $uuid)->firstOrFail();

        $payload = $request->validate([
            'evidence_refs' => ['sometimes', 'array'],
            'evidence_refs.*' => ['string', 'max:255'],
            'notes' => ['sometimes', 'string', 'max:2000'],
        ]);

        $log = app(PaymentReconciliationWorkflowService::class)->approve(
            $order,
            $request->user(),
            $payload,
        );

        return ApiResponse::success(['audit_log_id' => $log->uuid, 'action' => $log->action]);
    }
}