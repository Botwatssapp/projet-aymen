# Audit final READ-ONLY — Correctif `INVENTORY_POST_PAYMENT_FIX`

**Projet :** AUROUS — `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Référence implémentation :** [`INVENTORY_POST_PAYMENT_FIX_REPORT.md`](./INVENTORY_POST_PAYMENT_FIX_REPORT.md)  
**Date :** 2026-12-05  
**Méthode :** lecture du code source et des fichiers de tests uniquement — **aucune** exécution de migration, seeder, PHPUnit, ni modification applicative ou de données MySQL.

---

## Verdict global : **PASS**

Le code en dépôt **correspond** au rapport d’implémentation sur le périmètre P1 + verrouillage P2. Les invariants métier ciblés (S1 conservé, post-paiement sans `release`, ledger incluant `out`, verrou inventaire avant solde journal) sont **codés et testés** de façon cohérente. Des écarts **mineurs** (formulation du rapport, lecture `outstanding` non verrouillée dans `OrderService`, lacunes de tests feature sur `PROCESSING`→`CANCELLED` et concurrence parallèle) justifient des mentions **PARTIAL** sur quelques critères, sans invalider le correctif pour mise en production du cycle inventaire décrit.

---

## 1. Correspondance code ↔ rapport

| Critère | Verdict | Preuve / écart |
|---------|---------|----------------|
| Fichiers listés dans le rapport | **PASS** | Les 5 chemins (3 `app/` + 2 tests) contiennent bien les changements décrits. Aucun autre fichier `app/` modifié pour ce correctif (hors tests). |
| Formule outstanding | **PASS** | `InventoryService::reservedOutstandingForOrderVariant()` l.95-107 : `max(0, reserved - released - consumed)` avec filtres `reference_type`, `reference_id`, `product_variant_id`. |
| Policy post-PAID | **PASS** | `OrderInventoryTransitionPolicy` l.22-30 : `CANCELLED` + `!$from->isPaid()`. |
| Garde-fou `OrderService` | **PASS** | `OrderService::transitionTo()` l.221-228 : `outstanding <= 0` → `continue`. |
| Verrou avant ledger dans `releaseForOrderReference` | **PASS** | l.120 puis l.122 : `lockedInventory()` avant `reservedOutstandingForOrderVariant()`. |
| `commit()` sous-transaction | **PASS** | `InventoryService::commit()` l.149 : `DB::transaction(...)` inchangé, appelé depuis `transitionTo` l.219. |
| Formulation rapport / `isPaid()` | **PARTIAL** | Le rapport dit que « `isPaid()` couvre les quatre premiers ; `DELIVERED` est explicite dans les tests ». En réalité `OrderStatus::isPaid()` (**l.48-50** de `OrderStatus.php`) inclut **déjà** `DELIVERED`. La policy n’a pas de branche séparée : un seul test unitaire liste les quatre états — **équivalent fonctionnel**, wording du rapport légèrement imprécis. |
| Résultats tests 125 / frontend 67 | **PARTIAL** | Cet audit **n’a pas réexécuté** la suite (contrainte utilisateur sur MySQL). Les méthodes T1–T8 et S1 sont **présentes** dans les fichiers de tests ; la conformité d’exécution repose sur le rapport d’implémentation. |

---

## 2. `InventoryService`

| Point | Verdict | Fichier / méthode | Preuve |
|-------|---------|-------------------|--------|
| Signe `reservation` | **PASS** | `reserve()` l.64 | `log(..., TYPE_RESERVATION, -$quantity, ...)`. Agrégation : `SUM(ABS(quantity))` l.97. |
| Signe `release` | **PASS** | `releaseForOrderReference()` l.132-135 | `quantity = $delta` (> 0). Agrégation : `SUM(quantity)` l.101. |
| Signe `out` | **PASS** | `commit()` l.157 | `TYPE_OUT, -$quantity`. Agrégation : `SUM(ABS(quantity))` l.105. |
| Isolation par commande × variante | **PASS** | `reservedOutstandingForOrderVariant()` l.90-93 | Trois requêtes avec mêmes filtres ; pas de fuite inter-commandes. |
| Legacy `release()` | **PARTIAL** | `release()` l.71-78 | Toujours public ; **aucun** appel dans `backend/app` hors `InventoryService` (recherche `->release(` / `inventory->release` → seul `releaseForOrderReference` dans `OrderService`). Risque de régression manuelle future. |
| `adjust` / restock auto | **PASS** | — | Pas d’appel depuis transitions commande ; pas de restock sur `CANCELLED` / `REFUNDED`. |

---

## 3. `OrderInventoryTransitionPolicy`

| Point | Verdict | Méthode | Preuve |
|-------|---------|---------|--------|
| S1 : pas de release sur cible `PAYMENT_FAILED` | **PASS** | `shouldReleaseUncommittedReservation` | Cible ≠ `CANCELLED` → `false` (l.22-24). |
| S1 : release sur `CANCELLED` depuis non payé | **PASS** | idem | `PAYMENT_FAILED` ∉ `isPaid()` → `true` si cible `CANCELLED` (l.30). |
| Post-paiement : pas de release sur `CANCELLED` | **PASS** | idem l.26-28 | `PAID`, `PROCESSING`, `SHIPPED`, `DELIVERED` ∈ `isPaid()` → `false`. |
| Paramètre `$from` utilisé | **PASS** | — | Contrairement à S1 initial, `$from->isPaid()` est bien pris en compte. |

---

## 4. `OrderService::transitionTo()`

| Point | Verdict | Lignes | Preuve |
|-------|---------|--------|--------|
| Verrou commande d’abord | **PASS** | 183-184 | `Order::lockForUpdate()`. |
| `PAID` → `commit` | **PASS** | 218-219 | Par ligne, `Order::class` + `order_id`. |
| `CANCELLED` → policy + outstanding + release | **PASS** | 220-236 | Enchaînement conforme au rapport. |
| `REFUNDED` | **PASS** | 213-237 | Aucune branche inventaire pour `REFUNDED` (ni commit ni release). |
| Chemins contournant la policy | **PASS** | — | Seuls `reserve` (création) et `transitionTo` touchent l’inventaire commande dans `Domains/Orders`. `PaymentService` délègue à `transitionTo`. |

---

## 5. Transitions inventaire (analyse statique)

| Transition | Effet inventaire attendu | Verdict | Chemin code |
|------------|--------------------------|---------|-------------|
| `PAYMENT_FAILED` (cible) | Aucun | **PASS** | Policy : cible ≠ `CANCELLED` → pas de release ; pas de `commit`. |
| `PAYMENT_FAILED` → `PAYMENT_PENDING` | Aucun | **PASS** | Policy `false` ; boucle inventaire inactive. Test : `test_payment_failed_to_payment_pending_does_not_add_reservation`. |
| `PAYMENT_FAILED` → `CANCELLED` | `releaseForOrderReference` si outstanding > 0 | **PASS** | Policy `true` ; tests `test_payment_failed_to_cancelled_creates_single_release`. |
| `PAID` → `CANCELLED` | Aucun release ; `commit` déjà fait à entrée en `PAID` | **PASS** | Policy `false` (`$from->isPaid()`). Même si appel release, ledger `consumed` + T1/T2/T3. |
| `PROCESSING` → `CANCELLED` | Aucun release | **PASS** | Policy : `PROCESSING->isPaid()` → `false`. |
| `SHIPPED` → `CANCELLED` | Aucun release | **PASS** | Idem `isPaid()`. |
| `DELIVERED` → `CANCELLED` | Aucun release | **PASS** | `DELIVERED` ∈ `isPaid()` (enum l.50) ; test unitaire l.61. **Pas** de test feature dédié. |

**Note :** le graphe `OrderStatus` autorise toujours ces annulations métier ; seuls les effets stock inappropriés sont neutralisés — conforme au plan.

---

## 6. Formule `outstanding`

**Verdict : PASS**

```107:107:backend/app/Domains/Inventory/Services/InventoryService.php
        return max(0, $reserved - $released - $consumed);
```

Cohérent avec les signes réels des écritures (`reservation` / `out` négatifs, `release` positif). Commandes historiques payées avec lignes `out` : `consumed` absorbe le quota sans backfill (comportement attendu du rapport).

---

## 7. Transactions et verrouillage

| Point | Verdict | Détail |
|-------|---------|--------|
| `lockForUpdate` avant calcul dans `releaseForOrderReference` | **PASS** | l.120-122. |
| Décrément + `log` après calcul, sans nouvelle transaction interne | **PASS** | l.130-139 ; s’exécute dans la transaction de `transitionTo` quand appelé depuis là. |
| Ordre verrous commande → inventaire | **PASS** | `transitionTo` l.184 puis l.231 → `lockedInventory`. |
| Lecture `outstanding` dans `OrderService` avant verrou inventaire | **PARTIAL** | l.221-225 : optimisation / garde-fou **sans** lock ; la décision finale repose sur `releaseForOrderReference` (relecture sous lock). Risque : `continue` prématuré si lecture stale **avant** lock — atténué car double annulation même commande sérialisée par verrou commande ; cas extrême données historiques `outstanding` journal = 0 mais `reserved` agrégat > 0 déjà documenté (sous-libération, pas sur-stock). |
| `commit()` savepoint | **PASS** | Transaction imbriquée ; non supprimée, aligné rapport. Rollback global `transitionTo` en cas d’échec après ouverture savepoint — comportement Laravel standard (non réexécuté ici). |

---

## 8. Deadlock

**Verdict : PASS** (risque faible, analyse statique)

- Chemin nominal : verrou **une** ligne `orders`, puis **une** ligne `inventories` par variante, ordre fixe.
- Deux commandes distinctes sur la même variante : deux verrous commande différents, contention séquentielle sur la même ligne inventaire — pas de cycle commande↔inventaire inversé dans le code actuel.
- **Risque résiduel :** futur code verrouillant inventaire avant commande, ou appels longs tenant le verrou commande + inventaire — hors périmètre actuel.

---

## 9. Appels directs à `releaseForOrderReference()`

| Source | Contourne policy ? | Verdict |
|--------|-------------------|---------|
| `OrderService::transitionTo` | Non (policy en amont) | **PASS** |
| Tests / usage direct (`OrderInventoryTransitionTest`) | Oui | **PARTIAL** |
| `backend/app` production | Aucun autre appelant | **PASS** |

**Preuve contournement maîtrisé :** après `commit`, `reservedOutstandingForOrderVariant` inclut `consumed` → `delta = 0` (test T3). Sur commande non payée, appel direct reste **intentionnel** pour libérer le quota ledger (tests S1 T8, double release).

La policy n’est **pas** répliquée dans `InventoryService` — la sécurité post-PAID repose sur le ledger + policy dans `OrderService`. C’est cohérent avec le design.

---

## 10. Couverture tests T1–T8 et S1

### Tests post-paiement (présence dans `OrderInventoryTransitionTest.php`)

| ID | Méthode | Verdict présence | Couverture fonctionnelle (lecture du test) |
|----|---------|------------------|---------------------------------------------|
| T1 | `test_t1_pending_paid_cancelled_...` | **PASS** | PAID puis CANCELLED, `reserved` / `release` / `quantity`. |
| T2 | `test_t2_api_cancel_after_paid_...` | **PASS** | API client cancel post-PAID. |
| T3 | `test_t3_direct_release_after_commit_...` | **PASS** | Appel direct, delta 0. |
| T4 | `test_t4_reservation_and_out_...` | **PASS** | Outstanding helper = 0 après commit. |
| T5 | `test_t5_paid_to_refunded_...` | **PASS** | Compteurs mouvements inchangés. |
| T6 | `test_t6_two_order_lines_same_variant_...` | **PASS** | 2 lignes + 2 réservations, release total = 2. |
| T7 | `test_t7_two_orders_same_variant_...` | **PASS** | Isolation A/B (proche de `test_two_independent_cancels`). |
| T8 | `test_t8_sequential_direct_release_...` | **PASS** | Idempotence séquentielle. |

### Tests S1 (présence)

| Test | Verdict |
|------|---------|
| `test_payment_failed_does_not_release_inventory` | **PASS** |
| `test_payment_failed_to_payment_pending_does_not_add_reservation` | **PASS** |
| `test_payment_failed_to_cancelled_creates_single_release` | **PASS** |
| `test_duplicate_release_for_same_order_is_noop` | **PASS** |
| `test_double_release_on_order_a_does_not_affect_order_b` | **PASS** |
| `test_two_independent_cancels_on_same_product` | **PASS** |
| `test_repeat_cancel_does_not_duplicate_movements` | **PASS** |
| `test_invalid_transition_rolls_back_inventory_side_effects` | **PASS** |

### Policy unitaire (`OrderInventoryTransitionPolicyTest`)

4 méthodes dont `test_cancelled_from_paid_lifecycle_does_not_release` — **PASS**.

### Lacunes de couverture (audit)

| Lacune | Verdict |
|--------|---------|
| Feature test `PROCESSING` / `SHIPPED` / `DELIVERED` → `CANCELLED` | **PARTIAL** | Couvert par tests **unitaires** policy uniquement. |
| Concurrence **parallèle** (multi-processus) | **PARTIAL** | Non testé ; mitigations verrou commande + lock inventaire jugées suffisantes pour P2 actuel. |
| Test unitaire isolé `reservedOutstandingForOrderVariant` avec jeux de mouvements synthétiques (historique pré-fix) | **PARTIAL** | T4 couvre le cas nominal post-commit ; pas de scénario « releases fantômes ». |

---

## 11. Synthèse des risques résiduels

| Risque | Sévérité | Verdict traitement |
|--------|----------|-------------------|
| Journal `release` gonflé (pré-fix S1) → sous-libération à l’annulation | Faible | **Accepté** (documenté) |
| Annulation client post-`PAID` toujours possible (graphe + `isCancellable`) | Produit | Stock **cohérent** ; remboursement / logistique hors scope |
| `release()` legacy public | Faible | **PARTIAL** — non utilisé dans `app/` |
| Pas de re-run CI dans cet audit | Info | S’appuyer sur rapport implémentation ou relancer `php artisan test` en CI |

---

## Conclusion

Le correctif **INVENTORY_POST_PAYMENT_FIX** peut être **considéré comme validé** pour le domaine Inventaire / Commandes au sens du rapport : **S1 intact**, **post-paiement sans double libération de réservation consommée**, **ledger incluant les sorties `out`**, **verrou inventaire avant solde** dans `releaseForOrderReference`.

**Corrections supplémentaires non bloquantes** (recommandées en P3 / dette test) :

1. Test feature optionnel : `PROCESSING` → `CANCELLED` (inventaire inchangé).
2. Test unitaire outstanding avec journal historique simulé.
3. Restreindre ou documenter `@internal` sur `InventoryService::release()` legacy.

**Aucune correction code n’est exigée** pour clore le risque P1 identifié avant ce correctif.

---

*Audit READ-ONLY — aucun fichier applicatif modifié, aucune donnée MySQL modifiée, aucune migration, seeder, PHPUnit ou commande destructive exécutée. Seul ce document a été créé.*