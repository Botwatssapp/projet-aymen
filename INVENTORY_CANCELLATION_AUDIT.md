# Audit READ-ONLY — Libération du stock après annulation

**Projet :** AUROUS — `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Date d’audit :** 2026-11-28  
**Portée :** commande `AUR-20261128-B8PBO2` (distincte de `AUR-20261127-0B38UJ`)  
**Nature :** lecture seule — aucune modification de fichiers applicatifs, aucune écriture en base.

---

## 1. Résumé exécutif

| Élément | Constat |
|---------|---------|
| Commande cible | `AUR-20261128-B8PBO2` — statut `CANCELLED`, 1× Coffret Prestige Rituel Argan (`AUR-BOX-PRE-V`, variante `19`) |
| Back-office | Transition `PAYMENT_PENDING` → `CANCELLED` le 2026-11-28 16:18:58 UTC |
| Preuve stock | Mouvement `reservation` à la création, mouvement `release` à l’annulation ; `inventories.reserved = 0` pour la variante 19 |
| Expédition test | `Amana` / `TEST-TRK-001` — **aucune** interaction avec le module inventaire |
| **Verdict** | **PASS** pour la commande auditée (libération effective et unique du réservé) |

---

## 2. Fichiers et fonctions examinés

### Création de commande / réservation

| Fichier | Rôle |
|---------|------|
| `backend/app/Domains/Orders/Services/OrderService.php` | `createFromCart()` — statut `PENDING`, `inventory->reserve()` par ligne |
| `backend/app/Domains/Orders/Http/Controllers/OrderController.php` | `store()` — délègue à `OrderService` |
| `backend/app/Domains/Inventory/Services/InventoryService.php` | `reserve()`, `release()`, `commit()`, `assertCanFulfill()` |
| `backend/app/Domains/Inventory/Models/Inventory.php` | `available()` = `quantity - reserved` |
| `backend/app/Domains/Inventory/Models/StockMovement.php` | Journal `reservation`, `release`, `out`, etc. |

### Annulation / transitions

| Fichier | Rôle |
|---------|------|
| `backend/app/Domains/Orders/Services/OrderService.php` | `transitionTo()`, `cancel()` — `release` si cible `CANCELLED` ou `PAYMENT_FAILED` ; `commit` si `PAID` |
| `backend/app/Domains/Orders/Services/AdminOrderTransitionService.php` | `transition()` — appelle `OrderService::transitionTo()` (même logique stock) |
| `backend/app/Domains/Orders/Http/Controllers/AdminOrderController.php` | `PATCH .../status` via `AdminOrderTransitionService` |
| `backend/app/Domains/Orders/Http/Controllers/OrderController.php` | `POST .../cancel` via `OrderService::cancel()` |
| `backend/app/Domains/Orders/Enums/OrderStatus.php` | Graphe de transitions ; états finaux `CANCELLED` / `REFUNDED` sans sortie |

### Expédition (hors périmètre stock)

| Fichier | Rôle |
|---------|------|
| `backend/app/Domains/Orders/Services/AdminOrderShippingService.php` | Création / mise à jour `shipments` et `shipment_trackings` uniquement |

### Événements / observateurs

| Composant | Inventaire |
|-----------|------------|
| `OrderPlaced` + `SendOrderConfirmation` | Notification uniquement — **pas** de stock |
| Observers Eloquent sur `Order` / `Inventory` | **Aucun** trouvé pour le cycle réservation / libération |

### Tests de régression pertinents

| Fichier | Scénario |
|---------|----------|
| `backend/tests/Feature/OrderApiTest.php` | `test_successful_order_converts_cart_and_reserves_stock` |
| `backend/tests/Feature/E2ePurchaseFlowApiTest.php` | `test_full_purchase_then_cancel_releases_reserved_stock` |
| `backend/tests/Feature/AdminOrderManagementTest.php` | `test_cannot_revive_cancelled_order` |

---

## 3. Séquence métier (réserve → libération)

```
[Checkout] POST /orders
    → OrderService::createFromCart (transaction)
        → Order status PENDING
        → Pour chaque OrderItem (variante présente):
            InventoryService::reserve(qty)  // reserved += qty
            StockMovement type=reservation, quantity=-qty

[Paiement réussi] transition → PAID
    → InventoryService::commit(qty)  // quantity -= qty, reserved -= min(qty, reserved)

[Paiement échoué] transition → PAYMENT_FAILED
    → InventoryService::release(qty)  // reserved -= min(qty, reserved)

[Annulation client ou admin] transition → CANCELLED
    → InventoryService::release(qty)  // idem PAYMENT_FAILED

[Admin shipping] PATCH .../shipping
    → Aucun appel InventoryService
