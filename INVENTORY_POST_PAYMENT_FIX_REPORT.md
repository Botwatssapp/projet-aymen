# Rapport d’implémentation — Correctif post-paiement inventaire (P1 + verrouillage P2)

**Projet :** AUROUS — `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Référence :** [`INVENTORY_POST_PAYMENT_FIX_PLAN.md`](./INVENTORY_POST_PAYMENT_FIX_PLAN.md)  
**Date :** 2026-12-05  

## Verdict global : **PASS**

Les invariants P1 (ledger + annulation post-PAID) et P2 (outstanding sous verrou inventaire) sont implémentés et couverts par les tests T1–T8. La suite S1 existante reste entièrement verte.

---

## Fichiers modifiés

| Fichier | Nature |
|---------|--------|
| `backend/app/Domains/Inventory/Services/InventoryService.php` | Ledger `out` + ordre verrou / calcul |
| `backend/app/Domains/Orders/Services/OrderInventoryTransitionPolicy.php` | Pas de release depuis cycle payé |
| `backend/app/Domains/Orders/Services/OrderService.php` | Garde-fou `outstanding > 0` |
| `backend/tests/Unit/OrderInventoryTransitionPolicyTest.php` | Test cycle payé → CANCELLED |
| `backend/tests/Feature/OrderInventoryTransitionTest.php` | Tests T1–T8 |

Aucune migration. Aucun changement frontend.

---

## Description des changements

### 1. Ledger — `reservedOutstandingForOrderVariant()`

Formule : **`max(0, reservations − releases − consumed)`**

- `reservations` : `SUM(ABS(quantity))` où `type = reservation` (signe réel à la réservation : **négatif** dans `log`, d’où `ABS`).
- `releases` : `SUM(quantity)` où `type = release` (quantités **positives** post-fix S1).
- `consumed` : `SUM(ABS(quantity))` où `type = out` (signe réel au commit : **négatif**, d’où `ABS`).

Filtres inchangés : `reference_type`, `reference_id`, `product_variant_id` — **aucun** mouvement d’une autre commande.

**Compatibilité historique :** les commandes déjà payées avec lignes `out` voient `outstanding → 0` sans backfill.

### 2. Politique post-PAID — `OrderInventoryTransitionPolicy`

- **S1 préservé :** `PAYMENT_FAILED` / `PAYMENT_PENDING` ne déclenchent pas de release ; `CANCELLED` depuis `PENDING`, `PAYMENT_PENDING`, `PAYMENT_FAILED` → release autorisé.
- **Nouveau :** `CANCELLED` depuis `PAID`, `PROCESSING`, `SHIPPED`, `DELIVERED` (`OrderStatus::isPaid()` couvre les quatre premiers ; `DELIVERED` est explicite dans les tests unitaires) → **pas** de release inventaire.
- Les transitions métier vers `CANCELLED` / `REFUNDED` **restent autorisées** par le graphe `OrderStatus` ; seuls les effets stock inappropriés sont supprimés.
- Aucun restock automatique.

### 3. `OrderService::transitionTo()`

Avant `releaseForOrderReference`, si la policy autorise la release : **`outstanding <= 0` → `continue`** (défense en profondeur, données historiques).

### 4. Concurrence — `releaseForOrderReference()`

1. `lockedInventory()` (`lockForUpdate` sur `inventories`).
2. Recalcul `outstanding`, `delta`, `decrement`, `log` — dans la **même** transaction que l’appelant.

`transitionTo` conserve l’ordre **commande puis inventaire**. `commit()` conserve sa **transaction interne** `DB::transaction()` (inchangé).

---

## Résultats des tests T1–T8

Exécution : `cd backend && php artisan test` (environnement PHPUnit `testing`, ~11,4 s).

| ID | Test | Résultat |
|----|------|----------|
| **T1** | `test_t1_pending_paid_cancelled_does_not_release_nor_extra_reserved_decrement` | **PASS** |
| **T2** | `test_t2_api_cancel_after_paid_does_not_release_inventory` | **PASS** |
| **T3** | `test_t3_direct_release_after_commit_returns_zero_delta` | **PASS** |
| **T4** | `test_t4_reservation_and_out_without_release_yields_zero_outstanding` | **PASS** |
| **T5** | `test_t5_paid_to_refunded_does_not_add_inventory_movements` | **PASS** |
| **T6** | `test_t6_two_order_lines_same_variant_unpaid_cancel_releases_full_quota` | **PASS** |
| **T7** | `test_t7_two_orders_same_variant_independent_cancels` | **PASS** |
| **T8** | `test_t8_sequential_direct_release_for_order_reference_is_idempotent` | **PASS** |

---

## Suite backend complète

```
Tests:    125 passed (623 assertions)
Duration: ~11,4 s
```

Inclut les **8 tests S1** d’origine dans `OrderInventoryTransitionTest` + **4 tests** `OrderInventoryTransitionPolicyTest` (dont `cancelled_from_paid_lifecycle_does_not_release`).

---

## Suite frontend

```
Test Files  15 passed (15)
Tests:       67 passed (67)
```

Commande : `cd frontend && npm test` — aucune modification de code frontend.

---

## Vérifications métier

### Politique S1

| Scénario | Attendu | Vérifié |
|----------|---------|---------|
| `PAYMENT_FAILED` | Pas de release | ✓ tests existants |
| `PAYMENT_FAILED` → `PAYMENT_PENDING` | Pas de nouvelle réservation | ✓ |
| `PAYMENT_FAILED` → `CANCELLED` | Un seul release | ✓ |
| Double annulation / double release | Idempotent | ✓ |

### `PAID → CANCELLED`

- Stock physique (`quantity`) reste après `commit`.
- `reserved` **non** décrémenté une seconde fois.
- **Aucun** mouvement `release` supplémentaire (T1, T2, T3).

### Verrouillage et transactions

- Outstanding recalculé **après** `lockForUpdate` inventaire dans `releaseForOrderReference`.
- `transitionTo` : verrou commande puis boucle inventaire.
- `commit()` : sous-transaction conservée.

---

## Risques résiduels

| Risque | Sévérité | Commentaire |
|--------|----------|-------------|
| Données historiques : `release` pré-fix gonflés | Faible | Sous-libération possible à l’annulation non payée ; pas de sur-stock |
| Concurrence parallèle multi-processus sur **même** commande hors API | Faible | Verrou commande + relecture post-lock inventaire |
| Annulation client post-PAID toujours permise par le graphe | Produit | Stock correct ; remboursement / logistique hors périmètre |
| Pas de module restock / remboursement PSP | P2 futur | Hors scope demandé |

Aucune correction automatique des commandes ou mouvements MySQL **locaux / prod** n’a été effectuée.

---

## Données et environnement

- **Aucune** commande existante modifiée dans MySQL local.
- **Aucun** `migrate:fresh`, `db:wipe`, seeder général.
- **Aucun** faux mouvement injecté en base locale hors transactions de test PHPUnit (base de test isolée).
- **Aucune** migration.

---

*Rapport généré après implémentation et exécution des tests en environnement `testing`.*