<?php

declare(strict_types=1);

namespace App\Domains\Payments\DataTransferObjects;

final readonly class WebhookResult
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $event,
        public ?string $reference,
        public string $status,
        public ?float $amount = null,
        public ?string $cardBrand = null,
        public ?string $cardLast4 = null,
        public array $payload = [],
        public bool $handled = true,
    ) {}

    public static function ignored(string $event, array $payload = []): self
    {
        return new self(
            event: $event,
            reference: null,
            status: 'ignored',
            payload: $payload,
            handled: false,
        );
    }
}
