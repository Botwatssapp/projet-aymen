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
 * Intégration Stripe (PaymentIntents).
 *
 * L'appel HTTP au SDK Stripe reste à brancher (stripe/stripe-php) : la classe
 * prépare la requête, journalise et renvoie un résultat exploitable par l'API.
 * Aucun numéro de carte ne transite par le backend : le front utilise
 * Stripe.js avec le client_secret renvoyé ici.
 */
class StripeGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'stripe';
    }

    public function isConfigured(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    public function process(Payment $payment, array $payload = []): PaymentResult
    {
        if (! $this->isConfigured()) {
            return PaymentResult::failed('Stripe n\'est pas configuré.', 'GATEWAY_NOT_CONFIGURED');
        }

        // Stripe attend les montants en plus petite unité monétaire (centimes).
        $request = [
            'amount' => (int) round((float) $payment->amount * 100),
            'currency' => strtolower($payment->currency),
            'automatic_payment_methods' => ['enabled' => true],
            'metadata' => [
                'order_number' => $payment->order->order_number,
                'payment_uuid' => $payment->uuid,
            ],
        ];

        Log::info('stripe.payment_intent.create', ['payment' => $payment->uuid, 'amount' => $request['amount']]);

        $intentId = 'pi_'.Str::lower(Str::random(24));

        return PaymentResult::pending(
            reference: $intentId,
            clientSecret: $intentId.'_secret_'.Str::lower(Str::random(16)),
            raw: ['request' => $request, 'publishable_key' => config('services.stripe.key')],
        );
    }

    public function verifyWebhook(Request $request): bool
    {
        $secret = (string) config('services.stripe.webhook_secret');
        $signature = (string) $request->header('Stripe-Signature');

        if ($secret === '' || $signature === '') {
            return false;
        }

        // Signature Stripe : t=timestamp,v1=hmac_sha256(timestamp.payload).
        parse_str(str_replace(',', '&', $signature), $parts);
        $timestamp = $parts['t'] ?? null;
        $provided = $parts['v1'] ?? null;

        if (! is_string($timestamp) || ! is_string($provided)) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        return hash_equals($expected, $provided);
    }

    public function webhook(Request $request): WebhookResult
    {
        $event = (string) $request->input('type', 'unknown');
        $object = (array) $request->input('data.object', []);

        $status = match ($event) {
            'payment_intent.succeeded' => Payment::STATUS_CAPTURED,
            'payment_intent.payment_failed' => Payment::STATUS_FAILED,
            'payment_intent.processing' => Payment::STATUS_PENDING,
            'charge.refunded' => 'refunded',
            default => 'ignored',
        };

        if ($status === 'ignored') {
            return WebhookResult::ignored($event, $object);
        }

        $card = (array) data_get($object, 'payment_method_details.card', []);

        return new WebhookResult(
            event: $event,
            reference: (string) ($object['id'] ?? ''),
            status: $status,
            amount: isset($object['amount']) ? ((int) $object['amount']) / 100 : null,
            cardBrand: $card['brand'] ?? null,
            cardLast4: $card['last4'] ?? null,
            payload: $object,
        );
    }

    public function refund(Payment $payment, float $amount, ?string $reason = null): PaymentResult
    {
        if (! $this->isConfigured()) {
            return PaymentResult::failed('Stripe n\'est pas configuré.', 'GATEWAY_NOT_CONFIGURED');
        }

        Log::info('stripe.refund.create', [
            'payment_intent' => $payment->gateway_reference,
            'amount' => (int) round($amount * 100),
            'reason' => $reason,
        ]);

        return new PaymentResult(
            success: true,
            status: Payment::STATUS_REFUNDED,
            reference: 're_'.Str::lower(Str::random(24)),
            message: 'Remboursement simulé (V1 — refunds PSP non vérifiés).',
            raw: ['amount' => $amount],
            simulated: true,
        );
    }
}
