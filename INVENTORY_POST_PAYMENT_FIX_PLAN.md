# Plan de correction post-paiement — Inventaire / Commandes / Paiements (AUROUS)

**Projet :** `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Date :** 2026-12-05  
**Méthode :** audit **READ-ONLY** (inspection code + tests existants, **aucune** exécution de tests/migrations sur données locales)  
**Contexte :** correctif **S1** validé pour le cycle **non payé** ; revue finale [`INVENTORY_DOUBLE_RELEASE_FINAL_REVIEW.md`](./INVENTORY_DOUBLE_RELEASE_FINAL_REVIEW.md) — verdict **PARTIAL** (risque **P1** `PAID → CANCELLED`).

---

## Verdict (avant implémentation)

| Élément | État |
|---------|------|
| Cycle non payé (S1) | **Acceptable** tel quel |
| Cycle post-paiement + annulation / remboursement | **Non sûr** — correction **obligatoire** avant exposition réelle de `PAID → CANCELLED` (client + admin) |
| Concurrence `releaseForOrderReference` | **Partiellement** mitigé via verrou commande ; fenêtre **P2** si appel direct |
| Remboursement PSP | **Découplé** de l’inventaire (pas de service métier `Refund` branché sur `OrderService`) |

**Conditions nécessaires avant merge d’un correctif post-paiement :**

1. Politique métier validée (annulation payée ≠ remise en vente automatique ; remboursement ≠ retour physique).
2. Formule de solde journalière incluant la **consommation** (`out`) ou équivalent ledger à `PAID`.
3. Tests **P1** listés en §5 passants en CI (SQLite/MySQL test).
4. Revue admin : `isCancellable()` et transitions depuis états expédition.

---

## 1. Diagnostic confirmé (avec références)

### 1.1 Signification d’un mouvement `out`

| Aspect | Comportement actuel |
|--------|---------------------|
| Déclenchement | `OrderService::transitionTo` lorsque la cible est `PAID` → `InventoryService::commit()` par ligne commande |
| Agrégat `inventories` | `quantity -= qty` ; `reserved -= min(qty, reserved)` ; synchro `product_variants.stock` et `products.stock_status` |
| Journal `stock_movements` | `type = out`, `quantity = -qty` (négatif), `reference_type/id` = commande |
| Sémantique métier | **Sortie définitive** du stock physique (vente encaissée) ; la réservation n’est plus « en attente » côté agrégat, mais le journal **garde** les lignes `reservation` sans contre-partie `release` ni « solde » |

Références :

```139:153:backend/app/Domains/Inventory/Services/InventoryService.php
    /**
     * Sortie définitive : la réservation devient une décrémentation réelle.
     */
    public function commit(ProductVariant $variant, int $quantity, string $referenceType, ?int $referenceId = null): void
    {
        DB::transaction(function () use ($variant, $quantity, $referenceType, $referenceId): void {
            $inventory = $this->lockedInventory($variant);
            $inventory->decrement('quantity', $quantity);
            $inventory->decrement('reserved', min($quantity, $inventory->reserved));
            // ...
            $this->log($variant, StockMovement::TYPE_OUT, -$quantity, $fresh, $referenceType, $referenceId);
        });
    }
```

```218:227:backend/app/Domains/Orders/Services/OrderService.php
                if ($target === OrderStatus::PAID) {
                    $this->inventory->commit($item->variant, $item->quantity, Order::class, $locked->getKey());
                } elseif ($this->inventoryPolicy->shouldReleaseUncommittedReservation($current, $target)) {
                    $this->inventory->releaseForOrderReference(
                        $item->variant,
                        $item->quantity,
                        Order::class,
                        $locked->getKey(),
                    );
                }
```

Types de mouvements définis : `in`, `out`, `adjustment`, `reservation`, `release` — **pas** de `return` dédié (`StockMovement.php` l.17-25).

### 1.2 Solde « outstanding » réservation (lacune P1)

`reservedOutstandingForOrderVariant()` ne somme que `reservation` et `release` — **pas** `out` :

```84:104:backend/app/Domains/Inventory/Services/InventoryService.php
    public function reservedOutstandingForOrderVariant(
        int $orderId,
        int $productVariantId,
        string $referenceType,
    ): int {
        $reserved = (int) StockMovement::query()
            // ...
            ->where('type', StockMovement::TYPE_RESERVATION)
            ->sum(DB::raw('ABS(quantity)'));

        $released = (int) StockMovement::query()
            // ...
            ->where('type', StockMovement::TYPE_RELEASE)
            ->sum('quantity');

        return max(0, $reserved - $released);
    }
