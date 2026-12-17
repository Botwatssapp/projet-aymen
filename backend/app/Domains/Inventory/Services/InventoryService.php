<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Services;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductVariant;
use App\Domains\Inventory\Models\Inventory;
use App\Domains\Inventory\Models\StockMovement;
use App\Support\Exceptions\DomainException;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function inventoryFor(ProductVariant $variant): Inventory
    {
        return Inventory::firstOrCreate(
            ['product_variant_id' => $variant->getKey()],
            ['quantity' => $variant->stock, 'reserved' => 0],
        );
    }

    public function available(ProductVariant $variant): int
    {
        return $this->inventoryFor($variant)->available();
    }

    /**
     * Vérifie qu'une quantité est vendable, sinon lève une erreur métier.
     */
    public function assertCanFulfill(ProductVariant $variant, int $quantity): void
    {
        $inventory = $this->inventoryFor($variant);

        if (! $inventory->canFulfill($quantity)) {
            throw new DomainException(
                sprintf('Stock insuffisant pour « %s » (%d disponible).', $variant->label(), $inventory->available()),
                422,
                'INSUFFICIENT_STOCK',
                ['quantity' => ['Quantité demandée supérieure au stock disponible.']],
            );
        }
    }

    /**
     * Réserve du stock (panier validé / commande en attente de paiement).
     */
    public function reserve(ProductVariant $variant, int $quantity, string $referenceType, ?int $referenceId = null): void
    {
        DB::transaction(function () use ($variant, $quantity, $referenceType, $referenceId): void {
            $inventory = $this->lockedInventory($variant);

            if (! $inventory->canFulfill($quantity)) {
                throw new DomainException(
                    sprintf('Stock insuffisant pour « %s ».', $variant->label()),
                    422,
                    'INSUFFICIENT_STOCK',
                );
            }

            $inventory->increment('reserved', $quantity);

            $this->log($variant, StockMovement::TYPE_RESERVATION, -$quantity, $inventory->fresh(), $referenceType, $referenceId);
        });
    }

    /**
     * Libération agrégat legacy — ne pas utiliser pour les commandes (préférer releaseForOrderReference).
     */
    public function release(ProductVariant $variant, int $quantity, string $referenceType, ?int $referenceId = null): void
    {
        DB::transaction(function () use ($variant, $quantity, $referenceType, $referenceId): void {
            $inventory = $this->lockedInventory($variant);
            $inventory->decrement('reserved', min($quantity, $inventory->reserved));

            $this->log($variant, StockMovement::TYPE_RELEASE, $quantity, $inventory->fresh(), $referenceType, $referenceId);
        });
    }

    /**
     * Quota encore libérable pour une commande × variante (journal stock_movements).
     * Réservations − libérations − sorties définitives (commit / type out).
     */
    public function reservedOutstandingForOrderVariant(
        int $orderId,
        int $productVariantId,
        string $referenceType,
    ): int {
        $base = fn () => StockMovement::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $orderId)
            ->where('product_variant_id', $productVariantId);

        $reserved = (int) (clone $base())
            ->where('type', StockMovement::TYPE_RESERVATION)
            ->sum(DB::raw('ABS(quantity)'));

        $released = (int) (clone $base())
            ->where('type', StockMovement::TYPE_RELEASE)
            ->sum('quantity');

        $consumed = (int) (clone $base())
            ->where('type', StockMovement::TYPE_OUT)
            ->sum(DB::raw('ABS(quantity)'));

        return max(0, $reserved - $released - $consumed);
    }

    /**
     * Libère au plus le quota restant de la commande (idempotent). Retourne le delta effectif.
     * À appeler depuis une transaction englobante ; verrouille l'inventaire de la variante.
     */
    public function releaseForOrderReference(
        ProductVariant $variant,
        int $requestedQuantity,
        string $referenceType,
        int $referenceId,
    ): int {
        $inventory = $this->lockedInventory($variant);

        $outstanding = $this->reservedOutstandingForOrderVariant($referenceId, $variant->getKey(), $referenceType);

        $delta = min($requestedQuantity, $outstanding);

        if ($delta <= 0) {
            return 0;
        }

        $inventory->decrement('reserved', $delta);

        $this->log(
            $variant,
            StockMovement::TYPE_RELEASE,
            $delta,
            $inventory->fresh(),
            $referenceType,
            $referenceId,
        );

        return $delta;
    }

    /**
     * Sortie définitive : la réservation devient une décrémentation réelle.
     */
    public function commit(ProductVariant $variant, int $quantity, string $referenceType, ?int $referenceId = null): void
    {
        DB::transaction(function () use ($variant, $quantity, $referenceType, $referenceId): void {
            $inventory = $this->lockedInventory($variant);

            $inventory->decrement('quantity', $quantity);
            $inventory->decrement('reserved', min($quantity, $inventory->reserved));

            $fresh = $inventory->fresh();
            $this->syncVariantStock($variant, $fresh);
            $this->log($variant, StockMovement::TYPE_OUT, -$quantity, $fresh, $referenceType, $referenceId);
        });
    }

    public function adjust(ProductVariant $variant, int $delta, ?string $reason = null, ?int $userId = null): Inventory
    {
        return DB::transaction(function () use ($variant, $delta, $reason, $userId): Inventory {
            $inventory = $this->lockedInventory($variant);
            $nextQuantity = (int) $inventory->quantity + $delta;
            if ($nextQuantity < 0) {
                throw new \App\Support\Exceptions\DomainException(
                    'Ajustement refusé : le stock physique ne peut pas devenir négatif.',
                    422,
                    'INVENTORY_NEGATIVE_QUANTITY',
                );
            }
            $inventory->increment('quantity', $delta);

            $fresh = $inventory->fresh();
            $this->syncVariantStock($variant, $fresh);
            $this->log($variant, StockMovement::TYPE_ADJUSTMENT, $delta, $fresh, 'manual', null, $reason, $userId);

            return $fresh;
        });
    }

    private function lockedInventory(ProductVariant $variant): Inventory
    {
        $inventory = $this->inventoryFor($variant);

        // Verrou pessimiste : SQLite l'ignore, MySQL/PostgreSQL l'appliquent.
        return Inventory::whereKey($inventory->getKey())->lockForUpdate()->firstOrFail();
    }

    private function syncVariantStock(ProductVariant $variant, Inventory $inventory): void
    {
        $variant->forceFill(['stock' => $inventory->quantity])->save();

        $product = $variant->product;

        if ($product instanceof Product) {
            $totalAvailable = (int) Inventory::whereIn(
                'product_variant_id',
                $product->variants()->pluck('id')
            )->sum(DB::raw('quantity - reserved'));

            $product->forceFill([
                'stock_status' => $totalAvailable > 0 ? Product::STOCK_IN : Product::STOCK_OUT,
            ])->save();
        }
    }

    private function log(
        ProductVariant $variant,
        string $type,
        int $quantity,
        ?Inventory $inventory,
        string $referenceType,
        ?int $referenceId,
        ?string $reason = null,
        ?int $userId = null,
    ): void {
        StockMovement::create([
            'product_variant_id' => $variant->getKey(),
            'type' => $type,
            'quantity' => $quantity,
            'quantity_after' => $inventory?->quantity,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'reason' => $reason,
            'user_id' => $userId,
        ]);
    }
}
