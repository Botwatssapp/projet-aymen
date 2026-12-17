# Plan technique — Correction du double `release` inventaire (v2)

**Projet :** AUROUS — `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Références :** [`INVENTORY_DOUBLE_RELEASE_AUDIT.md`](./INVENTORY_DOUBLE_RELEASE_AUDIT.md), révision critique idempotence **par commande**  
**Date :** 2026-11-28  
**Statut :** plan uniquement — **aucune implémentation** dans ce livrable.

---

## 0. Mise à jour critique (v2)

### Limite de l’approche v1

L’idempotence fondée uniquement sur `min($quantity, $inventories.reserved)` est **insuffisante** :

- `inventories.reserved` = **agrégat** de toutes les commandes (et paniers éventuels) sur une variante.
- Un **second** `release()` pour la commande A (déjà libérée) avec `quantity=1` peut encore obtenir `delta = min(1, reserved_global) > 0` si la commande B maintient une réservation.
- **Effet :** libération **à tort** d’une partie du réservé de B, ou incohérence métier / journal.

**Exemple (confirmé par analyse) :**

| Étape | `reserved` (agrégat) | Réservation réelle |
|-------|------------------------|--------------------|
| Order A + Order B, 1 unité chacune | 2 | A=1, B=1 |
| Release A (correct) | 1 | A=0, B=1 |
| Release A **encore** avec `min(1, reserved)` | **0** | A=0, B=0 côté agrégat — **1 unité de B libérée par erreur** |

**Conclusion :** l’idempotence **doit être scopée** `(reference_type, reference_id, product_variant_id)` — pas seulement l’agrégat.

### Verdict sur les garde-fous v1

| Mécanisme | Statut v2 |
|-----------|-----------|
| Policy transition (`PAYMENT_FAILED` → `CANCELLED` sans 2e release) | **Conservé** — réduit les appels, ne suffit pas seul |
| `min($quantity, $reserved)` | **Remplacé** pour les commandes — ne doit plus définir le delta de libération |
| Lock commande + lock inventaire | **Conservé** — nécessaire mais pas suffisant sans quota par commande |
| Journal avec `quantity` = delta réel | **Conservé** — par ligne commande × variante |

---

## 1. Cause racine (confirmée)

| Couche | Problème |
|--------|----------|
| **Politique métier** | `transitionTo()` appelle `release()` sur `PAYMENT_FAILED` **et** `CANCELLED` sans regarder l’état source. |
| **Modèle inventaire** | Agrégat `reserved` sans lien fort unitaire commande ↔ quantité réservée restante. |
| **`release()`** | Delta basé sur l’agrégat ; journal `release` peut se répéter ; signes `quantity` hétérogènes (`reservation` négatif, `release` positif). |
| **Concurrence** | Pas de verrou commande au début de `transitionTo()`. |

---

## 2. Objectifs (inchangés + explicites)

1. **Au plus une libération effective** par `(order_id, product_variant_id)` tant que la ligne n’est pas `commit` (payée).  
2. Une libération pour la commande A **ne doit jamais** consommer le quota de réservation de la commande B.  
3. Journal auditable et reproductible.  
4. Concurrence : verrous + calcul du quota **dans la même transaction** que la décrémentation agrégée.  
5. Données historiques : **pas de backfill obligatoire** ; lecture via `stock_movements` existants quand possible.

---

## 3. Lien réservation ↔ commande (état actuel)

### Ce qui existe déjà

À la création de commande (`OrderService::createFromCart`) :

```text
InventoryService::reserve($variant, $qty, Order::class, $order->getKey())
  → inventaires.reserved += $qty
  → StockMovement type=reservation, quantity=-$qty,
    reference_type=Order::class, reference_id=$orderId
```

À libération / commit :

```text
reference_type=Order::class, reference_id=$orderId (idem)
```

**Table `stock_movements` :**  
`product_variant_id`, `type`, `quantity`, `reference_type`, `reference_id`, index `(reference_type, reference_id)`.

Chaque ligne commande avec variante possède donc une **piste d’audit** commande-scoped, exploitable sans nouvelle table si la convention de signes est formalisée.

### Quota réservé restant pour une commande (proposé)

Pour une variante `v` et commande `O` :

```text
reserved_outstanding(O, v) =
  SUM(|quantity|) WHERE type = 'reservation'
  − SUM(quantity)   WHERE type = 'release'
  (filtrer reference_type = Order::class, reference_id = O.id, product_variant_id = v)

