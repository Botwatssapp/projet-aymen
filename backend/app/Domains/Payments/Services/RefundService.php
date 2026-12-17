<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderRefundStateApplier;
use App\Domains\Payments\Enums\RefundChannel;
use App\Domains\Payments\Enums\RefundContext;
use App\Domains\Payments\Models\Payment;
use App\Domains\Payments\Models\Refund;
use App\Domains\Payments\Support\MoneyMinor;
use App\Domains\Returns\Services\FullOrderReturnEligibilityService;
use App\Domains\Returns\Services\ReturnRefundAuditLogger;
use App\Domains\Users\Models\User;
use App\Support\Exceptions\DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class RefundService
{
    public function __construct(
        private readonly RefundAmountCalculator $amounts,
        private readonly OrderFinancialReconciliationService $reconciliation,
        private readonly FullOrderReturnEligibilityService $returnEligibility,
        private readonly PspRefundExecutor $pspExecutor,
        private readonly OrderRefundStateApplier $orderRefundState,
        private readonly ReturnRefundAuditLogger $audit,
        private readonly PaymentReconciliationWorkflowService $reconciliationWorkflow,
        private readonly PreShipmentCancellationEligibilityGuard $preShipmentEligibility,
    ) {}

    /**
     * @param  array<string, mixed>  $manualEvidence
     */
    public function executeFullRefund(
        Order $order,
        RefundContext $context,
        RefundChannel $channel,
        User $staff,
        ?string $idempotencyKey = null,
        ?string $externalReference = null,
        array $manualEvidence = [],
        ?string $reason = null,
        ?PreShipmentRefundExecutionGrant $preShipmentGrant = null,
    ): Refund {
        if ($context === RefundContext::PRE_SHIPMENT_CANCELLATION && $preShipmentGrant === null) {
            throw new DomainException(
                'Le contexte pré-expédition doit passer par le workflow dédié.',
                422,
                'PRE_SHIPMENT_REFUND_REQUIRES_DEDICATED_WORKFLOW',
            );
        }
        return DB::transaction(function () use (
            $order,
            $context,
            $channel,
            $staff,
            $idempotencyKey,
            $externalReference,
            $manualEvidence,
            $reason,
            $preShipmentGrant,
        ): Refund {
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            $existingSucceeded = Refund::query()
                ->where('order_id', $lockedOrder->getKey())
                ->where('status', 'succeeded')
                ->first();

            [$refund, $returnExistingRefund] = $this->resolveIdempotencyLockedRefund(
                $lockedOrder,
                $idempotencyKey,
                $existingSucceeded,
                $staff,
            );

            if ($returnExistingRefund && $refund !== null) {
                return $refund->fresh();
            }

            if ($existingSucceeded !== null) {
                if ($refund !== null && (int) $refund->getKey() === (int) $existingSucceeded->getKey()) {
                    return $refund->fresh();
                }

                throw new DomainException(
                    'Un remboursement intégral a déjà réussi pour cette commande.',
                    409,
                    'REFUND_ALREADY_SUCCEEDED',
                );
            }

            if ($context === RefundContext::PRE_SHIPMENT_CANCELLATION) {
                $this->preShipmentEligibility->assertEligible($lockedOrder);
            }

            $this->assertPreconditions($lockedOrder, $context);

            $payment = $this->lockCapturedPayment($lockedOrder);

            if (strtolower((string) $payment->gateway) === 'cmi') {
                throw new DomainException(
                    'Remboursement CMI hors périmètre V1.',
                    422,
                    'CMI_REFUND_NOT_SUPPORTED_V1',
                );
            }

            $refundMinor = $this->amounts->fullRefundMinor($lockedOrder);
            $refundAmount = MoneyMinor::toDecimal($refundMinor);

            if ($refund === null) {
                [$refund, $returnExistingRefund] = $this->createPendingRefundOrRecoverFromIdempotencyCollision(
                    $lockedOrder,
                    $payment,
                    $context,
                    $channel,
                    $staff,
                    $idempotencyKey,
                    $externalReference,
                    $reason,
                    $refundAmount,
                );

                if ($returnExistingRefund) {
                    return $refund->fresh();
                }
            } else {
                $refund->forceFill([
                    'payment_id' => $payment->getKey(),
                    'amount' => $refundAmount,
                    'currency' => $lockedOrder->currency,
                    'reason' => $reason,
                    'channel' => $channel->value,
                    'psp_gateway' => $channel === RefundChannel::PSP ? strtolower((string) $payment->gateway) : null,
                    'refund_context' => $context->value,
                    'external_reference' => $externalReference,
                    'initiated_by_user_id' => $staff->getKey(),
                    'user_id' => $staff->getKey(),
                ])->save();
            }

            $this->audit->record('refund.initiated', $refund, $staff, [
                'context' => $context->value,
                'channel' => $channel->value,
                'amount_minor' => $refundMinor,
            ]);

            $financialOk = false;
            $pspPayload = null;

            if ($channel === RefundChannel::MANUAL) {
                $this->validateManualEvidence($externalReference, $manualEvidence);
                $financialOk = true;
            } else {
                $pspResult = $this->pspExecutor->refund($payment, (float) $refundAmount, $reason);
                if (! $pspResult->success) {
                    $this->markFailed($refund, $pspResult->failureCode ?? 'PSP_REFUND_FAILED', $pspResult->message ?? 'Échec PSP.');
                    throw new DomainException(
                        $pspResult->message ?? 'Échec remboursement PSP.',
                        422,
                        $pspResult->failureCode ?? 'PSP_REFUND_FAILED',
                    );
                }
                $financialOk = true;
                $pspPayload = $pspResult->raw;
                $refund->gateway_reference = $pspResult->reference;
            }

            if (! $financialOk) {
                return $this->markFailed($refund, 'REFUND_NOT_CONFIRMED', 'Confirmation financière absente.');
            }

            $grant = new RefundServiceOrderGrant();

            try {
                $refund->forceFill([
                    'status' => 'succeeded',
                    'confirmed_at' => now(),
                    'processed_at' => now(),
                    'gateway_payload' => $pspPayload,
                    'evidence_media_ids' => $manualEvidence['evidence_media_ids'] ?? null,
                ])->save();
            } catch (QueryException $e) {
                if ($this->isOneSucceededPerOrderUniqueViolation($e)) {
                    throw new DomainException(
                        'Un remboursement intégral a déjà réussi pour cette commande.',
                        409,
                        'REFUND_ALREADY_SUCCEEDED',
                        previous: $e,
                    );
                }

                throw $e;
            }

            $lockedOrder->forceFill([
                'refunded_total' => $refundAmount,
            ])->save();

            $payment->forceFill([
                'status' => Payment::STATUS_REFUNDED,
                'refunded_amount' => $payment->amount,
            ])->save();

            if ($context === RefundContext::PRE_SHIPMENT_CANCELLATION) {
                $this->orderRefundState->applyPreShipmentCancelled($lockedOrder, $grant, $staff);
            } else {
                $this->orderRefundState->applyPostReturnRefunded($lockedOrder, $grant, $staff);
            }

            $this->audit->record('refund.succeeded', $refund, $staff, [
                'amount_minor' => $refundMinor,
            ]);

            return $refund->fresh();
        });
    }

    private function assertPreconditions(Order $order, RefundContext $context): void
    {
        if ($context === RefundContext::POST_RETURN_FULL && ! $this->returnEligibility->canExecuteFullRefund($order)) {
            $reasons = $this->returnEligibility->blockingReasons($order);
            throw new DomainException(
                'Remboursement post-retour impossible : éligibilité commande entière non satisfaite.',
                422,
                $reasons[0] ?? 'RETURN_NOT_ELIGIBLE',
            );
        }

        if (! $this->reconciliation->isReconciled($order)) {
            if (! $this->reconciliationWorkflow->isReconciliationDossierApproved($order)) {
                throw new DomainException(
                    'Réconciliation paiement requise avant remboursement.',
                    422,
                    'PAYMENT_RECONCILIATION_REQUIRED',
                );
            }

            throw new DomainException(
                'Agrégats financiers incohérents : correction données requise.',
                422,
                'PAYMENT_RECONCILIATION_REQUIRED',
            );
        }

        if (! $this->amounts->isFullRefundAmountAvailable($order)) {
            throw new DomainException(
                'Montant remboursable incompatible avec un remboursement intégral.',
                422,
                'CAPTURE_REFUND_AMOUNT_MISMATCH',
            );
        }
    }

    private function lockCapturedPayment(Order $order): Payment
    {
        $payments = Payment::query()
            ->where('order_id', $order->getKey())
            ->where('status', Payment::STATUS_CAPTURED)
            ->lockForUpdate()
            ->get();

        if ($payments->count() !== 1) {
            throw new DomainException(
                'Réconciliation paiement requise : nombre de captures inattendu.',
                422,
                'PAYMENT_RECONCILIATION_REQUIRED',
            );
        }

        return $payments->first();
    }

    /**
     * @param  array<string, mixed>  $manualEvidence
     */
    private function validateManualEvidence(?string $externalReference, array $manualEvidence): void
    {
        if ($externalReference === null || trim($externalReference) === '') {
            throw new DomainException(
                'Référence externe obligatoire pour un remboursement manuel.',
                422,
                'MANUAL_REFUND_REFERENCE_REQUIRED',
            );
        }

        $hasMedia = ! empty($manualEvidence['evidence_media_ids']);
        $hasPayload = ! empty($manualEvidence['gateway_payload']);

        if (! $hasMedia && ! $hasPayload) {
            throw new DomainException(
                'Preuve obligatoire pour un remboursement manuel.',
                422,
                'MANUAL_REFUND_EVIDENCE_REQUIRED',
            );
        }
    }

    private function markFailed(Refund $refund, string $code, string $message): Refund
    {
        $refund->forceFill([
            'status' => 'failed',
            'failure_code' => $code,
            'failure_message' => $message,
        ])->save();

        return $refund->fresh();
    }

    /**
     * Idempotence authoritative (spec §8.4) — must run inside the order lock transaction.
     *
     * @return array{0: ?Refund, 1: bool} Refund (if any) and whether to return it without financial execution.
     */
    private function resolveIdempotencyLockedRefund(
        Order $lockedOrder,
        ?string $idempotencyKey,
        ?Refund $existingSucceeded,
        User $staff,
    ): array {
        if ($idempotencyKey === null) {
            return [null, false];
        }

        $locked = Refund::query()
            ->where('idempotency_key', $idempotencyKey)
            ->lockForUpdate()
            ->first();

        if ($locked === null) {
            return [null, false];
        }

        $this->assertIdempotencyKeyBelongsToOrder($locked, $lockedOrder);

        if ($locked->status === 'succeeded') {
            return [$locked, true];
        }

        if ($existingSucceeded !== null && (int) $locked->getKey() !== (int) $existingSucceeded->getKey()) {
            throw new DomainException(
                'Un remboursement intégral a déjà réussi pour cette commande.',
                409,
                'REFUND_ALREADY_SUCCEEDED',
            );
        }

        if ($locked->status === 'pending') {
            return [$locked, true];
        }

        if ($locked->status === 'failed') {
            return [$this->resetFailedRefundForControlledRetry($locked, $staff), false];
        }

        return [null, false];
    }

    private function assertIdempotencyKeyBelongsToOrder(Refund $existing, Order $order): void
    {
        if ((int) $existing->order_id !== (int) $order->getKey()) {
            throw new DomainException(
                'Cette clé d\'idempotence est déjà associée à une autre commande.',
                409,
                'IDEMPOTENCY_KEY_ORDER_MISMATCH',
            );
        }
    }

    /**
     * @return array{0: Refund, 1: bool}
     */
    private function createPendingRefundOrRecoverFromIdempotencyCollision(
        Order $lockedOrder,
        Payment $payment,
        RefundContext $context,
        RefundChannel $channel,
        User $staff,
        ?string $idempotencyKey,
        ?string $externalReference,
        ?string $reason,
        string $refundAmount,
    ): array {
        try {
            $created = Refund::create([
                'payment_id' => $payment->getKey(),
                'order_id' => $lockedOrder->getKey(),
                'amount' => $refundAmount,
                'currency' => $lockedOrder->currency,
                'reason' => $reason,
                'status' => 'pending',
                'channel' => $channel->value,
                'psp_gateway' => $channel === RefundChannel::PSP ? strtolower((string) $payment->gateway) : null,
                'refund_context' => $context->value,
                'idempotency_key' => $idempotencyKey,
                'external_reference' => $externalReference,
                'initiated_by_user_id' => $staff->getKey(),
                'user_id' => $staff->getKey(),
            ]);

            return [$created, false];
        } catch (QueryException $e) {
            if ($idempotencyKey === null || ! $this->isIdempotencyKeyUniqueViolation($e)) {
                throw $e;
            }

            $existing = Refund::query()
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                throw $e;
            }

            $this->assertIdempotencyKeyBelongsToOrder($existing, $lockedOrder);

            if ($existing->status === 'succeeded' || $existing->status === 'pending') {
                return [$existing, true];
            }

            if ($existing->status === 'failed') {
                return [$this->resetFailedRefundForControlledRetry($existing, $staff), false];
            }

            throw $e;
        }
    }

    private function resetFailedRefundForControlledRetry(Refund $refund, User $staff): Refund
    {
        $this->audit->record('refund.retry_from_failed', $refund, $staff, [
            'previous_failure_code' => $refund->failure_code,
            'previous_failure_message' => $refund->failure_message,
        ]);

        $refund->forceFill([
            'status' => 'pending',
            'gateway_payload' => null,
            'gateway_reference' => null,
            'confirmed_at' => null,
            'processed_at' => null,
        ])->save();

        return $refund->fresh();
    }

    private function isIdempotencyKeyUniqueViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = $e->errorInfo[1] ?? null;

        if ($sqlState !== '23000') {
            return false;
        }

        if ($driverCode === 1062 || $driverCode === 19) {
            $message = strtolower($e->getMessage());

            return str_contains($message, 'idempotency_key');
        }

        return false;
    }

    private function isOneSucceededPerOrderUniqueViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = $e->errorInfo[1] ?? null;

        if ($sqlState !== '23000') {
            return false;
        }

        if ($driverCode !== 1062 && $driverCode !== 19) {
            return false;
        }

        $message = strtolower($e->getMessage());

        return str_contains($message, 'refunds_uq_one_succeeded_per_order')
            || str_contains($message, 'succeeded_order_id_guard');
    }
}