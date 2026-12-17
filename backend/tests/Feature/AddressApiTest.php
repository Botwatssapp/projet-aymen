<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Users\Models\Address;
use App\Domains\Users\Models\User;
use Tests\TestCase;

class AddressApiTest extends TestCase
{
    private function registerToken(string $email = 'addr@example.com'): string
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => $email,
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        return (string) $response->json('data.token');
    }

    private function addressPayload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Maison',
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'phone' => '+212600000000',
            'line1' => '12 Rue des Orangers',
            'line2' => 'Appartement 3',
            'city' => 'Marrakech',
            'region' => 'Marrakech-Safi',
            'postal_code' => '40000',
            'country_code' => 'MA',
            'type' => 'shipping',
            'is_default' => false,
        ], $overrides);
    }

    public function test_guest_cannot_list_addresses(): void
    {
        $this->getJson('/api/v1/account/addresses')->assertUnauthorized();
    }

    public function test_authenticated_user_can_list_addresses(): void
    {
        $token = $this->registerToken();

        $this->withToken($token)
            ->postJson('/api/v1/account/addresses', $this->addressPayload())
            ->assertCreated();

        $this->withToken($token)
            ->getJson('/api/v1/account/addresses')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data');
    }

    public function test_user_can_create_update_and_delete_address(): void
    {
        $token = $this->registerToken('addr-crud@example.com');

        $create = $this->withToken($token)
            ->postJson('/api/v1/account/addresses', $this->addressPayload())
            ->assertCreated();

        $uuid = $create->json('data.id');

        $this->withToken($token)
            ->patchJson("/api/v1/account/addresses/{$uuid}", [
                'city' => 'Casablanca',
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'line1' => '12 Rue des Orangers',
                'country_code' => 'MA',
            ])
            ->assertOk()
            ->assertJsonPath('data.city', 'Casablanca');

        $this->withToken($token)
            ->deleteJson("/api/v1/account/addresses/{$uuid}")
            ->assertOk();

        $this->withToken($token)
            ->getJson('/api/v1/account/addresses')
            ->assertJsonCount(0, 'data');
    }

    public function test_only_one_default_address_per_user(): void
    {
        $token = $this->registerToken('addr-default@example.com');

        $first = $this->withToken($token)
            ->postJson('/api/v1/account/addresses', $this->addressPayload(['label' => 'A', 'is_default' => true]))
            ->assertCreated();

        $second = $this->withToken($token)
            ->postJson('/api/v1/account/addresses', $this->addressPayload([
                'label' => 'B',
                'line1' => '45 Avenue Mohamed V',
                'is_default' => true,
            ]))
            ->assertCreated();

        $firstUuid = $first->json('data.id');
        $secondUuid = $second->json('data.id');

        $this->withToken($token)
            ->getJson('/api/v1/account/addresses')
            ->assertOk();

        $this->assertFalse(
            Address::query()->where('uuid', $firstUuid)->value('is_default'),
        );
        $this->assertTrue(
            Address::query()->where('uuid', $secondUuid)->value('is_default'),
        );
    }

    public function test_make_default_endpoint_switches_default(): void
    {
        $token = $this->registerToken('addr-switch@example.com');

        $firstUuid = $this->withToken($token)
            ->postJson('/api/v1/account/addresses', $this->addressPayload(['label' => 'A']))
            ->json('data.id');

        $secondUuid = $this->withToken($token)
            ->postJson('/api/v1/account/addresses', $this->addressPayload([
                'label' => 'B',
                'line1' => '2 Place Jemaa el-Fna',
            ]))
            ->json('data.id');

        $this->withToken($token)
            ->patchJson("/api/v1/account/addresses/{$firstUuid}/default")
            ->assertOk()
            ->assertJsonPath('data.is_default', true);

        $this->assertTrue(Address::query()->where('uuid', $firstUuid)->value('is_default'));
        $this->assertFalse(Address::query()->where('uuid', $secondUuid)->value('is_default'));
    }

    public function test_default_address_endpoint_returns_default(): void
    {
        $token = $this->registerToken('addr-endpoint@example.com');

        $uuid = $this->withToken($token)
            ->postJson('/api/v1/account/addresses', $this->addressPayload(['is_default' => true]))
            ->json('data.id');

        $this->withToken($token)
            ->getJson('/api/v1/account/addresses/default')
            ->assertOk()
            ->assertJsonPath('data.id', $uuid);
    }

    public function test_user_cannot_access_another_users_address(): void
    {
        $tokenA = $this->registerToken('addr-a@example.com');
        $tokenB = $this->registerToken('addr-b@example.com');

        $this->assertNotSame($tokenA, $tokenB);

        $uuid = $this->withToken($tokenA)
            ->postJson('/api/v1/account/addresses', $this->addressPayload())
            ->json('data.id');

        $userB = User::query()->where('email', 'addr-b@example.com')->firstOrFail();

        $this->actingAs($userB, 'sanctum')
            ->patchJson("/api/v1/account/addresses/{$uuid}", [
                'city' => 'Hack',
                'first_name' => 'X',
                'last_name' => 'Y',
                'line1' => '1',
                'country_code' => 'MA',
            ])
            ->assertForbidden();

        $this->actingAs($userB, 'sanctum')
            ->deleteJson("/api/v1/account/addresses/{$uuid}")
            ->assertForbidden();

        $this->assertSame(
            'Marrakech',
            Address::query()->where('uuid', $uuid)->value('city'),
        );
    }

    public function test_validation_errors_on_invalid_input(): void
    {
        $token = $this->registerToken('addr-validation@example.com');

        $this->withToken($token)
            ->postJson('/api/v1/account/addresses', [
                'first_name' => '',
                'line1' => '',
                'country_code' => 'MAR',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors']);
    }

    public function test_deleting_default_promotes_another_address(): void
    {
        $token = $this->registerToken('addr-delete-default@example.com');

        $defaultUuid = $this->withToken($token)
            ->postJson('/api/v1/account/addresses', $this->addressPayload(['label' => 'Default']))
            ->json('data.id');

        $otherUuid = $this->withToken($token)
            ->postJson('/api/v1/account/addresses', $this->addressPayload([
                'label' => 'Autre',
                'line1' => 'Boulevard Zerktouni',
                'is_default' => false,
            ]))
            ->json('data.id');

        $this->withToken($token)
            ->patchJson("/api/v1/account/addresses/{$otherUuid}/default")
            ->assertOk();

        $this->withToken($token)
            ->deleteJson("/api/v1/account/addresses/{$otherUuid}")
            ->assertOk();

        $this->assertTrue(Address::query()->where('uuid', $defaultUuid)->value('is_default'));
    }
}