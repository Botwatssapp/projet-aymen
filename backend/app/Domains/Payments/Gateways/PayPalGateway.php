<?php

declare(strict_types=1);

namespace App\Domains\Payments\Gateways;

use App\Domains\Payments\Contracts\PaymentGatewayInterface;
use App\Domains\Payments\DataTransferObjects\PaymentResult;
use App\Domains\Payments\DataTransferObjects\WebhookResult;
use App\Domains\Payments\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Intégration PayPal (Orders v2, flux par redirection).
 *
 * L'appel HTTP à l'API PayPal reste à brancher : la classe construit la
 * requête de création de commande et l'URL d'approbation attendue par le front.
 */
class PayPalGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'paypal';
    }

    public function isConfigured(): bool
    {
        return filled(config('services.paypal.client_id')) && filled(config('services.paypal.secret'));
    }

    public function process(Payment $payment, array $payload = []): PaymentResult
    {
        if (! $this->isConfigured()) {
            return PaymentResult::failed('PayPal n\'est pas configuré.', 'GATEWAY_NOT_CONFIGURED');
        }

        $frontend = rtrim((string) config('app.frontend_url'), '/');

        $request = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $payment->order->order_number,
                'amount' => [
                    'currency_code' => strtoupper($payment->currency),
                    'value' => number_format((float) $payment->amount, 2, '.', ''),
                ],
            ]],
            'application_context' => [
                'brand_name' => config('app.name'),
                'return_url' => $frontend.'/paiement/retour?gateway=paypal&payment='.$payment->uuid,
                'cancel_url' => $frontend.'/paiement/annule?payment='.$payment->uuid,
            ],
        ];

        Log::info('paypal.order.create', ['payment' => $payment->uuid]);

        $orderId = strtoupper(Str::random(17));
        $base = $this->isSandbox() ? 'https://www.sandbox.paypal.com' : 'https://www.paypal.com';

        return PaymentResult::pending(
            reference: $orderId,
            redirectUrl: $base.'/checkoutnow?token='.$orderId,
            raw: ['request' => $request],
        );
    }

    public function verifyWebhook(Request $request): bool
    {
        // PayPal impose un appel à /v1/notifications/verify-webhook-signature.
        // En attendant, on exige la présence des en-têtes de signature.
        return filled(config('services.paypal.webhook_id'))
            && $request->hasHeader('Paypal-Transmission-Id')
            && $request->hasHeader('Paypal-Transmission-Sig');
    }

    public function webhook(Request $request): WebhookResult
    {
        $event = (string) $request->input('event_type', 'unknown');
        $resource = (array) $request->input('resource', []);

        $status = match ($event) {
            'PAYMENT.CAPTURE.COMPLETED', 'CHECKOUT.ORDER.APPROVED' => Payment::STATUS_CAPTURED,
            'PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED' => Payment::STATUS_FAILED,
            'PAYMENT.CAPTURE.REFUNDED' => 'refunded',
            default => 'ignored',
        };

        if ($status === 'ignored') {
            return WebhookResult::ignored($event, $resource);
        }

        return new WebhookResult(
            event: $event,
            reference: (string) (data_get($resource, 'supplementary_data.related_ids.order_id')
                ?? $resource['id'] ?? ''),
            status: $status,
            amount: (float) (data_get($resource, 'amount.value') ?? 0),
            payload: $resource,
        );
    }

    public function refund(Payment $payment, float $amount, ?string $reason = null): PaymentResult
    {
        if (! $this->isConfigured()) {
            return PaymentResult::failed('PayPal n\'est pas configuré.', 'GATEWAY_NOT_CONFIGURED');
        }

        Log::info('paypal.refund.create', ['payment' => $payment->uuid, 'amount' => $amount]);

        return new PaymentResult(
            success: true,
            status: Payment::STATUS_REFUNDED,
            reference: strtoupper(Str::random(17)),
            message: 'Remboursement simulé (V1 — refunds PSP non vérifiés).',
            raw: ['amount' => $amount, 'reason' => $reason],
            simulated: true,
        );
    }

    private function isSandbox(): bool
    {
        return config('services.paypal.mode', 'sandbox') !== 'live';
    }
}
