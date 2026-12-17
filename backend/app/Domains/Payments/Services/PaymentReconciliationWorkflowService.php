<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Returns\Models\ReturnRefundAuditLog;
use App\Domains\Returns\Services\ReturnRefundAuditLogger;
use App\Domains\Users\Models\User;
use App\Support\Exceptions\DomainException;

final class PaymentReconciliationWorkflowService
{
    public function __construct(
        private readonly ReturnRefundAuditLogger $audit,
        private readonly OrderFinancialReconciliationService $reconciliation,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function propose(Order $order, User $staff, array $payload): ReturnRefundAuditLog
    {
        if ($this->reconciliation->isReconciled($order)) {
            throw new DomainException(
                'Aucune réconciliation requise : agrégats déjà cohérents.',
                422,
                'RECONCILIATION_NOT_REQUIRED',
            );
        }

        if ($this->hasOpenProposal($order)) {
            throw new DomainException(
                'Un dossier de réconciliation est déjà ouvert pour cette commande.',
                422,
                'RECONCILIATION_DOSSIER_ALREADY_OPEN',
            );
        }

        $payload = $this->enrichSnapshot($order, $payload);

        return $this->audit->record('payment.reconciliation_proposed', $order, $staff, $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function approve(Order $order, User $staff, array $payload): ReturnRefundAuditLog
    {
        $proposal = $this->latestProposal($order);

        if ($proposal === null) {
            throw new DomainException(
                'Aucune proposition de réconciliation à approuver.',
                422,
                'RECONCILIATION_PROPOSAL_MISSING',
            );
        }

        if ((int) $proposal->actor_id === (int) $staff->getKey()) {
            throw new DomainException(
                'Le second validateur doit être un membre du staff distinct.',
                422,
                'RECONCILIATION_SAME_REVIEWER_FORBIDDEN',
            );
        }

        if ($this->hasApprovalAfter($proposal)) {
            throw new DomainException(
                'Ce dossier de réconciliation est déjà approuvé.',
                422,
                'RECONCILIATION_ALREADY_APPROVED',
            );
        }

        $payload = $this->enrichSnapshot($order, $payload);

        return $this->audit->record('payment.reconciliation_approved', $order, $staff, $payload);
    }

    public function isReconciliationDossierApproved(Order $order): bool
    {
        if ($this->reconciliation->isReconciled($order)) {
            return true;
        }

        $proposal = $this->latestProposal($order);
        if ($proposal === null) {
            return false;
        }

        return $this->hasApprovalAfter($proposal);
    }

    private function hasOpenProposal(Order $order): bool
    {
        $proposal = $this->latestProposal($order);

        if ($proposal === null) {
            return false;
        }

        return ! $this->hasApprovalAfter($proposal);
    }

    private function hasApprovalAfter(ReturnRefundAuditLog $proposal): bool
    {
        return ReturnRefundAuditLog::query()
            ->where('auditable_type', $proposal->auditable_type)
            ->where('auditable_id', $proposal->auditable_id)
            ->where('action', 'payment.reconciliation_approved')
            ->where('occurred_at', '>=', $proposal->occurred_at)
            ->exists();
    }

    private function latestProposal(Order $order): ?ReturnRefundAuditLog
    {
        return ReturnRefundAuditLog::query()
            ->where('auditable_type', $order->getMorphClass())
            ->where('auditable_id', $order->getKey())
            ->where('action', 'payment.reconciliation_proposed')
            ->orderByDesc('occurred_at')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function enrichSnapshot(Order $order, array $payload): array
    {
        return array_merge([
            'paid_total_before' => $this->reconciliation->paidTotalMinor($order),
            'capture_sum_before' => $this->reconciliation->openCapturedMinor($order),
            'order_id' => $order->getKey(),
            'order_number' => $order->order_number,
        ], $payload);
    }
}