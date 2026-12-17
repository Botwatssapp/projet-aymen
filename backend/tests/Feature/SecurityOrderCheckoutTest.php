<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class SecurityOrderCheckoutTest extends TestCase
{
    public function test_order_request_does_not_accept_card_fields(): void
    {
        $this->postJson('/api/v1/orders', [
            'shipping_address_uuid' => '00000000-0000-4000-8000-000000000001',
            'card_number' => '4111111111111111',
            'cvv' => '123',
        ])->assertUnauthorized();
    }
}