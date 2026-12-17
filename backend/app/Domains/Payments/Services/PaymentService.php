<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderService;
use App\Domains\Payments\DataTransferObjects\PaymentResult;
use App\Domains\Payments\Models\Payment;
use App\Domains\Payments\Models\PaymentMethod;
use App\Domains\Payments\Models\PaymentTransaction;
use App\Support\Exceptions\DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly OrderService $orders,
    ) {}

    /**
     * Crée le paiement local puis délègue l'initiation au PSP.
     *
     * @param  array<string, mixed>  $payload
     * @return array{payment: Payment, result: PaymentResult}
     */
    public function initiate(Order $order, string $methodCode, array $payload = []): array
    {
        if (! config('payments.online_checkout_enabled')) {
            throw new DomainException(
                'Le paiement en ligne est temporairement indisponible.',
                503,
                'ONLINE_PAYMENT_DISABLED',
            );
        }

        if ($order->status->isPaid()) {
            throw new DomainException('Cette commande est déjà payée.', 422, 'ORDER_ALREADY_PAID');
        }

        if ($order->status === OrderStatus::CANCELLED) {
            throw new DomainException('Cette commande est annulée.', 422, 'ORDER_CANCELLED');
        }

        $method = PaymentMethod::active()->where('code', $methodCode)->first();

        if ($method === null) {
            throw new DomainException('Moyen de paiement indisponible.', 422, 'PAYMENT_METHOD_UNAVAILABLE');
        }

        $gateway = $this->gateways->gateway($method->gateway);

        if (! $gateway->isConfigured()) {
            throw new DomainException('Moyen de paiement indisponible.', 422, 'PAYMENT_METHOD_UNAVAILABLE');
        }

        $payment = Payment::create([
            'order_id' => $order->getKey(),
            'payment_method_id' => $method->getKey(),
            'gateway' => $gateway->name(),
            'status' => Payment::STATUS_PENDING,
            'amount' => $order->outstandingAmount() > 0 ? $order->outstandingAmount() : $order->grand_total,
            'currency' => $order->currency,
        ]);

        $payment->setRelation('order', $order);

        $result = $gateway->process($payment, $payload);

        $this->recordTransaction($payment, 'authorize', $result);

        if (! $result->success) {
            $payment->forceFill([
                'status' => Payment::STATUS_FAILED,
                'failed_at' => now(),
                'failure_code' => $result->failureCode,
                'failure_message' => $result->message,
            ])->save();

            $this->orders->transitionTo($order, OrderStatus::PAYMENT_FAILED, $result->message);

            throw new DomainException(
                $result->message ?? 'Le paiement a échoué.',
                402,
                $result->failureCode ?? 'PAYMENT_FAILED',
            );
        }

        $payment->forceFill([
            'gateway_reference' => $result->reference,
            'gateway_intent_id' => $result->reference,
            'status' => $result->status,
            'meta' => $result->raw,
        ])->save();

        if ($order->status === OrderStatus::PENDING) {
            $this->orders->transitionTo($order, OrderStatus::PAYMENT_PENDING, 'Paiement initié.');
        }

        return ['payment' => $payment->refresh(), 'result' => $result];
    }

    /**
     * Traite un webhook PSP : vérification de signature puis mise à jour
     * du paiement et de la commande (idempotent).
     */
    public function handleWebhook(string $gatewayName, Request $request): array
    {
        $gateway = $this->gateways->gateway($gatewayName);

        if (! $gateway->verifyWebhook($request)) {
            Log::warning('payments.webhook.invalid_signature', ['gateway' => $gatewayName]);

            throw new DomainException('Signature du webhook invalide.', 400, 'INVALID_WEBHOOK_SIGNATURE');
        }

        $result = $gateway->webhook($request);

        if (! $result->handled || $result->reference === null || $result->reference === '') {
            return ['handled' => false, 'event' => $result->event];
        }

        $payment = Payment::where('gateway', $gateway->name())
            ->where(fn ($q) => $q->where('gateway_reference', $result->reference)
                ->orWhere('gateway_intent_id', $result->reference))
            ->latest('id')
            ->first();

        if ($payment === null) {
            // Référence CMI = numéro de commande.
            $order = Order::where('order_number', $result->reference)->first();
            $payment = $order?->payments()->where('gateway', $gateway->name())->latest('id')->first();
        }

        if ($payment === null) {
            Log::warning('payments.webhook.payment_not_found', [
                'gateway' => $gatewayName,
                'reference' => $result->reference,
            ]);

            return ['handled' => false, 'event' => $result->event];
        }

        if ($this->isProviderRefundWebhookStatus($result->status)) {
            Log::warning('payments.webhook.refund_ignored_pending_refund_ledger', [
                'gateway' => $gatewayName,
                'event' => $result->event,
                'payment_id' => $payment->getKey(),
                'order_id' => $payment->order_id,
            ]);

            return [
                'handled' => false,
                'event' => $result->event,
                'reason' => 'REFUND_WEBHOOK_REQUIRES_REFUND_LEDGER',
            ];
        }

        return DB::transaction(function () use ($payment, $result): array {
            $this->recordTransaction($payment, 'webhook', null, $result->payload);

            // Idempotence : un paiement déjà encaissé n'est pas retraité.
            if ($payment->status === Payment::STATUS_CAPTURED && $result->status === Payment::STATUS_CAPTURED) {
                return ['handled' => true, 'event' => $result->event, 'idempotent' => true];
            }

            $payment->forceFill(array_filter([
                'status' => $result->status,
                'card_brand' => $result->cardBrand,
                'card_last4' => $result->cardLast4,
                'captured_at' => $result->status === Payment::STATUS_CAPTURED ? now() : null,
                'failed_at' => $result->status === Payment::STATUS_FAILED ? now() : null,
            ], fn ($value) => $value !== null))->save();

            $order = $payment->order;

            if ($result->status === Payment::STATUS_CAPTURED) {
                $order->forceFill(['paid_total' => $payment->amount])->save();
                $this->orders->transitionTo($order, OrderStatus::PAID, 'Paiement confirmé par '.$payment->gateway.'.');
            } elseif ($result->status === Payment::STATUS_FAILED) {
                $this->orders->transitionTo($order, OrderStatus::PAYMENT_FAILED, 'Paiement refusé.');
            }

            return ['handled' => true, 'event' => $result->event];
        });
    }

    private function isProviderRefundWebhookStatus(string $status): bool
    {
        return in_array($status, [
            'refunded',
            Payment::STATUS_REFUNDED,
            Payment::STATUS_PARTIALLY_REFUNDED,
        ], true);
    }

    private function recordTransaction(
        Payment $payment,
        string $type,
        ?PaymentResult $result = null,
        array $responsePayload = [],
    ): PaymentTransaction {
        return PaymentTransaction::create([
            'payment_id' => $payment->getKey(),
            'type' => $type,
            'status' => $result === null ? 'succeeded' : ($result->success ? 'succeeded' : 'failed'),
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'gateway_reference' => $result?->reference ?? $payment->gateway_reference,
            // On ne persiste jamais de données de carte brutes.
            'request_payload' => $this->scrub($result?->raw ?? []),
            'response_payload' => $this->scrub($responsePayload),
            'processed_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function scrub(array $payload): array
    {
        $forbidden = ['pan', 'card_number', 'cardnumber', 'cvv', 'cvc', 'cvv2', 'expiry', 'client_secret', 'store_key'];

        array_walk_recursive($payload, function (&$value, $key) use ($forbidden): void {
            if (in_array(strtolower((string) $key), $forbidden, true)) {
                $value = '[redacted]';
            }
        });

        return $payload;
    }
}
