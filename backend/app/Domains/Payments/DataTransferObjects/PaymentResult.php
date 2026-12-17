<?php

declare(strict_types=1);

namespace App\Domains\Payments\DataTransferObjects;

use App\Domains\Payments\Models\Payment;

final readonly class PaymentResult
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public bool $success,
        public string $status,
        public ?string $reference = null,
        public ?string $redirectUrl = null,
        public ?string $clientSecret = null,
        public ?string $message = null,
        public ?string $failureCode = null,
        public array $raw = [],
        public bool $simulated = false,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function pending(
        string $reference,
        ?string $redirectUrl = null,
        ?string $clientSecret = null,
        array $raw = [],
    ): self {
        return new self(
            success: true,
            status: Payment::STATUS_PENDING,
            reference: $reference,
            redirectUrl: $redirectUrl,
            clientSecret: $clientSecret,
            message: 'Paiement initié, en attente de confirmation.',
            raw: $raw,
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function captured(string $reference, array $raw = []): self
    {
        return new self(
            success: true,
            status: Payment::STATUS_CAPTURED,
            reference: $reference,
            message: 'Paiement encaissé.',
            raw: $raw,
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function failed(string $message, ?string $code = null, array $raw = []): self
    {
        return new self(
            success: false,
            status: Payment::STATUS_FAILED,
            message: $message,
            failureCode: $code,
            raw: $raw,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'status' => $this->status,
            'reference' => $this->reference,
            'redirect_url' => $this->redirectUrl,
            'client_secret' => $this->clientSecret,
            'message' => $this->message,
            'failure_code' => $this->failureCode,
        ];
    }
}
