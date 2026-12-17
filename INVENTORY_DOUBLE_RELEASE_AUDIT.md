# Audit READ-ONLY — Double libération de stock  
## Chemin `PENDING → PAYMENT_FAILED → CANCELLED`

**Projet :** AUROUS — `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Date :** 2026-11-28  
**Périmètre :** logique applicative et tests uniquement (aucune écriture en base, aucun changement de code).

---

## 1. Synthèse et verdict

| Question | Réponse |
|----------|---------|
| `release()` peut-il être **appelé deux fois** pour la même commande sur ce chemin ? | **Oui — confirmé par le code** (`PAYMENT_FAILED` puis `CANCELLED` déclenchent chacun un `release` par ligne). |
| Le champ `inventories.reserved` peut-il être **sous-décrémenté deux fois** (effet net) ? | **Non** — garde-fou `min($quantity, $inventory->reserved)` dans `InventoryService::release()`. |
| Le stock **disponible** (`quantity - reserved`) peut-il augmenter **deux fois** à tort ? | **Non** (sous réserve de concurrence correctement sérialisée sur la ligne `inventories` via `lockForUpdate`). |
| Idempotence **métier** au niveau commande ? | **Absente** — pas de suivi « déjà libéré pour l’ordre X ». |
| Journal `stock_movements` | **Peut contenir deux lignes `release`** pour la même commande ; la seconde peut afficher `quantity= ligne commande` alors que `reserved` libéré = 0. |

**Verdict global : PARTIAL**

- **Intégrité du réservé (quantité physique non « double-libérée ») :** comportement **acceptable** grâce à `min()`.  
- **Conception / idempotence / traçabilité :** **insuffisant** — double appel volontaire, audit trompeur, tests manquants.

---

## 2. Fichiers et fonctions examinés

### Commandes et transitions

| Fichier | Symboles |
|---------|----------|
| `backend/app/Domains/Orders/Services/OrderService.php` | `createFromCart()` (`reserve`), `transitionTo()`, `cancel()` |
| `backend/app/Domains/Orders/Services/AdminOrderTransitionService.php` | `transition()`, `allowedTargets()` |
| `backend/app/Domains/Orders/Enums/OrderStatus.php` | `allowedTransitions()`, `canTransitionTo()` |
| `backend/app/Domains/Orders/Http/Controllers/AdminOrderController.php` | `PATCH .../status` → `AdminOrderTransitionService` |
| `backend/app/Domains/Orders/Http/Controllers/OrderController.php` | `POST .../cancel` → `OrderService::cancel()` → `transitionTo(..., CANCELLED)` |

### Paiement (entrée vers `PAYMENT_FAILED`)

| Fichier | Symboles |
|---------|----------|
| `backend/app/Domains/Payments/Services/PaymentService.php` | `initiate()` (échec → `transitionTo(PAYMENT_FAILED)`), `handleWebhook()` (échec PSP idem) |

### Inventaire

| Fichier | Symboles |
|---------|----------|
| `backend/app/Domains/Inventory/Services/InventoryService.php` | `reserve()`, `release()`, `commit()`, `lockedInventory()` |
| `backend/app/Domains/Inventory/Models/Inventory.php` | `available()`, `canFulfill()` |
| `backend/app/Domains/Inventory/Models/StockMovement.php` | `TYPE_RESERVATION`, `TYPE_RELEASE` |

### Absence d’autres mécanismes

- **Aucun** Observer Eloquent sur `Order` / `Inventory` pour libérer le stock en dehors de `OrderService::transitionTo`.  
- **Aucun** listener d’événement commande autre que les notifications (`OrderPlaced`).

---

## 3. Graphe de transitions pertinent

```
PENDING
  ├─► PAYMENT_PENDING   (pas de release)
  ├─► PAYMENT_FAILED    → release (ligne commande)
  ├─► CANCELLED         → release
  └─► PAID              → commit (hors périmètre ici)

PAYMENT_PENDING
  ├─► PAYMENT_FAILED    → release
  └─► CANCELLED         → release

PAYMENT_FAILED
  ├─► CANCELLED         → release (2ᵉ appel si déjà libéré au statut précédent)
  └─► PAYMENT_PENDING   (pas de reserve dans transitionTo — risque hors scope)

