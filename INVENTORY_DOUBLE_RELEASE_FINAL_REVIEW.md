# Revue technique finale (READ-ONLY) — Correctif double `release` (S1)

**Projet :** AUROUS — `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Référence implémentation :** [`INVENTORY_DOUBLE_RELEASE_FIX_REPORT.md`](./INVENTORY_DOUBLE_RELEASE_FIX_REPORT.md)  
**Date de revue :** 2026-12-05  
**Méthode :** inspection du code source et des tests — **aucune exécution destructive**, aucune modification applicative ou de données.

---

## Verdict global : **PARTIAL**

| Périmètre | Verdict |
|-----------|---------|
| Politique **S1** (non payé : pas de release sur `PAYMENT_FAILED`, release unique à `CANCELLED`) | **PASS** |
| Idempotence **commande × variante** vs fuite vers une autre commande (chemins testés) | **PASS** |
| Cohérence **annulation payée** (`PAID` → `CANCELLED` + journal `reservation`/`release`) | **FAIL** (risque métier hors scope S1 mais code actuel) |
| Concurrence **sans** verrou commande sur `releaseForOrderReference` | **PARTIAL** (fenêtre TOCTOU) |
| Couverture tests vs affirmations du rapport | **PARTIAL** (lacunes documentées) |

Le correctif atteint l’objectif principal du correctif S1 sur le cycle **non payé**. Il reste des angles morts sur **post-paiement** et quelques **scénarios de concurrence / données historiques** non prouvés par les tests.

---

## 1. Fichiers et méthodes examinés

| Fichier | Symboles |
|---------|----------|
| `backend/app/Domains/Inventory/Services/InventoryService.php` | `reservedOutstandingForOrderVariant`, `releaseForOrderReference`, `release` (legacy), `reserve`, `commit`, `lockedInventory`, `log` |
| `backend/app/Domains/Orders/Services/OrderService.php` | `transitionTo`, `cancel`, `createFromCart` |
| `backend/app/Domains/Orders/Services/OrderInventoryTransitionPolicy.php` | `shouldReleaseUncommittedReservation` |
| `backend/app/Domains/Orders/Services/AdminOrderTransitionService.php` | `transition` → `OrderService::transitionTo` |
| `backend/app/Domains/Payments/Services/PaymentService.php` | `transitionTo(PAYMENT_FAILED|PAYMENT_PENDING|PAID)` |
| `backend/tests/Feature/OrderInventoryTransitionTest.php` | 8 tests feature |
| `backend/tests/Unit/OrderInventoryTransitionPolicyTest.php` | 3 tests unitaires |
| `backend/tests/Feature/E2ePurchaseFlowApiTest.php` | `test_full_purchase_then_cancel_releases_reserved_stock` (régression citée par le rapport) |

Recherche d’appels : **`release()` legacy** — aucun appelant dans `backend/app` hors définition dans `InventoryService.php` (l.71-78). Les transitions commande passent par **`releaseForOrderReference`** uniquement (`OrderService.php` l.221-226).

---

## 2. `reservedOutstandingForOrderVariant()` (l.84-104)

### Points vérifiés ✓

- Filtres **stricts** : `reference_type`, `reference_id`, `product_variant_id`, et `type` ∈ `{reservation, release}` séparément.
- **Réservations** : `SUM(ABS(quantity))` — compatible avec le signe négatif actuel à la réservation (`reserve` l.64, `quantity = -$qty`).
- **Libérations** : `SUM(quantity)` — compatible avec les `release` post-fix (quantité positive = delta réel).
- **Plancher** : `max(0, reserved - released)` — évite un outstanding négatif si sur-libération journalisée en historique.
- **Agrégation par commande × variante** : plusieurs lignes `reservation` pour la même paire (ex. deux lignes commande même SKU) **s’additionnent** correctement ; la boucle `transitionTo` appelle `releaseForOrderReference` **par `OrderItem`** avec `min(item.qty, outstanding)` — libération progressive ligne par ligne jusqu’à épuisement du quota.

### Limites / risques

| ID | Sévérité | Description | Référence |
|----|----------|-------------|-----------|
| R1 | **Moyenne** | Le calcul **ignore** `out`, `adjustment`, `return`, etc. Après **`PAID`**, `commit` écrit un `out` mais **ne solde pas** le mouvement `reservation` ni n’écrit de `release`. Un futur `CANCELLED` depuis `PAID` peut encore voir `outstanding > 0` et déclencher `releaseForOrderReference` alors que le stock physique a déjà été sorti via `commit`. | `InventoryService.php` l.89-103, l.142-153 ; `OrderInventoryTransitionPolicy.php` l.21 ; `OrderService.php` l.218-226 |
| R2 | **Faible** | **Données historiques** : avant le fix, des lignes `release` « fantômes » (delta agrégat 0 mais `quantity` = qty commande) gonflent `released` et **sous-estiment** `outstanding` → risque de **ne pas** libérer l’agrégat à une annulation légitime (pas de sur-libération). | Même méthode l.96-101 |
| R3 | **Faible** | Pas de filtre `reference_id IS NOT NULL` explicite ; les lignes orphelines n’entrent pas si `orderId` est un entier valide. | l.90-91 |

**Tests** : aucun test unitaire direct sur `reservedOutstandingForOrderVariant` avec jeux de mouvements synthétiques ; comportement **indirectement** couvert par les tests feature S1.

---

## 3. `releaseForOrderReference()` (l.110-137)

### Points vérifiés ✓

- **Delta** : `min($requestedQuantity, $outstanding)` — ne s’appuie **pas** sur `min(..., inventories.reserved)` pour décider du quota commande.
- **Idempotence** : si `delta <= 0`, retour `0`, **pas** de `log`, **pas** de `decrement` (l.120-122).
- **Verrou inventaire** : `lockedInventory()` → `lockForUpdate()` sur la ligne `inventories` (l.124, l.170-175).
- **Journal** : `StockMovement::TYPE_RELEASE` avec `quantity = $delta` (l.127-134).
- **Transaction** : pas de sous-transaction interne ; s’exécute dans la transaction ouverte par `transitionTo` (l.183-229) — commit/rollback commun avec statut commande et `recordStatus`.

### Limites / risques

| ID | Sévérité | Description | Référence |
|----|----------|-------------|-----------|
| R4 | **Moyenne** | **`outstanding` est lu avant `lockForUpdate` inventaire** (l.116 puis l.124). Deux appels concurrents **sans** verrou commande peuvent tous deux lire le même outstanding > 0 et libérer deux fois l’agrégat (le second devrait avoir outstanding 0 **après** le premier commit de mouvement, mais sans relecture verrouillée). Mitigé pour **`cancel()`** via `Order::lockForUpdate` en amont. | l.116-125 |
| R5 | **Faible** | Aucune vérification que `decrement('reserved', $delta)` ne dépasse pas `inventories.reserved` **global** (désynchronisation agrégat vs journal) — pourrait rendre `reserved` négatif en cas de R1. | l.125 |

---

## 4. Concurrence et ordre des verrous

### Points vérifiés ✓

- **`OrderService::transitionTo`** : ordre **commande puis inventaire** — `Order::lockForUpdate()` (l.184) puis, dans la boucle, `releaseForOrderReference` → `lockedInventory()` (l.213-226).
- **Revalidation** du statut **après** verrou commande (l.185-197) — deux annulations concurrentes sur la **même** commande : la seconde voit un statut final ou une transition invalide ; pas de double libération via double `CANCELLED` réussi.
- **Deux commandes différentes**, même variante : verrous commande distincts, contention sur **une** ligne inventaire séquentielle — pas de cycle commande↔inventaire inversé dans ce chemin → **risque deadlock faible** (ordre constant).

### Limites

| ID | Sévérité | Description |
|----|----------|-------------|
| R4 | Moyenne | Appel direct à `releaseForOrderReference` (hors `transitionTo`) sans verrou commande — testé séquentiellement, **pas** en parallèle. |
| — | Faible | Aucun test automatisé multi-processus / threads. |

---

## 5. `OrderService::transitionTo()` et politique S1

### Matrice (code réel)

| Transition cible | Inventaire | Référence |
|------------------|------------|-----------|
| `PAYMENT_FAILED` | Aucun (`shouldRelease` = false) | Policy l.15-21 ; boucle l.220-227 |
| `PAYMENT_PENDING` | Aucun | Idem |
| `CANCELLED` | `releaseForOrderReference` par ligne | Policy `target === CANCELLED` |
| `PAID` | `commit` (agrégat + `out`) | l.218-219 |
| Transition invalide (avant transaction) | Aucun | l.175-180 |
| Transition invalide (après lock commande) | Rollback transaction | l.191-197 |

**Note :** le paramètre `$from` de la policy est **inutilisé** dans l’implémentation — acceptable pour S1 (toute annulation libère si policy dit oui), mais **ne distingue pas** annulation post-`PAID` (voir R1).

**`release()` agrégat** : plus utilisé dans les transitions commande (grep `app/`).

**Délégation** : `AdminOrderTransitionService` (l.62-67), `PaymentService` (l.73, 90, 157, 159), `cancel()` (l.236) → même `transitionTo`.

---

## 6. Tests — inspection réelle vs rapport

### Présents et alignés avec le rapport

| Test | Fichier | Ce qu’il prouve réellement |
|------|---------|----------------------------|
| `test_payment_failed_does_not_release_inventory` | `OrderInventoryTransitionTest` l.98-116 | Agrégat `reserved` inchangé, 0 `release` après `PAYMENT_FAILED` (via `AdminOrderTransitionService`). |
| `test_payment_failed_to_payment_pending_does_not_add_reservation` | l.118-135 | Nombre de mouvements `reservation` stable. |
| `test_payment_failed_to_cancelled_creates_single_release` | l.137-162 | 1 `release`, qty=1, agrégat revenu à l’initial. |
| `test_duplicate_release_for_same_order_is_noop` | l.164-192 | Après `cancel`, 2ᵉ `releaseForOrderReference` → delta 0. |
| `test_double_release_on_order_a_does_not_affect_order_b` | l.194-240 | **Isolation A/B** : 2ᵉ release sur A ne réduit pas le quota outstanding de B. |
| `test_two_independent_cancels_on_same_product` | l.242-259 | Deux commandes, deux releases, agrégat restauré. |
| `test_repeat_cancel_does_not_duplicate_movements` | l.261-277 | 2ᵉ cancel API → 403, 1 seul `release`. |
| `test_invalid_transition_rolls_back_inventory_side_effects` | l.279-302 | `PAID` refusé depuis admin → pas de `release` ; *note : rejet dans `AdminOrderTransitionService` avant inventaire*. |
| Policy unit tests | `OrderInventoryTransitionPolicyTest` | S1 sur transitions cibles. |
| Régression cancel direct | `E2ePurchaseFlowApiTest::test_full_purchase_then_cancel...` | Toujours pertinent (non relu ligne par ligne ici, cité dans le rapport). |

### Lacunes par rapport aux exigences idéales de revue

| Manque | Impact |
|--------|--------|
| Pas de test **`reservedOutstandingForOrderVariant`** isolé (mouvements historiques / doubles `release` legacy). | R2 non caractérisé |
| Pas de test **plusieurs lignes commande, même `product_variant_id`**. | Comportement déduit du code seulement |
| Pas de test **`PAID` → `CANCELLED`** / interaction `commit` + outstanding. | R1 non couvert |
| Pas de test concurrence **parallèle** (double annulation ou double `releaseForOrderReference`). | R4 non prouvé |
| Pas de test HTTP admin `PATCH status` pour S1 (utilise surtout `AdminOrderTransitionService` direct). | Couverture API admin partielle |

---

## 7. Recommandations par priorité

### P1 — Haute (hors S1 strict mais code actuel)

1. **Annulation après paiement** : ne pas appeler `releaseForOrderReference` si commande déjà `commit` (ex. exclure `CANCELLED` depuis états payés pour la libération réservée, ou écrire une contre-écriture ledger à `PAID`, ou inclure `out` dans le solde outstanding). Voir R1.

### P2 — Moyenne

2. **Relecture `outstanding` sous verrou** : calculer `reservedOutstandingForOrderVariant` **après** `lockForUpdate` inventaire (ou verrouiller aussi les mouvements / utiliser un compteur sur commande) pour fermer R4.  
3. **Test** : commande avec **2 lignes même variante**, annulation unique → agrégat et mouvements cohérents.  
4. **Test** : `PAID` (flux payment test) puis tentative `CANCELLED` — documenter comportement attendu du stock.

### P3 — Basse

5. Marquer `release()` **@internal** ou le restreindre aux scripts admin pour éviter régression.  
6. Test unitaire outstanding avec journal **historique** simulé (double `release` pré-fix).  
7. Documenter dans le code que `quantity_after` sur `release` reflète `inventories.quantity` (stock physique), pas le réservé.

---

## 8. Synthèse par rapport au rapport d’implémentation

Les affirmations du **FIX_REPORT** sur S1 (`PAYMENT_FAILED` sans release, `CANCELLED` unique, `releaseForOrderReference`, absence d’appel `release` agrégat) sont **confirmées dans le code**.

Le verdict **PASS** du rapport d’implémentation est **légèrement optimiste** pour l’ensemble du domaine inventaire-commande : cette revue retient **PARTIAL** en incluant post-paiement, concurrence extrême, et lacunes de tests.

---

*Revue READ-ONLY — aucun fichier de l’application, aucune donnée MySQL, aucune migration ni seeder n’a été modifié ou exécuté pour produire ce document.*