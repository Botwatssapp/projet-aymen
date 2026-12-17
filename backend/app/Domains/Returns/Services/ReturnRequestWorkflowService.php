<?php

declare(strict_types=1);

namespace App\Domains\Returns\Services;

use App\Domains\Catalog\Models\ProductVariant;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Inventory\Services\InventoryService;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Models\Refund;
use App\Domains\Returns\Enums\ReturnInspectionCondition;
use App\Domains\Returns\Enums\ReturnRequestStatus;
use App\Domains\Returns\Models\ReturnAppeal;
use App\Domains\Returns\Models\ReturnInspection;
use App\Domains\Returns\Models\ReturnRequest;
use App\Domains\Returns\Models\ReturnRequestItem;
use App\Domains\Returns\Models\ReturnRestockEvent;
use Illuminate\Database\QueryException;
use App\Domains\Users\Models\User;
use App\Support\Exceptions\DomainException;
use Illuminate\Support\Facades\DB;

final class ReturnRequestWorkflowService
{
    public function __construct(
        private readonly ReturnRequestAllocationService $allocation,
        private readonly ReturnDeliveryWindowEligibility $window,
        private readonly ReturnRefundAuditLogger $audit,
        private readonly ReturnNotificationService $notifications,
        private readonly InventoryService $inventory,
    ) {}

    public function createFullOrderReturn(User $customer, Order $order, string $reason, ?string $shippingMethod = null): ReturnRequest
    {
        return DB::transaction(function () use ($customer, $order, $reason, $shippingMethod): ReturnRequest {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $this->assertCustomerCanOpenReturn($customer, $locked);

            $items = $locked->items->map(fn ($item) => [
                'order_item_id' => (int) $item->getKey(),
                'quantity' => (int) $item->quantity,
            ])->all();

            $this->allocation->assertCanAllocate($locked, $items);

            $deadline = $this->window->deadlineAt($locked);

            $request = ReturnRequest::create([
                'order_id' => $locked->getKey(),
                'user_id' => $customer->getKey(),
                'status' => ReturnRequestStatus::PENDING,
                'reason' => $reason,
                'delivery_deadline_at' => $deadline,
                'shipping_method' => $shippingMethod,
            ]);

            foreach ($items as $line) {
                ReturnRequestItem::create([
                    'return_request_id' => $request->getKey(),
                    'order_item_id' => $line['order_item_id'],
                    'quantity' => $line['quantity'],
                ]);
            }

            $this->audit->record('return.request.created', $request, $customer, [
                'order_id' => $locked->getKey(),
                'items' => $items,
            ], 'customer');

            $this->notifications->notifyCustomer($request->fresh(), 'PENDING', 'Votre demande de retour est enregistrée.');

            return $request->fresh(['items', 'order']);
        });
    }

    public function cancelByCustomer(User $customer, ReturnRequest $request): ReturnRequest
    {
        return DB::transaction(function () use ($customer, $request): ReturnRequest {
            $locked = ReturnRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            $this->assertOwner($customer, $locked);

            if ($locked->status !== ReturnRequestStatus::PENDING) {
                throw new DomainException('Seules les demandes en attente peuvent être annulées.', 422, 'RETURN_CANCEL_NOT_PENDING');
            }

            $locked->forceFill([
                'status' => ReturnRequestStatus::CANCELLED,
                'cancelled_at' => now(),
            ])->save();

            $this->audit->record('return.request.cancelled', $locked, $customer, [], 'customer');
            $this->notifications->notifyCustomer($locked, 'CANCELLED', 'Votre demande de retour a été annulée.');

            return $locked->fresh();
        });
    }