CANCELLED / REFUNDED    → aucune sortie (empêche 3ᵉ release via statut)
```

**Chemin audité :** `PENDING → PAYMENT_FAILED → CANCELLED`  
- Étape 1 : création en `PENDING` → `reserve` dans `createFromCart`.  
- Étape 2 : `PAYMENT_FAILED` → **1er** `release` dans `transitionTo`.  
- Étape 3 : `CANCELLED` → **2ᵉ** `release` dans `transitionTo`.

Même logique pour `PENDING → PAYMENT_PENDING → PAYMENT_FAILED → CANCELLED` (libération uniquement aux étapes échouées / annulées).

---

## 4. Code décisif

### `OrderService::transitionTo` (extrait logique stock)

```php
// transaction DB englobante (sans lockForUpdate sur orders)
DB::transaction(function () use (...) {
    $order->forceFill(['status' => $target])->save();
    // ...
    foreach ($order->items as $item) {
        if ($target === OrderStatus::PAID) {
            $this->inventory->commit(...);
        } elseif (in_array($target, [OrderStatus::CANCELLED, OrderStatus::PAYMENT_FAILED], true)) {
            $this->inventory->release(...);  // appelé à CHAQUE transition vers ces statuts
        }
    }
});
```

- Garde **statut** : `if ($current === $target) return $order;` — pas de double transition identique sur un modèle frais.  
- **Pas** de garde du type « stock déjà libéré pour cette commande ».

### `AdminOrderTransitionService::transition`

Délègue **exclusivement** à `OrderService::transitionTo` — le back-office qui passe `CANCELLED` depuis `PAYMENT_FAILED` déclenche donc le **même** second `release`.

### `InventoryService::release`

```php
DB::transaction(function () {
    $inventory = $this->lockedInventory($variant);  // lockForUpdate sur inventories
    $inventory->decrement('reserved', min($quantity, $inventory->reserved));
    $this->log(..., TYPE_RELEASE, $quantity, ...);  // quantity journalisée = paramètre, pas le delta réel
});
```

- **Protection partielle :** impossible de réduire `reserved` de plus que la réserve actuelle.  
- **Non idempotent sémantiquement :** `log()` est toujours exécuté, même si le delta réservé est 0.

### Transactions imbriquées

`transitionTo` ouvre une transaction ; chaque `release()` ouvre une sous-transaction (savepoint Laravel). Le verrou inventaire reste valide pour la durée du `release()` interne.

---

## 5. Scénario de double libération

| Étape | Statut commande | `reserved` (ex. 1 unité commandée) | Appel `release` |
|-------|-----------------|--------------------------------------|-----------------|
| Création | `PENDING` | 1 | — (`reserve` +1) |
| Échec paiement ou admin | `PAYMENT_FAILED` | 0 | **1er** `release` (−1 réservé) |
| Annulation | `CANCELLED` | 0 | **2ᵉ** `release` (−min(1,0) = **0**) + **nouveau** mouvement `release` |

**Nature du problème :**

| Aspect | Confirmé ou hypothèse ? |
|--------|-------------------------|
| Double **appel** `release()` | **Confirmé** (code + transitions autorisées). |
| Double **effet** sur `reserved` | **Hypothèse réfutée** pour le flux séquentiel normal grâce à `min()`. |
| Double **ligne** `stock_movements` type `release` | **Confirmé** si les deux transitions aboutissent. |
| Double **disponibilité** vendable (`available`) | **Peu probable** si les verrous inventaire s’enchaînent correctement. |

---

## 6. Idempotency et concurrence

### Ce qui protège

1. **Transitions finales :** depuis `CANCELLED`, plus aucune transition → pas de 3ᵉ release via statut.  
2. **`release()` + `lockForUpdate` :** deux requêtes concurrentes qui appellent `release` sérialisent sur la même ligne `inventories`.  
3. **`min($quantity, $reserved)` :** la deuxième libération ne peut pas rendre `reserved` négatif ni libérer une quantité déjà libérée.

### Ce qui ne protège pas

1. **Pas de verrou sur `orders` dans `transitionTo` :** deux requêtes peuvent lire le même statut source (ex. `PAYMENT_FAILED`) avant commit ; les deux peuvent valider `→ CANCELLED` et appeler `release`. L’**effet net sur `reserved`** reste borné par `min()`, mais on peut obtenir **deux transitions** et **deux journaux** (selon ordre de commit et rechargement du modèle).  
2. **Pas d’idempotence au niveau commande :** aucune vérification du type « déjà `release` pour `reference_id` = order ».  
3. **Journal incohérent :** le 2ᵉ `StockMovement` peut enregistrer `quantity=1` alors que 0 unité réservée a été libérée.

### Requêtes répétées HTTP

- **2ᵉ `PATCH` vers `CANCELLED`** après succès : si le contrôleur recharge la commande à jour → statut déjà `CANCELLED` → `canTransitionTo` échoue → **pas** de second `release` via API.  
- **Risque restant :** concurrence ou modèle périmé sur la même transition.

---

## 7. Tests existants et lacunes

### Couverture actuelle

| Fichier | Test | Couvre le chemin audité ? |
|---------|------|---------------------------|
| `backend/tests/Feature/E2ePurchaseFlowApiTest.php` | `test_full_purchase_then_cancel_releases_reserved_stock` | **Non** — `PENDING` → annulation directe (`CANCELLED`), un seul `release`. |
| `backend/tests/Feature/OrderApiTest.php` | `test_successful_order_converts_cart_and_reserves_stock` | Réservation uniquement. |
| `backend/tests/Feature/AdminOrderManagementTest.php` | `test_cannot_revive_cancelled_order` | Statuts uniquement, pas d’inventaire. |
| `backend/tests/Feature/AdminDashboardApiTest.php` | commandes `PAYMENT_FAILED` en fixture | KPIs, pas de mouvements stock. |

**Aucun test PHPUnit trouvé** pour :
- `PENDING → PAYMENT_FAILED → CANCELLED` et niveau de `reserved` ;
- nombre de mouvements `release` par `order_id` ;
- double `release()` successive et delta réel journalisé ;
- concurrence / double PATCH.

### Tests manquants recommandés (non implémentés)

1. `test_payment_failed_then_cancelled_releases_reserved_only_once_net` — assert `reserved` après les deux transitions = valeur initiale avant commande.  
2. `test_payment_failed_then_cancelled_logs_at_most_one_effective_release` — assert somme des deltas réservés ou politique documentée sur les 2 lignes journal.  
3. `test_second_transition_to_cancelled_after_cancelled_rejected` — idempotence API statut.  
4. `test_concurrent_transitions_to_cancelled_do_not_over_release` — optionnel, charge.

---

## 8. Solution proposée (non appliquée)

**Objectif :** un seul effet métier de libération par commande/ligne, journal cohérent, transitions multiples sans ambiguïté.

**Option A — Libération unique (recommandée en simplicité)**  
- N’appeler `release()` que pour **une** « raison » : par ex. uniquement sur `CANCELLED`, **ou** uniquement sur `PAYMENT_FAILED` si aucune annulation ultérieure prévue.  
- Sur `CANCELLED` depuis `PAYMENT_FAILED` : **ne pas** rappeler `release` (déjà libéré).

**Option B — Garde idempotente dans `release()` ou `transitionTo`**  
- Avant `release`, vérifier l’existence d’un `StockMovement::TYPE_RELEASE` pour `(reference_type, reference_id, variant_id)` et **skip** si la réserve commandée est déjà libérée.  
- Faire correspondre `StockMovement.quantity` au **delta réel** (`min(qty, reserved_before)`).

**Option C — Verrou commande**  
- En tête de `transitionTo` : `Order::whereKey($id)->lockForUpdate()->firstOrFail()` pour éviter les doubles transitions concurrentes.

**Option D — Drapeau métier**  
- Colonne ou meta `stock_reservation_state` sur `orders` / lignes (`reserved` / `released` / `committed`).

**Recommandation pragmatique :** **A + B** (règle métier claire + journal idempotent) ; **C** si le back-office a usage concurrent fort.

---

## 9. Matrice verdict détaillée

| Critère | Verdict |
|---------|---------|
| Double appel `release` sur `PENDING → PAYMENT_FAILED → CANCELLED` | **FAIL** (comportement code certain) |
| Sur-libération du `reserved` (effet net) | **PASS** (atténué par `min()`) |
| Idempotence commande | **FAIL** |
| Traçabilité `stock_movements` | **PARTIAL** |
| Tests automatisés | **FAIL** |

**Verdict global : PARTIAL** — pas de double libération **effective** du réservé dans le scénario séquentiel standard, mais **pas** de garantie idempotente au niveau commande ; risque **confirmé** de double journalisation et de double appel.

---

## 10. Méthodologie

- Lecture du code source et des tests ; **aucun** `INSERT`/`UPDATE`/`DELETE` ; **aucune** commande de test créée en base ; **aucune** modification des fichiers applicatifs (hors présent livrable de rapport).
- Aucun secret exposé.

---

*Audit READ-ONLY — chemin `PENDING → PAYMENT_FAILED → CANCELLED`.*