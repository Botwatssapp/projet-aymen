<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Catalog\Models\Product;
use App\Domains\Users\Models\User;
use Tests\TestCase;

final class AdminCatalogCrudTest extends TestCase
{
    public function test_admin_can_create_and_update_product(): void
    {
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        $created = $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'name' => 'Huile test admin CRUD',
                'price' => 199.5,
                'is_published' => false,
            ])
            ->assertCreated()
            ->json('data');

        $uuid = $created['id'];

        $this->actingAs($staff, 'sanctum')
            ->patchJson('/api/v1/admin/products/'.$uuid, [
                'name' => 'Huile test admin CRUD v2',
                'is_published' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Huile test admin CRUD v2');

        $this->assertTrue(
            Product::query()->where('uuid', $uuid)->where('is_published', true)->exists(),
        );
    }
}