    public function accept(User $staff, ReturnRequest $request, string $shippingMethod): ReturnRequest
    {
        return DB::transaction(function () use ($staff, $request, $shippingMethod): ReturnRequest {
            $locked = ReturnRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReturnRequestStatus::PENDING) {
                throw new DomainException('Action non autorisée pour ce statut.', 422, 'RETURN_STATUS_INVALID');
            }

            $locked->forceFill([
                'status' => ReturnRequestStatus::ACCEPTED,
                'accepted_at' => now(),
                'shipping_method' => $shippingMethod,
            ])->save();

            $this->audit->record('return.request.accepted', $locked, $staff, ['shipping_method' => $shippingMethod]);
            $this->notifications->notifyCustomer($locked, 'ACCEPTED', 'Votre retour a été accepté.');

            return $locked->fresh();
        });
    }

    public function reject(User $staff, ReturnRequest $request, string $rejectionReason): ReturnRequest
    {
        return DB::transaction(function () use ($staff, $request, $rejectionReason): ReturnRequest {
            $locked = ReturnRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ReturnRequestStatus::PENDING, ReturnRequestStatus::RECEIVED], true)) {
                throw new DomainException('Action non autorisée pour ce statut.', 422, 'RETURN_STATUS_INVALID');
            }

            $locked->forceFill([
                'status' => ReturnRequestStatus::REJECTED,
                'rejection_reason' => $rejectionReason,
                'rejected_at' => now(),
            ])->save();

            $this->audit->record('return.request.rejected', $locked, $staff, ['rejection_reason' => $rejectionReason]);
            $this->notifications->notifyCustomer($locked, 'REJECTED', $rejectionReason);

            return $locked->fresh();
        });
    }

    public function markReceived(User $staff, ReturnRequest $request): ReturnRequest
    {
        return DB::transaction(function () use ($staff, $request): ReturnRequest {
            $locked = ReturnRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ReturnRequestStatus::ACCEPTED, ReturnRequestStatus::IN_TRANSIT], true)) {
                throw new DomainException('Le colis doit être accepté avant réception.', 422, 'RETURN_STATUS_INVALID');
            }

            $locked->forceFill([
                'status' => ReturnRequestStatus::RECEIVED,
                'received_at' => now(),
            ])->save();

            $this->audit->record('return.request.received', $locked, $staff);
            $this->notifications->notifyCustomer($locked, 'RECEIVED', 'Nous avons reçu votre retour.');

            return $locked->fresh();
        });
    }

    public function inspect(User $staff, ReturnRequest $request, ReturnInspectionCondition $condition, ?string $notes = null): ReturnRequest
    {
        return DB::transaction(function () use ($staff, $request, $condition, $notes): ReturnRequest {
            $locked = ReturnRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReturnRequestStatus::RECEIVED) {
                throw new DomainException('Inspection impossible à ce stade.', 422, 'RETURN_STATUS_INVALID');
            }

            ReturnInspection::updateOrCreate(
                ['return_request_id' => $locked->getKey()],
                [
                    'condition' => $condition,
                    'notes' => $notes,
                    'inspected_by_user_id' => $staff->getKey(),
                    'inspected_at' => now(),
                ],
            );

            if (in_array($condition, [ReturnInspectionCondition::DAMAGED, ReturnInspectionCondition::USED, ReturnInspectionCondition::INCOMPLETE], true)) {
                $locked->forceFill([
                    'status' => ReturnRequestStatus::REJECTED,
                    'rejection_reason' => 'INSPECTION_'.$condition->value,
                    'rejected_at' => now(),
                ])->save();
                $this->notifications->notifyCustomer($locked, 'REJECTED', $locked->rejection_reason);
            } else {
                $locked->forceFill(['status' => ReturnRequestStatus::CLOSED_ELIGIBLE])->save();
                $this->notifications->notifyCustomer($locked, 'CLOSED_ELIGIBLE', 'Votre retour est éligible au remboursement intégral.');
            }

            $this->audit->record('return.request.inspected', $locked, $staff, [
                'condition' => $condition->value,
                'notes' => $notes,
            ]);

            return $locked->fresh(['inspection']);
        });
    }

    public function createAppeal(User $customer, ReturnRequest $request, string $body): ReturnAppeal
    {
        return DB::transaction(function () use ($customer, $request, $body): ReturnAppeal {
            $locked = ReturnRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            $this->assertOwner($customer, $locked);

            if ($locked->status !== ReturnRequestStatus::REJECTED) {
                throw new DomainException('Seuls les retours rejetés peuvent faire l\'objet d\'un appel.', 422, 'RETURN_APPEAL_NOT_ALLOWED');
            }

            $locked->loadMissing('order');

            if (! $this->window->isWithinWindow($locked->order)) {
                throw new DomainException('La fenêtre de retour est expirée.', 422, 'RETURN_WINDOW_EXPIRED');
            }

            $appeal = ReturnAppeal::create([
                'return_request_id' => $locked->getKey(),
                'user_id' => $customer->getKey(),
                'body' => $body,
                'status' => 'PENDING',
            ]);

            $locked->forceFill(['appeal_id' => $appeal->getKey()])->save();

            $this->audit->record('return.appeal.created', $locked, $customer, ['appeal_id' => $appeal->getKey()], 'customer');

            return $appeal;
        });
    }

    public function approveAppeal(User $staff, ReturnAppeal $appeal, ?string $comment = null): ReturnRequest
    {
        return DB::transaction(function () use ($staff, $appeal, $comment): ReturnRequest {
            $appeal = ReturnAppeal::query()->whereKey($appeal->getKey())->lockForUpdate()->firstOrFail();
            if ($appeal->status !== 'PENDING') {
                throw new DomainException('Appel déjà traité.', 422, 'APPEAL_ALREADY_REVIEWED');
            }

            $original = ReturnRequest::query()
                ->with(['order', 'user'])
                ->whereKey($appeal->return_request_id)
                ->firstOrFail();

            if (! $this->window->isWithinWindow($original->order)) {
                throw new DomainException('La fenêtre de retour est expirée.', 422, 'RETURN_WINDOW_EXPIRED');
            }

            $appeal->forceFill([
                'status' => 'APPROVED',
                'reviewed_by_user_id' => $staff->getKey(),
                'reviewed_at' => now(),
                'decision_comment' => $comment,
            ])->save();

            $customer = $original->user ?? User::query()->findOrFail((int) $original->user_id);

            $newRequest = $this->createFullOrderReturn(
                $customer,
                $original->order,
                'Appel approuvé — nouvelle demande liée #'.$original->uuid,
                $original->shipping_method,
            );

            $newRequest->forceFill([
                'parent_return_request_id' => $original->getKey(),
                'original_return_request_id' => $original->original_return_request_id ?? $original->getKey(),
            ])->save();

            $this->audit->record('return.appeal.approved', $newRequest, $staff, [
                'appeal_id' => $appeal->getKey(),
                'original_return_request_id' => $original->getKey(),
            ]);

            return $newRequest->fresh();
        });
    }

    public function restockEligible(User $staff, ReturnRequest $request): ReturnRequest
    {
        return DB::transaction(function () use ($staff, $request): ReturnRequest {
            $locked = ReturnRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === ReturnRequestStatus::RESTOCKED || $locked->restocked_at !== null) {
                throw new DomainException('Ce retour a déjà été restocké.', 409, 'RETURN_ALREADY_RESTOCKED');
            }

            if ($locked->status !== ReturnRequestStatus::CLOSED_ELIGIBLE) {
                throw new DomainException('Restock autorisé uniquement après inspection éligible.', 422, 'RETURN_NOT_ELIGIBLE_FOR_RESTOCK');
            }

            if (ReturnRestockEvent::query()->where('return_request_id', $locked->getKey())->exists()) {
                throw new DomainException('Ce retour a déjà été restocké.', 409, 'RETURN_ALREADY_RESTOCKED');
            }

            $inspection = $locked->inspection;
            if ($inspection === null || ! in_array($inspection->condition, [ReturnInspectionCondition::UNOPENED, ReturnInspectionCondition::GOOD], true)) {
                throw new DomainException('Condition d\'inspection non éligible au restock.', 422, 'RETURN_INSPECTION_NOT_RESTOCKABLE');
            }

            $locked->loadMissing('items.orderItem');
            $adjustedLines = 0;

            try {
                foreach ($locked->items as $line) {
                    $variantId = $line->orderItem?->product_variant_id;
                    if ($variantId === null) {
                        continue;
                    }
                    $variant = ProductVariant::query()->whereKey($variantId)->first();
                    if ($variant === null) {
                        continue;
                    }

                    ReturnRestockEvent::create([
                        'return_request_id' => $locked->getKey(),
                        'order_item_id' => $line->order_item_id,
                        'quantity' => $line->quantity,
                        'performed_by_user_id' => $staff->getKey(),
                        'performed_at' => now(),
                    ]);

                    $inventory = $this->inventory->adjust(
                        $variant,
                        (int) $line->quantity,
                        'return_restock:'.$locked->uuid,
                        $staff->getKey(),
                    );

                    $movementId = StockMovement::query()
                        ->where('product_variant_id', $variant->getKey())
                        ->latest('id')
                        ->value('id');

                    ReturnRestockEvent::query()
                        ->where('return_request_id', $locked->getKey())
                        ->where('order_item_id', $line->order_item_id)
                        ->update(['stock_movement_id' => $movementId]);

                    $adjustedLines++;
                    unset($inventory);
                }
            } catch (QueryException $exception) {
                if ($this->isDuplicateRestockViolation($exception)) {
                    throw new DomainException('Ce retour a déjà été restocké.', 409, 'RETURN_ALREADY_RESTOCKED', [], $exception);
                }

                throw $exception;
            }

            if ($adjustedLines === 0) {
                throw new DomainException('Aucune ligne de commande ne peut être restockée.', 422, 'RETURN_RESTOCK_NO_LINES');
            }

            $locked->forceFill([
                'status' => ReturnRequestStatus::RESTOCKED,
                'restocked_at' => now(),
            ])->save();

            $this->audit->record('return.restock.performed', $locked, $staff);

            return $locked->fresh(['inspection', 'items']);
        });
    }

    private function isDuplicateRestockViolation(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'return_restock_uq_request_line')
            || str_contains($message, 'unique constraint failed: return_restock_events.return_request_id');
    }

    private function assertCustomerCanOpenReturn(User $customer, Order $order): void
    {
        if ($order->user_id === null || (int) $order->user_id !== (int) $customer->getKey()) {
            throw new DomainException('Retour réservé aux clients enregistrés.', 403, 'GUEST_RETURN_NOT_SUPPORTED');
        }

        if ($order->status !== OrderStatus::DELIVERED) {
            throw new DomainException('La commande doit être livrée.', 422, 'ORDER_NOT_DELIVERED');
        }

        if ($this->window->blockingReason($order) !== null) {
            throw new DomainException('Fenêtre de retour expirée.', 422, 'RETURN_WINDOW_EXPIRED');
        }

        $hasSucceededRefund = Refund::query()
            ->where('order_id', $order->getKey())
            ->where('status', 'succeeded')
            ->exists();

        if ($hasSucceededRefund) {
            throw new DomainException('Cette commande a déjà été remboursée.', 422, 'REFUND_ALREADY_SUCCEEDED');
        }
    }

    private function assertOwner(User $customer, ReturnRequest $request): void
    {
        if ((int) $request->user_id !== (int) $customer->getKey()) {
            throw new DomainException('Accès refusé.', 403, 'RETURN_FORBIDDEN');
        }
    }
}