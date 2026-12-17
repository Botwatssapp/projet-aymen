<?php

declare(strict_types=1);

namespace App\Domains\Returns\Http\Controllers;

use App\Domains\Returns\Enums\ReturnInspectionCondition;
use App\Domains\Returns\Http\Resources\ReturnRequestResource;
use App\Domains\Returns\Models\ReturnAppeal;
use App\Domains\Returns\Models\ReturnRequest;
use App\Domains\Returns\Models\ReturnRefundAuditLog;
use App\Domains\Returns\Services\AdminReturnRequestQueryService;
use App\Domains\Returns\Services\FullOrderReturnEligibilityService;
use App\Domains\Returns\Services\ReturnRequestWorkflowService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminReturnRequestController
{
    public function __construct(
        private readonly ReturnRequestWorkflowService $workflow,
        private readonly AdminReturnRequestQueryService $queries,
        private readonly FullOrderReturnEligibilityService $refundEligibility,
    ) {}

    public function stats(): JsonResponse
    {
        return ApiResponse::success([
            'by_status' => $this->queries->statusCounters(),
            'total' => ReturnRequest::query()->count(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $rows = $this->queries->paginate($request);

        return ApiResponse::paginated($rows, ReturnRequestResource::class);
    }

    public function show(string $uuid): JsonResponse
    {
        $row = ReturnRequest::query()
            ->where('uuid', $uuid)
            ->with(['items.orderItem', 'order.items', 'inspection', 'user'])
            ->firstOrFail();

        $audit = ReturnRefundAuditLog::query()
            ->where('auditable_type', ReturnRequest::class)
            ->where('auditable_id', $row->getKey())
            ->latest('occurred_at')
            ->limit(50)
            ->get(['action', 'actor_type', 'actor_id', 'payload', 'occurred_at']);

        $order = $row->order;
        $refundBlock = $order ? [
            'can_execute_full_refund' => $this->refundEligibility->canExecuteFullRefund($order),
            'blocking_reasons' => $this->refundEligibility->blockingReasons($order),
            'coverage' => $this->refundEligibility->coverageSummary($order),
        ] : null;

        $appeals = ReturnAppeal::query()
            ->where('return_request_id', $row->getKey())
            ->latest()
            ->get(['id', 'status', 'body', 'reviewed_at', 'decision_comment', 'created_at']);

        return ApiResponse::success([
            'return' => new ReturnRequestResource($row),
            'audit' => $audit,
            'appeals' => $appeals,
            'refund_eligibility' => $refundBlock,
        ]);
    }

    public function accept(Request $request, string $uuid): JsonResponse
    {
        $payload = $request->validate([
            'shipping_method' => ['required', 'in:courier_pickup,drop_off'],
        ]);

        $row = ReturnRequest::query()->where('uuid', $uuid)->firstOrFail();
        $updated = $this->workflow->accept($request->user(), $row, $payload['shipping_method']);

        return ApiResponse::success(new ReturnRequestResource($updated->load(['items', 'order', 'inspection'])));
    }

    public function reject(Request $request, string $uuid): JsonResponse
    {
        $payload = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $row = ReturnRequest::query()->where('uuid', $uuid)->firstOrFail();
        $updated = $this->workflow->reject($request->user(), $row, $payload['rejection_reason']);

        return ApiResponse::success(new ReturnRequestResource($updated));
    }

    public function receive(Request $request, string $uuid): JsonResponse
    {
        $row = ReturnRequest::query()->where('uuid', $uuid)->firstOrFail();
        $updated = $this->workflow->markReceived($request->user(), $row);

        return ApiResponse::success(new ReturnRequestResource($updated));
    }

    public function inspect(Request $request, string $uuid): JsonResponse
    {
        $payload = $request->validate([
            'condition' => ['required', 'in:UNOPENED,GOOD,DAMAGED,USED,INCOMPLETE'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $row = ReturnRequest::query()->where('uuid', $uuid)->firstOrFail();
        $updated = $this->workflow->inspect(
            $request->user(),
            $row,
            ReturnInspectionCondition::from($payload['condition']),
            $payload['notes'] ?? null,
        );

        return ApiResponse::success(new ReturnRequestResource($updated->load('inspection')));
    }

    public function restock(Request $request, string $uuid): JsonResponse
    {
        $row = ReturnRequest::query()->where('uuid', $uuid)->firstOrFail();
        $updated = $this->workflow->restockEligible($request->user(), $row);

        return ApiResponse::success(new ReturnRequestResource($updated));
    }

    public function approveAppeal(Request $request, string $appealId): JsonResponse
    {
        $payload = $request->validate([
            'decision_comment' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $appeal = ReturnAppeal::query()->findOrFail((int) $appealId);
        $newRequest = $this->workflow->approveAppeal($request->user(), $appeal, $payload['decision_comment'] ?? null);

        return ApiResponse::success(new ReturnRequestResource($newRequest->load(['items', 'order', 'inspection'])));
    }
}