```

**Conséquence numérique typique** (1 unité, état cohérent après paiement) :

- Avant `PAID` : `quantity=10`, `reserved=1`, journal `reservation` 1 → outstanding journal = **1**.
- Après `commit` : `quantity=9`, `reserved=0`, journal inchangé côté `reservation`/`release` → outstanding journal = **toujours 1**.
- Si `CANCELLED` ensuite : policy active la libération (`OrderInventoryTransitionPolicy` l.21) → `releaseForOrderReference` lit outstanding=1, **décrémente encore `reserved` de 1** alors qu’il est déjà à 0 → risque **`reserved` négatif** et **sur-stock vendable** (`available = quantity - reserved` artificiellement gonflé) sans remettre le stock physique (`quantity` reste à 9).

### 1.3 Politique S1 et paramètre `$from` ignoré

```15:22:backend/app/Domains/Orders/Services/OrderInventoryTransitionPolicy.php
    public function shouldReleaseUncommittedReservation(OrderStatus $from, OrderStatus $target): bool
    {
        if ($target === OrderStatus::PAID) {
            return false;
        }

        return $target === OrderStatus::CANCELLED;
    }
```

Toute annulation déclenche une tentative de **release de réservation non commitée**, **y compris** depuis `PAID`, `PROCESSING`, `SHIPPED` (tous autorisés vers `CANCELLED` dans le graphe).

### 1.4 `PAID → CANCELLED` autorisé

- Graphe : `OrderStatus::PAID => [..., self::CANCELLED, ...]` (`OrderStatus.php` l.30).
- Client : `Order::isCancellable()` = `canTransitionTo(CANCELLED)` — **vrai pour `PAID`** (`Order.php` l.130-132) ; API `POST .../cancel` (`OrderPolicy` l.17-19).
- Admin : `REFUNDED` interdit comme cible (`AdminOrderTransitionService` l.18-21), mais **`CANCELLED` reste autorisé** depuis `PAID` → même `transitionTo` et même politique inventaire.

`PAID` côté admin n’est pas posé par le back-office (bloqué) : le paiement passe par `PaymentService::handleWebhook` → `transitionTo(PAID)` (`PaymentService.php` l.155-157).

### 1.5 Paiements et remboursements

| Sujet | Constat |
|-------|---------|
| Encaissement | Webhook / initiate → `OrderStatus::PAID` + `paid_total` ; inventaire : **`commit` uniquement** |
| Échec paiement | `PAYMENT_FAILED` — **aucun** inventaire (S1 OK) |
| Remboursement PSP | Méthodes `refund()` sur gateways (Stripe/PayPal/CMI) + modèle `Refund` — **aucun** appel trouvé vers `OrderService::transitionTo(REFUNDED)` dans `backend/app` |
| `REFUNDED` commande | Statut existe dans le graphe ; transition **bloquée** pour l’admin ; pas d’effet inventaire dans `transitionTo` |
| `PaymentStatus::fromOrderStatus` | `CANCELLED` → affichage **UNPAID** (l.37) malgré un éventuel `paid_total` > 0 — sujet UX/comptable **P3**, hors inventaire |

### 1.6 Restockage / retour produit

- **Pas** de flux « retour client → restock » branché sur les commandes.
- Réappro possible uniquement via **`InventoryService::adjust()`** (`TYPE_ADJUSTMENT`, référence `manual`) — action admin manuelle, hors commande.
- **Aucune** obligation métier encodée : remboursement financier ≠ entrée stock.

### 1.7 Concurrence (P2)

Dans `releaseForOrderReference()` :

1. L.116 : lecture `outstanding` (requêtes sur `stock_movements` **sans** verrou inventaire).
2. L.124 : `lockedInventory()` → `lockForUpdate` sur `inventories`.

Mitigation actuelle : `transitionTo` verrouille d’abord la **commande** (l.184), ce qui sérialise deux annulations sur la **même** commande. Risque résiduel : **double appel direct** à `releaseForOrderReference` (hors verrou commande) ou futures routes admin parallèles.

`commit()` ouvre une **sous-transaction** (`DB::transaction` interne) alors que `transitionTo` est déjà transactionnel — correct en Laravel (savepoints), mais à préserver lors du refactor (éviter deadlocks / double commit).

### 1.8 Données historiques

| Scénario | Effet sur outstanding | Risque |
|----------|------------------------|--------|
| Commandes **payées** avant prise en compte de `out` dans le solde | outstanding > 0 après `commit` | Annulation future pourrait **sur-libérer** l’agrégat (P1) |
| Commandes **non payées** avec `release` « fantômes » pré-fix S1 | `released` gonflé → outstanding **sous-estimé** | Annulation **ne** restaure pas tout le `reserved` agrégat (sous-libération) — **moins grave** que sur-stock |
| Mouvements `release` post-fix (delta réel) | Cohérents avec S1 | OK |

---

## 2. Matrice des transitions (recommandée)

Légende inventaire :

- **R** = `reserve` (création commande)
- **Rel** = `releaseForOrderReference` (quota journal non consommé)
- **C** = `commit` (`out`)
- **—** = aucune action inventaire automatique
- **RS*** = restock explicite (futur flux ou `adjust` / `in` lié à retour contrôlé)

### 2.1 Statuts commande (cœur du graphe)

| De \ Vers | PENDING | PAYMENT_PENDING | PAYMENT_FAILED | PAID | CANCELLED | REFUNDED |
|-----------|---------|-----------------|----------------|------|-----------|----------|
| **PENDING** | — | — | — | **R** puis **C**¹ | **Rel** | — |
| **PAYMENT_PENDING** | — | — | — | **C** (R déjà fait) | **Rel** | — |
| **PAYMENT_FAILED** | — | — (R conservé) | — | **C** | **Rel** | — |
| **PAID** | — | — | — | — | **—**² (pas **Rel**) | **—**³ |
| **PROCESSING / SHIPPED / DELIVERED** | — | — | — | — | **—**² | **—**³ |
| **CANCELLED / REFUNDED** | — | — | — | — | — | — |

¹ Transition directe `PENDING → PAID` possible dans le graphe ; en pratique souvent via webhook après `PAYMENT_PENDING`.  
² Annulation après encaissement : **ne pas** appeler `releaseForOrderReference`. Restock **uniquement** via processus séparé (retour entrepôt confirmé).  
³ Remboursement financier : **pas** de mouvement stock par défaut ; restock optionnel **RS*** si politique « retour accepté ».

### 2.2 Vue « statut paiement » dérivé (`PaymentStatus`)

| Statut commande | PaymentStatus affiché | Inventaire typique |
|-----------------|----------------------|-------------------|
| PENDING | UNPAID | R |
| PAYMENT_PENDING | PENDING | R maintenu |
| PAYMENT_FAILED | FAILED | R maintenu |
| PAID … DELIVERED | PAID | C effectué à PAID |
| CANCELLED (jamais payée) | UNPAID | Rel |
| CANCELLED (après PAID) | UNPAID⁴ | C déjà fait ; **pas** Rel |
| REFUNDED | REFUNDED | C déjà fait ; **pas** Rel auto |

⁴ Incohérence actuelle affichage / `paid_total` — traiter en produit (**P3**), pas bloquant pour le fix inventaire.

### 2.3 Matrice technique cible (actions)

| Événement | Condition | Action inventaire |
|-----------|-----------|-------------------|
| Création commande | toujours | **R** |
| → PAID | 1ʳᵉ fois | **C** (+ solde journal, voir §4) |
| → CANCELLED | statut source **non payé** (`!$from->isPaid()` et jamais `commit` pour la ligne) | **Rel** |
| → CANCELLED | après **C** | **aucune** |
| → REFUNDED | toujours | **aucune** (sauf workflow retour) |
| Retour entrepôt (futur) | ticket / statut retour validé | **RS*** (`in` ou `adjust` référencé commande) |

---

## 3. Politique métier recommandée (justification)

1. **Réservation** = engagement stock **avant** paiement ; libération à l’annulation **tant que** la vente n’est pas consommée (`commit`).
2. **`commit` / `out`** = vente réalisée ; le stock physique quitte le disponible ; le quota « réservé commande » ne doit **plus** être libérable via `release`.
3. **Annulation après paiement** (avant expédition) = statut commande + éventuellement remboursement PSP / manuel — **pas** de remise automatique en rayon : l’article peut ne jamais avoir quitté l’entrepôt ou au contraire déjà être préparé ; seul un **retour confirmé** doit augmenter `quantity`.
4. **Remboursement** (`REFUNDED`) = flux financier ; **ne pas** supposer retour physique (commande annulée en transit, geste commercial, partiel, etc.).
5. **Restock** = opération explicite (admin ou futur module retours), traçable dans `stock_movements`, idempotente par retour/RMA.

Cette politique aligne l’agrégat (`quantity`, `reserved`) et le journal (`reservation` / `release` / `out` / éventuellement `in`).

---

## 4. Plan technique détaillé (sans nouvelle table si possible)

### 4.1 P1 — Étanchéité post-`commit`

**Option A (recommandée) — Solde journal étendu + policy**

1. Étendre le calcul du quota libérable (renommer conceptuellement en `releasableReservationForOrderVariant` ou équivalent) :

   ```
   consumé = SUM(ABS(quantity)) WHERE type = 'out' AND reference = commande × variante
   outstanding = MAX(0, SUM(reservation) - SUM(release) - consumé)
   ```

   Compatible **commandes historiques** : toute commande déjà payée avec des `out` verra outstanding → 0 sans migration.

2. **`OrderInventoryTransitionPolicy`** : `shouldReleaseUncommittedReservation` = `target === CANCELLED` **et** `! $from->isPaid()` **et** optionnellement `!in_array($from, post-fulfillment)` — ou déléguer à `outstanding > 0` **après** formule ci-dessus pour robustesse (couvre `PAID` si oubli policy).

3. **`releaseForOrderReference`** : si `delta <= 0` après solde étendu → no-op (déjà partiellement vrai).

**Option B — Écriture ledger à `PAID`**

- À chaque `commit`, écrire aussi un `release` de même delta que la portion réservée consommée (fermeture explicite `reservation` → `release` + `out`).
- Avantage : outstanding actuel inchangé ; inconvénient : **double écriture** et risque de désalignement si `commit` partiel.

**Option C — Interdire `PAID → CANCELLED` côté produit**

- Réduire le graphe + `isCancellable()` — **ne remplace pas** le fix ledger si `PROCESSING → CANCELLED` ou données historiques.

**Recommandation : A + garde policy (défense en profondeur).**

### 4.2 P1 — `commit` dans la transaction parente

- Retirer ou paramétrer la sous-transaction de `commit()` lorsqu’appelé depuis `transitionTo` (méthode `commitInTransaction` déjà sous lock) pour un rollback unique commande + stock.
- Conserver `lockForUpdate` sur la même ligne `inventories` que `release`.

### 4.3 P2 — Outstanding après verrou inventaire

Refactor `releaseForOrderReference` :

```
lockedInventory(variant)
outstanding = releasableReservationForOrderVariant(...)  // relecture sous même transaction DB
delta = min(requested, outstanding)
if (delta > 0) { decrement reserved; log release }
```

Pour fermer la fenêtre TOCTOU sur appels directs :

- Documenter que l’appelant doit être dans une transaction et, idéalement, détient le verrou commande.
- Optionnel : `SELECT ... FROM stock_movements` avec stratégie « lecture après lock inventaire » suffit si les écritures `release`/`reservation` pour **d’autres commandes** sur la même variante ne modifient pas le filtre `reference_id` de la commande courante (vrai aujourd’hui).

**Ordre des verrous** : conserver **commande puis inventaire** dans `transitionTo` pour éviter deadlocks avec d’autres flux futurs.

### 4.4 P2 — Remboursements et restock (évolution)

1. Introduire un **`RefundService`** (ou équivalent) qui :
   - appelle le gateway `refund()` ;
   - persiste `Refund` ;
   - `transitionTo(REFUNDED)` **sans** effet inventaire par défaut.
2. Introduire **`restockForOrderReturn(Order, lines, actor)`** :
   - vérifie statut retour / expédition ;
   - `TYPE_IN` ou `adjust` avec `reference_type` = `Order::class`, `reference_id` = commande ;
   - idempotence par somme des `in` déjà liés à la commande × variante.

**Hors scope minimal P1** — planifier en **P2/P3** selon roadmap produit.

### 4.5 P3 — Produit / API

- Revoir `isCancellable()` : souvent **interdire** annulation client après `PAID` ou après `PROCESSING`.
- Aligner `PaymentStatus` pour `CANCELLED` si `paid_total > 0` (ex. « Remboursement en attente »).

### 4.6 Compatibilité historique (checklist implémentation)

- [ ] Script de lecture seule (ou requête admin) : commandes `PAID`/`CANCELLED` avec `out` + `release` sur même `reference_id` → détecter anomalies `reserved` négatif.
- [ ] Ne **pas** rejouer `release` en masse sur l’historique sans analyse.
- [ ] Tests avec journal simulant pré-fix (double `release` fantôme) pour valider **sous-libération** acceptée.

---

## 5. Tests à ajouter (ne pas exécuter sur DB locale prod ; PHPUnit env `testing` uniquement)

### P1

| ID | Scénario | Assertions clés |
|----|----------|-----------------|
| T1 | `PENDING` → `PAID` (webhook simulé ou `transitionTo`) → `CANCELLED` | `reserved` inchangé vs post-PAID ; **0** nouveau `release` ; `quantity` reste diminué ; outstanding journal = 0 |
| T2 | Même flux via **API client** `POST /cancel` sur commande payée | Idem T1 ou 403 si produit interdit annulation post-PAID |
| T3 | `PAID` → `releaseForOrderReference` direct | `delta === 0`, pas de mouvement `release` |
| T4 | Jeu de mouvements synthétiques : `reservation` + `out` sans `release` | Helper outstanding étendu = 0 |

### P2

| ID | Scénario | Assertions clés |
|----|----------|-----------------|
| T5 | `PAID` → `REFUNDED` (transition directe service) | Aucun mouvement `release`/`in` ; stock physique inchangé |
| T6 | Deux **lignes** même `product_variant_id`, annulation non payée | 1 ou N appels `release` ; somme `release.quantity` = somme réservations ; `reserved` agrégat cohérent |
| T7 | Deux commandes, même variante, annulations concurrentes | `reserved` final correct ; pas de double release par commande (test parallèle si infra CI le permet) |
| T8 | `releaseForOrderReference` ×2 séquentiel sans verrou commande | 2ᵉ appel delta 0 (après fix : relecture sous lock) |

### P3

| ID | Scénario | Assertions clés |
|----|----------|-----------------|
| T9 | Journal historique : `released` gonflé (pré-fix) + annulation | Comportement documenté (sous-libération agrégat) |
| T10 | `restockForOrderReturn` (quand implémenté) | `in` idempotent ; pas d’effet sur `REFUNDED` seul |
| T11 | `adjust` manuel | Toujours sans lien commande ; pas de régression |

Fichiers cibles : `OrderInventoryTransitionTest.php`, nouveau test unitaire sur le helper de solde, éventuellement test Feature paiement + annulation.

---

## 6. Risques résiduels et priorités

| ID | Priorité | Risque | Mitigation |
|----|----------|--------|------------|
| P1-a | **P1** | Sur-libération agrégat après `commit` | Solde journal + policy |
| P1-b | **P1** | Client annule commande payée via API | Policy + éventuellement graphe / `isCancellable` |
| P2-a | **P2** | TOCTOU outstanding | Relecture post-`lockForUpdate` |
| P2-b | **P2** | Remboursement sans service unifié | `RefundService` découplé stock |
| P2-c | **P2** | Besoin restock sans module retour | `TYPE_IN` référencé commande |
| P3-a | **P3** | `PaymentStatus` CANCELLED vs `paid_total` | Affichage / reporting |
| P3-b | **P3** | `release()` legacy public | `@internal` / restriction |

---

## 7. Synthèse implémentation (ordre suggéré)

1. **P1** — Formule outstanding incluant `out` + policy `CANCELLED` seulement si releasable > 0 / `!isPaid()` source.
2. **P1** — Tests T1–T4.
3. **P2** — Relecture outstanding après lock inventaire + T7–T8.
4. **P2/P3** — Produit annulation client post-PAID ; `RefundService` ; restock explicite.
5. **P3** — Audit données historiques (lecture seule) avant batch correctif manuel éventuel.

---

## 8. Confirmation READ-ONLY

**Aucun fichier applicatif** (`backend/`, `frontend/`, etc.) **n’a été modifié** pour produire ce plan.  
**Aucune donnée MySQL** n’a été lue en écriture, **aucune** migration, seeder, test PHPUnit ou commande artisan destructive **n’a été exécutée** dans le cadre de cet audit.  
Seul le fichier de livrable **`INVENTORY_POST_PAYMENT_FIX_PLAN.md`** a été créé à la racine du projet.