<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Controllers;

use App\Domains\Cart\Services\CartService;
use App\Domains\Orders\Http\Requests\StoreOrderRequest;
use App\Domains\Orders\Http\Resources\OrderResource;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly CartService $carts,
    ) {}

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $cart = $this->carts->resolve($request->user(), $request->header('X-Cart-Token'), create: false);

        $order = $this->orders->createFromCart($cart, $request->validated(), $request->user());

        return ApiResponse::created(new OrderResource($order), 'Commande créée. Vous pouvez procéder au paiement.');
    }

    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->forUser($request->user()->getKey())
            ->with(['items'])
            ->latest('placed_at')
            ->paginate(min(max($request->integer('per_page', 15), 1), 50))
            ->withQueryString();

        return ApiResponse::paginated($orders, OrderResource::class);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $order = Order::query()
            ->with(['items', 'addresses', 'statusHistories', 'payments', 'shipments.tracking'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        // Une commande n'est visible que par son auteur (ou le staff).
        $this->authorizeView($request, $order);

        return ApiResponse::success(new OrderResource($order));
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $order = Order::where('uuid', $uuid)->firstOrFail();
        $this->authorizeView($request, $order);

        $order = $this->orders->cancel(
            $order,
            $request->input('reason'),
            $request->user(),
        );

        return ApiResponse::success(new OrderResource($order->load('items')), 'Commande annulée.');
    }

    private function authorizeView(Request $request, Order $order): void
    {
        abort_unless($request->user()->can('view', $order), 403, 'Cette commande ne vous appartient pas.');
    }
}
