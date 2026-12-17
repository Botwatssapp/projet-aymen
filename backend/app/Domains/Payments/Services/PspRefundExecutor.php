<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Payments\DataTransferObjects\PaymentResult;
use App\Domains\Payments\Models\Payment;
use App\Support\Exceptions\DomainException;

final class PspRefundExecutor
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
    ) {}

    public function supportsVerifiedLiveRefunds(): bool
    {
        return (bool) config('payments.verified_live_refunds', false);
    }

    public function refund(Payment $payment, float $amount, ?string $reason = null): PaymentResult
    {
        $gatewayName = strtolower((string) $payment->gateway);

        if ($gatewayName === 'cmi') {
            throw new DomainException(
                'Remboursement CMI hors périmètre V1.',
                422,
                'CMI_REFUND_NOT_SUPPORTED_V1',
            );
        }

        if (! in_array($gatewayName, ['stripe', 'paypal'], true)) {
            return PaymentResult::failed('Passerelle PSP non prise en charge pour le remboursement.', 'PSP_UNSUPPORTED');
        }

        if (! $this->supportsVerifiedLiveRefunds()) {
            return PaymentResult::failed(
                'Remboursements PSP désactivés jusqu’à validation technique.',
                'PSP_REFUND_NOT_VERIFIED',
            );
        }

        $gateway = $this->gateways->gateway($gatewayName);

        $result = $gateway->refund($payment, $amount, $reason);

        if ($result->simulated) {
            return PaymentResult::failed(
                'Réponse PSP simulée refusée.',
                'PSP_REFUND_SIMULATED_REJECTED',
            );
        }

        if (! $result->success) {
            return $result;
        }

        return $result;
    }
}