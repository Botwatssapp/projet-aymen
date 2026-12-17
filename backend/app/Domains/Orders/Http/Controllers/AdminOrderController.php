<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Controllers;

use App\Domains\Orders\Http\Requests\AdminOrderIndexRequest;
use App\Domains\Orders\Http\Requests\AdminUpdateOrderShippingRequest;
use App\Domains\Orders\Http\Requests\AdminUpdateOrderStatusRequest;
use App\Domains\Orders\Http\Resources\AdminOrderResource;
use App\Domains\Orders\Http\Resources\AdminOrderSummaryResource;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\AdminOrderQueryService;
use App\Domains\Orders\Services\AdminOrderShippingService;
use App\Domains\Orders\Services\AdminOrderTransitionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class AdminOrderController
{
    public function __construct(
        private readonly AdminOrderQueryService $query,
        private readonly AdminOrderTransitionService $transitions,
        private readonly AdminOrderShippingService $shipping,
    ) {}

    public function index(AdminOrderIndexRequest $request): JsonResponse
    {
        $paginator = $this->query->paginate($request->validated());

        return ApiResponse::paginated($paginator, AdminOrderSummaryResource::class);
    }

    public function show(string $uuid): JsonResponse
    {
        $order = Order::query()
            ->where('uuid', $uuid)
            ->with(['items', 'addresses', 'statusHistories', 'payments', 'shipments.tracking'])
            ->firstOrFail();

        $resource = AdminOrderResource::make($order)->resolve();
        $resource['allowed_admin_transitions'] = $this->transitions->allowedTargetValues($order);

        return ApiResponse::success($resource);
    }

    public function updateStatus(AdminUpdateOrderStatusRequest $request, string $uuid): JsonResponse
    {
        $order = Order::query()->where('uuid', $uuid)->firstOrFail();

        $order = $this->transitions->transition(
            $order,
            $request->targetStatus(),
            $request->validated('comment'),
            $request->user(),
        );

        $order->load(['items', 'addresses', 'statusHistories', 'payments', 'shipments.tracking']);

        $resource = AdminOrderResource::make($order)->resolve();
        $resource['allowed_admin_transitions'] = $this->transitions->allowedTargetValues($order);

        return ApiResponse::success($resource, 'Statut de commande mis à jour.');
    }

    public function updateShipping(AdminUpdateOrderShippingRequest $request, string $uuid): JsonResponse
    {
        $order = Order::query()
            ->where('uuid', $uuid)
            ->with(['items', 'addresses', 'statusHistories', 'payments', 'shipments.tracking'])
            ->firstOrFail();

        $this->shipping->updateShipping($order, $request->validated(), $request->user());

        $order->refresh()->load(['items', 'addresses', 'statusHistories', 'payments', 'shipments.tracking']);

        $resource = AdminOrderResource::make($order)->resolve();
        $resource['allowed_admin_transitions'] = $this->transitions->allowedTargetValues($order);

        return ApiResponse::success($resource, 'Informations d’expédition mises à jour.');
    }
}