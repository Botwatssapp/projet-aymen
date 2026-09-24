<?php

declare(strict_types=1);

namespace App\Domains\Payments\Gateways;

use App\Domains\Payments\Contracts\PaymentGatewayInterface;
use App\Domains\Payments\DataTransferObjects\PaymentResult;
use App\Domains\Payments\DataTransferObjects\WebhookResult;
use App\Domains\Payments\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Intégration CMI (Centre Monétique Interbancaire, Maroc).
 *
 * CMI fonctionne par POST de formulaire vers sa page de paiement avec un hash
 * SHA-512 des champs triés. Les cartes sont saisies chez CMI : le backend ne
 * voit jamais de PAN.
 */
class CMIGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'cmi';
    }

    public function isConfigured(): bool
    {
        return filled(config('services.cmi.client_id')) && filled(config('services.cmi.store_key'));
    }

    public function process(Payment $payment, array $payload = []): PaymentResult
    {
        if (! $this->isConfigured()) {
            return PaymentResult::failed('CMI n\'est pas configuré.', 'GATEWAY_NOT_CONFIGURED');
        }

        $frontend = rtrim((string) config('app.frontend_url'), '/');
        $order = $payment->order;

        $fields = [
            'clientid' => (string) config('services.cmi.client_id'),
            'storetype' => '3D_PAY_HOSTING',
            'trantype' => 'PreAuth',
            'amount' => number_format((float) $payment->amount, 2, '.', ''),
            'currency' => $this->currencyCode($payment->currency),
            'oid' => $order->order_number,
            'okUrl' => $frontend.'/paiement/retour?gateway=cmi&payment='.$payment->uuid,
            'failUrl' => $frontend.'/paiement/echec?payment='.$payment->uuid,
            'callbackUrl' => rtrim((string) config('app.url'), '/').'/api/v1/payments/webhook/cmi',
            'lang' => 'fr',
            'rnd' => (string) microtime(true),
            'encoding' => 'UTF-8',
            'email' => (string) $order->customer_email,
            'hashAlgorithm' => 'ver3',
        ];

        $fields['hash'] = $this->hash($fields);

        Log::info('cmi.payment.initiate', ['payment' => $payment->uuid, 'oid' => $fields['oid']]);

        return PaymentResult::pending(
            reference: $order->order_number,
            redirectUrl: (string) config('services.cmi.gateway_url'),
            raw: [
                // Le front doit poster ces champs en formulaire vers redirect_url.
                'form_method' => 'POST',
                'form_fields' => $fields,
            ],
        );
    }

    public function verifyWebhook(Request $request): bool
    {
        $provided = (string) $request->input('HASH', $request->input('hash', ''));

        if ($provided === '' || ! $this->isConfigured()) {
            return false;
        }

        $fields = collect($request->all())
            ->reject(fn ($value, string $key) => in_array(strtolower($key), ['hash', 'encoding'], true))
            ->all();

        return hash_equals($this->hash($fields), $provided);
    }

    public function webhook(Request $request): WebhookResult
    {
        $procReturnCode = (string) $request->input('ProcReturnCode', '');
        $responseCode = strtolower((string) $request->input('Response', ''));

        $status = match (true) {
            $procReturnCode === '00' || $responseCode === 'approved' => Payment::STATUS_CAPTURED,
            $responseCode === 'declined' || $responseCode === 'error' => Payment::STATUS_FAILED,
            default => 'ignored',
        };

        if ($status === 'ignored') {
            return WebhookResult::ignored('cmi.callback', $request->all());
        }

        return new WebhookResult(
            event: 'cmi.callback',
            reference: (string) $request->input('oid', ''),
            status: $status,
            amount: (float) $request->input('amount', 0),
            cardLast4: $this->last4($request->input('MaskedPan')),
            payload: $request->except(['hash', 'HASH']),
        );
    }

    public function refund(Payment $payment, float $amount, ?string $reason = null): PaymentResult
    {
        if (! $this->isConfigured()) {
            return PaymentResult::failed('CMI n\'est pas configuré.', 'GATEWAY_NOT_CONFIGURED');
        }

        Log::info('cmi.refund.create', ['payment' => $payment->uuid, 'amount' => $amount, 'reason' => $reason]);

        return PaymentResult::captured((string) $payment->gateway_reference, ['amount' => $amount]);
    }

    /**
     * Hash CMI ver3 : champs triés par clé, concaténés avec « | », puis SHA-512
     * encodé en base64. Les « | » présents dans les valeurs sont échappés.
     *
     * @param  array<string, mixed>  $fields
     */
    private function hash(array $fields): string
    {
        ksort($fields, SORT_STRING | SORT_FLAG_CASE);

        $parts = array_map(
            fn ($value): string => str_replace(['\\', '|'], ['\\\\', '\\|'], (string) $value),
            $fields,
        );

        $parts[] = str_replace(
            ['\\', '|'],
            ['\\\\', '\\|'],
            (string) config('services.cmi.store_key'),
        );

        return base64_encode(hash('sha512', implode('|', $parts), true));
    }

    private function currencyCode(string $currency): string
    {
        // Codes ISO 4217 numériques attendus par CMI.
        return match (strtoupper($currency)) {
            'MAD' => '504',
            'EUR' => '978',
            'USD' => '840',
            default => '504',
        };
    }

    private function last4(mixed $maskedPan): ?string
    {
        if (! is_string($maskedPan) || $maskedPan === '') {
            return null;
        }

        return substr(preg_replace('/\D/', '', $maskedPan) ?? '', -4) ?: null;
    }
}
