<?php

declare(strict_types=1);

namespace App\Domains\Payments\Contracts;

use App\Domains\Payments\DataTransferObjects\PaymentResult;
use App\Domains\Payments\DataTransferObjects\WebhookResult;
use App\Domains\Payments\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    /** Identifiant court de la passerelle (stripe, paypal, cmi...). */
    public function name(): string;

    public function isConfigured(): bool;

    /**
     * Initie le paiement côté PSP. Aucune donnée de carte ne transite ici :
     * la saisie se fait côté PSP (redirection ou SDK JS).
     *
     * @param  array<string, mixed>  $payload
     */
    public function process(Payment $payment, array $payload = []): PaymentResult;

    /** Vérifie l'authenticité d'un webhook (signature / hash). */
    public function verifyWebhook(Request $request): bool;

    public function webhook(Request $request): WebhookResult;

    public function refund(Payment $payment, float $amount, ?string $reason = null): PaymentResult;
}
