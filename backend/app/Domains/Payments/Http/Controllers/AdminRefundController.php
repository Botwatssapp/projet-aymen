<?php

declare(strict_types=1);

namespace App\Domains\Payments\Http\Controllers;

use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Enums\RefundChannel;
use App\Domains\Payments\Enums\RefundContext;
use App\Domains\Payments\Http\Requests\AdminExecuteRefundRequest;
use App\Domains\Payments\Http\Requests\AdminPreShipmentRefundRequest;
use App\Domains\Payments\Http\Resources\RefundResource;
use App\Domains\Payments\Models\Refund;
use App\Domains\Payments\Services\OrderFinancialReconciliationService;
use App\Domains\Payments\Services\PaymentReconciliationWorkflowService;
use App\Domains\Payments\Services\PreShipmentCancellationRefundService;
use App\Domains\Payments\Services\RefundAmountCalculator;
use App\Domains\Payments\Services\RefundService;
use App\Domains\Returns\Services\FullOrderReturnEligibilityService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class AdminRefundController
{
    public function index(string $uuid): JsonResponse
    {
        $order = Order::query()->where('uuid', $uuid)->firstOrFail();

        $refunds = Refund::query()
            ->where('order_id', $order->getKey())
            ->latest()
            ->get();

        return ApiResponse::success(RefundResource::collection($refunds));
    }

    public function refundEligibility(string $uuid): JsonResponse
    {
        $order = Order::query()->where('uuid', $uuid)->firstOrFail();

        $calculator = app(RefundAmountCalculator::class);
        $returns = app(FullOrderReturnEligibilityService::class);

        return ApiResponse::success([
            'currency' => $order->currency,
            'full_refund_minor' => $calculator->fullRefundMinor($order),
            'refundable_minor' => $calculator->refundableMinor($order),
            'full_amount_available' => $calculator->isFullRefundAmountAvailable($order),
            'post_return' => [
                'can_execute' => $returns->canExecuteFullRefund($order),
                'blocking_reasons' => $returns->blockingReasons($order),
            ],
        ]);
    }

    public function financialContext(string $uuid): JsonResponse
    {
        $order = Order::query()->where('uuid', $uuid)->firstOrFail();

        $reconciliation = app(OrderFinancialReconciliationService::class);
        $workflow = app(PaymentReconciliationWorkflowService::class);

        return ApiResponse::success([
            'is_reconciled' => $reconciliation->isReconciled($order),
            'paid_total_minor' => $reconciliation->paidTotalMinor($order),
            'open_captured_minor' => $reconciliation->openCapturedMinor($order),
            'successful_capture_minor' => $reconciliation->successfulCaptureMinor($order),
            'refunded_total_minor' => $reconciliation->refundedTotalMinor($order),
            'reconciliation_dossier_approved' => $workflow->isReconciliationDossierApproved($order),
            'refund_blocked_until_reconciliation' => ! $reconciliation->isReconciled($order)
                && ! $workflow->isReconciliationDossierApproved($order),
        ]);
    }

    public function store(AdminExecuteRefundRequest $request, string $uuid): JsonResponse
    {
        $order = Order::query()->where('uuid', $uuid)->firstOrFail();
        $staff = $request->user();

        $channel = RefundChannel::from((string) $request->validated('channel'));
        $context = RefundContext::POST_RETURN_FULL;

        $manualEvidence = array_filter([
            'evidence_media_ids' => $request->validated('evidence_media_ids'),
            'gateway_payload' => $request->validated('gateway_payload'),
        ]);

        $refund = app(RefundService::class)->executeFullRefund(
            $order,
            $context,
            $channel,
            $staff,
            $request->idempotencyKey(),
            $request->validated('external_reference'),
            $manualEvidence,
            $request->validated('reason'),
        );

        return ApiResponse::success(new RefundResource($refund));
    }

    public function preShipment(AdminPreShipmentRefundRequest $request, string $uuid): JsonResponse
    {
        $order = Order::query()->where('uuid', $uuid)->firstOrFail();
        $staff = $request->user();

        $channel = RefundChannel::from((string) $request->validated('channel'));

        $manualEvidence = array_filter([
            'evidence_media_ids' => $request->validated('evidence_media_ids'),
            'gateway_payload' => $request->validated('gateway_payload'),
        ]);

        $refund = app(PreShipmentCancellationRefundService::class)->cancelAndRefund(
            $order,
            $channel,
            $staff,
            $request->idempotencyKey(),
            $request->validated('external_reference'),
            $manualEvidence,
            $request->validated('reason'),
        );

        return ApiResponse::success(new RefundResource($refund));
    }
}