```

**Back-office :** l’annulation passe par `PATCH /api/v1/admin/orders/{uuid}/status` avec `status: CANCELLED`, qui enchaîne `AdminOrderTransitionService::transition` → **`OrderService::transitionTo`** — **identique** à `OrderController::cancel()` pour le stock.

---

## 4. Résultat factuel — `AUR-20261128-B8PBO2`

Données lues en lecture seule sur la base `aurous` (sans afficher de secrets).

| Champ | Valeur |
|-------|--------|
| ID interne commande | `2` |
| Statut | `CANCELLED` |
| `cancelled_at` | `2026-11-28T16:18:58+00:00` |
| Ligne | `Coffret Prestige Rituel Argan`, SKU `AUR-BOX-PRE-V`, qty `1`, `product_variant_id` `19` |

**Historique des statuts :**

1. `→ PENDING` — 2026-11-28 14:31:46  
2. `PENDING → PAYMENT_PENDING` — 2026-11-28 14:35:51  
3. `PAYMENT_PENDING → CANCELLED` — 2026-11-28 16:18:58  

**Mouvements de stock liés à la commande (`reference_id = 2`, type `Order`) :**

| ID | Type | Qté | Horodatage |
|----|------|-----|------------|
| 3 | `reservation` | -1 | 2026-11-28 14:31:46 |
| 4 | `release` | +1 | 2026-11-28 16:18:58 |

**État inventaire variante 19 (après annulation) :**

| `quantity` | `reserved` | `product_variants.stock` |
|------------|------------|---------------------------|
| 20 | **0** | 20 |

**Conclusion factuelle :** la réservation d’**1** unité à la création a été suivie d’**une** libération d’**1** unité réservée à l’instant de l’annulation admin. Le stock physique (`quantity`) n’a pas été décrémenté (commande jamais `PAID`) — comportement attendu.

**Référence — commande distincte `AUR-20261127-0B38UJ` (id `1`) :** même variante, même schéma `reservation` + `release` (mouvements id 1 et 2). Non mélangée dans le calcul du réservé actuel (`reserved = 0`).

---

## 5. Expédition `Amana` / `TEST-TRK-001`

Enregistrement `shipments` présent pour la commande `2` (transporteur `Amana`, suivi `TEST-TRK-001`).  
`AdminOrderShippingService::updateShipping()` ne référence ni `InventoryService` ni `StockMovement`. **Aucun impact sur le stock.**

---

## 6. Libération une seule fois ?

### Protections existantes

1. **Graphe de statuts :** depuis `CANCELLED`, aucune transition (y compris re-`CANCELLED`) — `AdminOrderManagementTest::test_cannot_revive_cancelled_order`.
2. **`transitionTo` :** si `current === target`, retour immédiat sans toucher l’inventaire.
3. **`release()` :** `decrement('reserved', min($quantity, $inventory->reserved))` — ne peut pas rendre `reserved` négatif.

### Pour `AUR-20261128-B8PBO2`

- Exactement **deux** mouvements stock liés à la commande (1 réservation, 1 release).
- Horodatage du `release` aligné sur `cancelled_at`.

**→ Libération effective une fois pour cette commande : oui.**

### Risques résiduels (système, hors cette commande)

| Risque | Sévérité | Détail |
|--------|----------|--------|
| Double `release` sur enchaînement `PAYMENT_FAILED` puis `CANCELLED` | Moyen | Chaque transition appelle `release()` ; la 2ᵉ fois `reserved` peut déjà être 0, mais un **2ᵉ** `StockMovement` `release` peut encore être journalisé (`log` inconditionnel). La commande cible n’a pas emprunté ce chemin. |
| Annulation après `PAID` | Moyen | `commit` a réduit `quantity` ; `release` ne réincrémente que `reserved` (souvent 0) — **pas** de réappro automatique du stock physique. |
| Journal vs réalité | Faible | `release` peut écrire `quantity=1` dans le mouvement alors que `reserved` libéré est `< qty` si état incohérent. |

Ces points n’invalident pas le **PASS** pour `B8PBO2`, mais justifient une vigilance produit sur les transitions multiples avant annulation.

---

## 7. Verdict

| Portée | Verdict |
|--------|---------|
| Commande `AUR-20261128-B8PBO2` | **PASS** — preuve en base d’une réservation puis d’une libération unique ; `reserved=0` ; expédition sans effet stock. |
| Robustesse globale idempotence / commandes payées | **PARTIAL** — garde-fous statuts solides ; edge cases documentés ci-dessus. |

**Verdict global demandé pour l’objectif d’audit (annulation du test back-office) :** **PASS**

---

## 8. Méthodologie et limites

- Inspection du code source et requêtes **SELECT** uniquement via bootstrap Laravel local (script temporaire hors dépôt, supprimé après exécution).
- Aucun `UPDATE` / `INSERT` / `DELETE`, aucun seeder, aucune modification d’état de commande pendant l’audit.
- Aucun secret exposé.

---

*Rapport généré dans le cadre d’un audit READ-ONLY.*