<?php

declare(strict_types=1);

namespace App\Domains\Returns\Http\Controllers;

use App\Domains\Orders\Services\OrderCustomerAccessService;
use App\Domains\Returns\Http\Resources\ReturnRequestResource;
use App\Domains\Returns\Models\ReturnRequest;
use App\Domains\Returns\Services\ReturnRequestWorkflowService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CustomerReturnRequestController
{
    public function __construct(
        private readonly ReturnRequestWorkflowService $workflow,
        private readonly OrderCustomerAccessService $orders,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $rows = ReturnRequest::query()
            ->where('user_id', $request->user()->getKey())
            ->with(['items.orderItem', 'order:id,uuid,order_number', 'inspection'])
            ->latest()
            ->paginate(20);

        return ApiResponse::paginated($rows, ReturnRequestResource::class);
    }

    public function store(Request $request, string $orderIdentifier): JsonResponse
    {
        $payload = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'shipping_method' => ['sometimes', 'nullable', 'in:courier_pickup,drop_off'],
        ]);

        $order = $this->orders->forCustomer($request->user(), $orderIdentifier);

        $created = $this->workflow->createFullOrderReturn(
            $request->user(),
            $order,
            $payload['reason'],
            $payload['shipping_method'] ?? null,
        );

        return ApiResponse::created(new ReturnRequestResource($created->load(['items', 'order', 'inspection'])));
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $row = ReturnRequest::query()
            ->where('uuid', $uuid)
            ->where('user_id', $request->user()->getKey())
            ->with(['items.orderItem', 'order', 'inspection'])
            ->firstOrFail();

        $appeals = $row->appeals()
            ->latest()
            ->get(['id', 'status', 'body', 'reviewed_at', 'decision_comment', 'created_at']);

        return ApiResponse::success([
            'return' => new ReturnRequestResource($row),
            'appeals' => $appeals,
        ]);
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $row = ReturnRequest::query()
            ->where('uuid', $uuid)
            ->where('user_id', $request->user()->getKey())
            ->firstOrFail();

        $updated = $this->workflow->cancelByCustomer($request->user(), $row);

        return ApiResponse::success(new ReturnRequestResource($updated->load(['items', 'order', 'inspection'])));
    }

    public function appeal(Request $request, string $uuid): JsonResponse
    {
        $payload = $request->validate([
            'body' => ['required', 'string', 'min:20', 'max:3000'],
        ]);

        $row = ReturnRequest::query()
            ->where('uuid', $uuid)
            ->where('user_id', $request->user()->getKey())
            ->with('order')
            ->firstOrFail();

        $appeal = $this->workflow->createAppeal($request->user(), $row, $payload['body']);

        return ApiResponse::created(['appeal_id' => $appeal->getKey(), 'status' => $appeal->status]);
    }
}