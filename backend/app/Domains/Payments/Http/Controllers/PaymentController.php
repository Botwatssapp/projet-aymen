<?php

declare(strict_types=1);

namespace App\Domains\Payments\Http\Controllers;

use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Http\Requests\InitiatePaymentRequest;
use App\Domains\Payments\Http\Resources\PaymentMethodResource;
use App\Domains\Payments\Models\PaymentMethod;
use App\Domains\Payments\Services\PaymentGatewayManager;
use App\Domains\Payments\Services\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly PaymentGatewayManager $gateways,
    ) {}

    public function methods(): JsonResponse
    {
        if (! config('payments.online_checkout_enabled')) {
            return ApiResponse::success([]);
        }

        $configuredGateways = $this->gateways->available();

        $methods = PaymentMethod::active()
            ->orderBy('position')
            ->get()
            ->filter(fn (PaymentMethod $method): bool => in_array(strtolower((string) $method->gateway), $configuredGateways, true))
            ->values();

        return ApiResponse::success(PaymentMethodResource::collection($methods));
    }

    public function initiate(InitiatePaymentRequest $request, string $uuid): JsonResponse
    {
        $order = Order::where('uuid', $uuid)->firstOrFail();

        abort_unless($request->user()->can('view', $order), 403, 'Cette commande ne vous appartient pas.');

        ['payment' => $payment, 'result' => $result] = $this->payments->initiate(
            $order,
            $request->string('method')->toString(),
            $request->input('payload', []),
        );

        return ApiResponse::created([
            'payment_id' => $payment->uuid,
            'gateway' => $payment->gateway,
            'status' => $payment->status,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
            'redirect_url' => $result->redirectUrl,
            'client_secret' => $result->clientSecret,
            // Champs de formulaire à poster (CMI notamment).
            'form' => $result->raw['form_fields'] ?? null,
        ], 'Paiement initié.');
    }

    /**
     * Endpoint appelé par le PSP : pas d'authentification utilisateur,
     * la légitimité est établie par la signature du webhook.
     */
    public function webhook(Request $request, string $gateway): JsonResponse
    {
        $outcome = $this->payments->handleWebhook($gateway, $request);

        return ApiResponse::success($outcome, 'Webhook traité.');
    }
}
