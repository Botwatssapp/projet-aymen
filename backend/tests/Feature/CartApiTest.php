<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class CartApiTest extends TestCase
{
    public function test_guest_can_create_cart_and_add_product(): void
    {
        $this->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('success', true);

        $response = $this->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 1,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.items_count', 1);
    }

    public function test_show_cart_returns_totals(): void
    {
        $this->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 2,
        ]);

        $this->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'totals' => [
                        'subtotal',
                        'grand_total',
                    ],
                ],
            ]);
    }
}
