<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Controllers;

use App\Domains\Cart\Models\Cart;
use App\Domains\Cart\Services\CartService;
use App\Domains\Orders\Http\Requests\StoreOrderRequest;
use App\Domains\Orders\Http\Resources\OrderResource;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderIdempotency;
use App\Domains\Orders\Services\OrderAddressResolver;
use App\Domains\Orders\Services\OrderCustomerAccessService;
use App\Domains\Orders\Services\OrderService;
use App\Domains\Shipping\Services\ShippingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class OrderController
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly CartService $carts,
        private readonly OrderAddressResolver $addresses,
        private readonly ShippingService $shipping,
        private readonly OrderCustomerAccessService $customerOrders,
    ) {}

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $user = $request->user();
        $idempotencyKey = $this->normalizeIdempotencyKey($request->header('Idempotency-Key'));

        if ($idempotencyKey !== null) {
            $existing = OrderIdempotency::query()
                ->where('user_id', $user->getKey())
                ->where('idempotency_key', $idempotencyKey)
                ->with(['order.items', 'order.addresses'])
                ->first();

            if ($existing !== null) {
                return ApiResponse::success(new OrderResource($existing->order), 'Commande déjà créée.');
            }
        }

        $validated = $request->validated();

        $shippingAddress = $this->addresses->snapshotForUser($user, $validated['shipping_address_uuid']);

        $billingAddress = isset($validated['billing_address_uuid'])
            ? $this->addresses->snapshotForUser($user, $validated['billing_address_uuid'], allowBilling: true)
            : $shippingAddress;

        $shippingMethod = $validated['shipping_method'] ?? $this->defaultShippingMethod($shippingAddress['country_code']);

        $cart = $this->carts->resolve($user, $request->header('X-Cart-Token'), create: true);

        $payload = [
            'customer_email' => $user->email,
            'customer_phone' => $shippingAddress['phone'] ?? $user->phone,
            'customer_note' => $validated['customer_note'] ?? null,
            'shipping_method' => $shippingMethod,
            'shipping_address' => $shippingAddress,
            'billing_address' => $billingAddress,
        ];

        $order = $this->orders->createFromCart($cart, $payload, $user);

        if ($idempotencyKey !== null) {
            OrderIdempotency::create([
                'user_id' => $user->getKey(),
                'idempotency_key' => $idempotencyKey,
                'order_id' => $order->getKey(),
            ]);
        }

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
        $order = $this->customerOrders
            ->forCustomer($request->user(), $uuid)
            ->load(['items', 'addresses', 'statusHistories', 'payments', 'shipments.tracking']);

        return ApiResponse::success(new OrderResource($order));
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $order = $this->customerOrders->forCustomer($request->user(), $uuid);

        abort_unless($request->user()->can('cancel', $order), 403, 'Cette commande ne peut pas être annulée.');

        $order = $this->orders->cancel(
            $order,
            $request->input('reason'),
            $request->user(),
        );

        return ApiResponse::success(new OrderResource($order->load('items')), 'Commande annulée.');
    }

    private function defaultShippingMethod(string $countryCode): ?string
    {
        $methods = $this->shipping->availableMethods($countryCode);

        return $methods->first()?->code;
    }

    private function normalizeIdempotencyKey(?string $key): ?string
    {
        if ($key === null || $key === '') {
            return null;
        }

        $key = trim($key);

        if (strlen($key) > 128) {
            $key = substr($key, 0, 128);
        }

        return $key;
    }
}