Exclure du calcul les types 'out' (commit payé) — le cycle non payé n’utilise que reservation/release.
```

**Plafond métier par ligne :**  
`delta = min(order_item.quantity, reserved_outstanding(O, v))`

- Si `delta === 0` → **no-op** strict (pas de `decrement` agrégat, pas de mouvement `release`).
- Sinon → `inventories.reserved -= delta` + `StockMovement release` avec `quantity = delta` (positif).

**Garantie :** un second `release` pour O ne voit `reserved_outstanding = 0` même si l’agrégat global est > 0.

---

## 4. Comparaison : journal existant vs ledger dédié

| Critère | **A — `stock_movements` (ledger existant)** | **B — Table `order_inventory_allocations`** (nouveau) |
|---------|-----------------------------------------------|--------------------------------------------------------|
| Migration | Aucune | Oui (nouvelle table + statut `active/released/committed`) |
| Backfill | Non — agrégation sur commandes ayant déjà des mouvements | Optionnel ; sinon double écriture période de transition |
| Idempotence | Requête + contrainte applicative ; index unique optionnel sur release « clé métier » difficile sans clé d’idempotence | Ligne par `(order_item_id)` ou `(order_id, variant_id)` — `UPDATE status` idempotent |
| Audit | Déjà en place | Dupliquer ou synchroniser vers `stock_movements` |
| Risque signes historiques | Moyen — normaliser en code + tests | Faible sur nouvelles lignes |
| Effort | **Plus faible** | Plus élevé |

### Recommandation v2 : **Option A** (mouvements existants) + API interne dédiée

Introduire **`InventoryService::releaseForOrderReference()`** (nom indicative) :

1. Entrée : `ProductVariant`, `int $requestedQty`, `Order $order` (ou `reference_type` + `id`).  
2. Dans **une** transaction (appelée depuis `transitionTo` déjà dans transaction commande) :  
   - `lockForUpdate` sur `inventories` (variante).  
   - `reserved_outstanding` recalculé **après** verrous (lecture SQL, pas de cache).  
   - `delta` comme ci-dessus.  
   - Si `delta > 0` : décrément agrégat + `log(release, +delta)`.  
3. Ne **pas** exposer l’ancien `release()` agrégat aux chemins commande (déprécier ou réserver usage admin manuel).

**Option B** : réserver pour une v2.1 si la volumétrie ou les rapports exigent un modèle relationnel plus strict.

**Contrainte unique optionnelle (phase ultérieure, sans backfill) :**  
idempotency key `(order_id, variant_id, transition_id)` dans `reason` ou colonne `idempotency_key` nullable — **hors scope minimal** ; le quota outstanding suffit pour le double `release` classique.

---

## 5. Design recommandé final (v2)

### 5.1 Trois couches

| Couche | Rôle |
|--------|------|
| **1. `OrderInventoryTransitionPolicy`** | Évite le **deuxième appel** `PAYMENT_FAILED` → `CANCELLED` (et documente les autres transitions). |
| **2. `releaseForOrderReference()`** | Delta = **quota commande**, jamais `min(qty, reserved_global)` seul. |
| **3. `OrderService::transitionTo`** | `Order::lockForUpdate()` ; revalidation statut ; boucle items → policy + `releaseForOrderReference` / `commit` inchangé pour `PAID`. |

Correction syntaxe policy :

```php
OrderStatus::CANCELLED => $from !== OrderStatus::PAYMENT_FAILED,
```

### 5.2 Matrice transitions (libération)

| Transition | Libérer quota commande ? |
|------------|---------------------------|
| → `PAYMENT_FAILED` (depuis `PENDING` / `PAYMENT_PENDING`) | Oui (1× effectif via quota) |
| → `CANCELLED` (depuis `PENDING` / `PAYMENT_PENDING`) | Oui |
| `PAYMENT_FAILED` → `CANCELLED` | **Non** (policy) — quota déjà à 0 |
| → `PAID` | `commit()` (hors `release`) |
| Répétition / statut final | Non |

### 5.3 Concurrence

Ordre des verrous : **`orders`** (ligne commande) puis **`inventories`** (variante).

Séquence dans `transitionTo` :

1. `DB::transaction`  
2. `Order::lockForUpdate()` + recharger statut  
3. Valider transition  
4. Pour chaque item : `releaseForOrderReference` sous lock inventaire déjà acquis dans la méthode  

Deux requêtes concurrentes **annulant la même commande** : la seconde voit statut déjà `CANCELLED` → 422 ou no-op (graphe).

Deux `release` concurrents **même commande** (bug client) : second calcul `reserved_outstanding = 0` → pas de décrément agrégat.

### 5.4 `PAYMENT_FAILED` → `PAYMENT_PENDING` (retry paiement)

**État actuel :** transition autorisée dans `OrderStatus` ; **aucun** `reserve()` sur ce passage ; si on libère sur `PAYMENT_FAILED`, le stock redevient vendable sans garde pour cette commande → **survente** possible.

**Décision produit à trancher à l’implémentation** (une des trois, documentée dans la PR) :

| Stratégie | Libération sur échec | Retry `→ PAYMENT_PENDING` |
|-----------|----------------------|---------------------------|
| **S1 — Réserver le cycle d’échec (recommandée pour cohérence)** | **Non** libérer sur `PAYMENT_FAILED` ; libérer uniquement sur `CANCELLED` | Inchangé ; réservation reste active jusqu’à annulation |
| **S2 — Libérer à l’échec, re-réserver au retry** | Oui (quota commande) | Dans `transitionTo` vers `PAYMENT_PENDING` depuis `PAYMENT_FAILED` : `reserve()` si `reserved_outstanding < item.qty` + `assertCanFulfill` |
| **S3 — Interdire le retry** | Oui | Retirer `PAYMENT_PENDING` des transitions depuis `PAYMENT_FAILED` |

**Recommandation v2 : S1** pour le correctif minimal (élimine le risque retry sans migration) **ou S2** si le métier exige libération immédiate à l’échec — **obligatoire** en S2 de coupler `reserve()` au retry.

Si **S1** : ajuster la policy — `shouldRelease` sur `PAYMENT_FAILED` = **false** ; seul `CANCELLED` libère (sauf annulation depuis états sans libération préalable).

Matrice **S1** :

| → `PAYMENT_FAILED` | pas de `release` |
| → `CANCELLED` | `release` (quota commande), y compris depuis `PAYMENT_FAILED` |

Cela **invalide** le chemin audité initial « double release FAILED puis CANCELLED » côté appel — un seul point de libération = `CANCELLED`. Réévaluer les tests en conséquence.

**Matrice hybride (si on conserve libération à l’échec — v1 métier) :** garder release sur `PAYMENT_FAILED` + policy sans release `FAILED→CANCELLED` + **quota commande** (v2 technique).

---

## 6. Compatibilité données historiques (sans backfill)

| Cas | Traitement |
|-----|------------|
| Commandes avec `reservation` + `release` déjà journalés | `reserved_outstanding` dérivé des mouvements — comportement forward cohérent |
| Double `release` historique en base | Ne pas corriger en masse ; rapports d’audit utilisent outstanding par commande |
| Commandes sans mouvement `reservation` (anomalie) | `reserved_outstanding = 0` → pas de libération agrégat ; alerter en log |
| Agrégat `inventories.reserved` désynchronisé | Hors scope : script d’audit séparé ; le fix **ne** recalcule pas l’agrégat rétroactivement |

**Pas de migration obligatoire** pour v2.  
**Pas de backfill** des allocations.

---

## 7. Fichiers à modifier (implémentation future)

| Fichier | Modification |
|---------|--------------|
| `InventoryService.php` | `releaseForOrderReference()` + helper `reservedOutstandingForOrderVariant()` ; chemins commande uniquement via cette API |
| `OrderService.php` | Lock commande ; policy ; appels `releaseForOrderReference` |
| `OrderInventoryTransitionPolicy.php` | **Nouveau** — matrice §5.2 / décision S1 ou hybride |
| `AdminOrderTransitionService.php` | Inchangé (délégation) |
| `PaymentService.php` | Inchangé si transitions via `OrderService` |
| Tests Unit + Feature | Voir §8 |

**Ne pas modifier** le schéma en phase 1 sauf décision explicite d’Option B.

---

## 8. Tests backend requis (v2)

### 8.1 Unitaires — policy + calcul outstanding

- Tous les cas §5.2 (ou S1).  
- `reservedOutstanding` : réservation 1 + release 0 → 1 ; après release 1 → 0.  
- Signes : `reservation` -2 + `release` +1 → outstanding 1.

### 8.2 Feature — isolation entre commandes (**nouveau, critique**)

| Test | Scénario | Assertion |
|------|----------|-----------|
| `test_double_release_order_a_does_not_affect_order_b` | Même variante : commande A et B (1 unité). Annuler / libérer A. Appeler **encore** `releaseForOrderReference` pour A (simuler bug ou transition dupliquée). | `reserved` agrégat **reste 1** (B intact) ; outstanding(A)=0 ; outstanding(B)=1 |
| `test_payment_failed_then_cancel_single_effective_release` | Selon policy S1 ou hybride | Un seul delta agrégat ; mouvements cohérents |
| `test_two_orders_same_variant_independent_cancel` | A et B annulées | Agrégat `reserved` = 0 ; 1 release chacune par commande |
| `test_release_skips_when_outstanding_zero` | Après libération complète | Aucun nouveau `stock_movements` ; agrégat inchangé |

### 8.3 Feature — retry paiement (si S2)

- `PAYMENT_FAILED` → `PAYMENT_PENDING` : `reserved_outstanding` remonte ; `assertCanFulfill` si stock insuffisant → 422.

### 8.4 Régression

- `E2ePurchaseFlowApiTest::test_full_purchase_then_cancel_releases_reserved_stock`  
- `OrderApiTest::test_successful_order_converts_cart_and_reserves_stock`

---

## 9. Plan d’implémentation (phases)

1. **Helper outstanding** + tests unitaires (lecture `stock_movements` uniquement).  
2. **`releaseForOrderReference`** + test double release A/B.  
3. **Policy** (choix S1 vs hybride documenté en PR).  
4. **`transitionTo`** lock + câblage.  
5. **Décision `PAYMENT_FAILED` → `PAYMENT_PENDING`** (S1/S2/S3) + tests associés.  
6. Revue données prod (lecture seule) — pas de backfill.

---

## 10. Critères d’acceptation (Definition of Done)

1. Libération répétée pour la **même** commande ne modifie pas `inventories.reserved` quand outstanding commande = 0, **même si** l’agrégat > 0.  
2. Deux commandes sur la même variante : libération de l’une n’altère pas le quota de l’autre (test §8.2 obligatoire).  
3. Chemin `PAYMENT_FAILED` → `CANCELLED` : au plus **un** effet net sur l’agrégat (policy + quota).  
4. Journal : `release.quantity` = delta réel libéré pour cette commande.  
5. PHPUnit vert ; note PR sur S1/S2/S3 et convention signes mouvements.

---

## 11. Risques résiduels

1. **`PAID` → `CANCELLED`** : réappro physique (`return` / `adjust`) — sujet distinct.  
2. **Désynchronisation historique** agrégat vs somme des outstanding — audit outillage, pas ce PR.  
3. **Performance** : agrégation SQL par release — acceptable (index `reference_type, reference_id`) ; surveiller si volumétrie forte.  
4. **Option B** non retenue en v2 : si règles métier se complexifient, migration ledger dédié sans backfill obligatoire (nouvelles commandes seulement).

---

## 12. Synthèse v2 (relecture avant implémentation)

| Élément | Décision |
|---------|----------|
| **Problème critique** | `min(qty, reserved_global)` peut libérer le réservé d’**une autre** commande. |
| **Design final** | Quota **`reserved_outstanding(order, variant)`** depuis `stock_movements` + **`releaseForOrderReference()`** + policy transitions + lock commande. |
| **Ledger** | Réutiliser **`stock_movements`** (Option A) ; pas de nouvelle table en phase 1. |
| **Retry paiement** | Trancher **S1** (recommandé minimal) ou **S2** (re-`reserve` obligatoire) — voir §5.4. |
| **Migration / backfill** | **Aucun** requis pour le correctif. |
| **Tests bloquants** | **`test_double_release_order_a_does_not_affect_order_b`** + scénarios outstanding |

---

*Document de planification — révision v2 READ-ONLY ; aucun code applicatif ni donnée modifié.*