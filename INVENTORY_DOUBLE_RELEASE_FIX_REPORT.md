# Rapport d’implémentation — Double inventory release (S1)

**Projet :** AUROUS — `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Référence plan :** [`INVENTORY_DOUBLE_RELEASE_FIX_PLAN.md`](./INVENTORY_DOUBLE_RELEASE_FIX_PLAN.md) (v2)  
**Date :** 2026-11-28  
**Verdict :** **PASS**

---

## 1. Fichiers modifiés ou ajoutés

| Fichier | Action |
|---------|--------|
| `backend/app/Domains/Orders/Services/OrderInventoryTransitionPolicy.php` | **Créé** — politique S1 |
| `backend/app/Domains/Inventory/Services/InventoryService.php` | **Modifié** — `reservedOutstandingForOrderVariant()`, `releaseForOrderReference()` |
| `backend/app/Domains/Orders/Services/OrderService.php` | **Modifié** — lock commande, policy, libération par référence commande |
| `backend/tests/Unit/OrderInventoryTransitionPolicyTest.php` | **Créé** |
| `backend/tests/Feature/OrderInventoryTransitionTest.php` | **Créé** — 8 scénarios inventaire |

**Inchangés (délégation) :** `AdminOrderTransitionService`, `PaymentService`, `OrderController::cancel`, routes admin.

**Aucune migration, backfill, ni modification de données production.**

---

## 2. Changements fonctionnels

### Politique S1 (`OrderInventoryTransitionPolicy`)

- **`PAYMENT_FAILED`** : **aucun** `release` (réservation conservée).
- **`PAYMENT_PENDING`** depuis `PAYMENT_FAILED` : **aucun** nouveau `reserve`.
- **`CANCELLED`** (depuis `PENDING`, `PAYMENT_PENDING`, `PAYMENT_FAILED`) : **seul** point de libération via `releaseForOrderReference()`.

### Idempotence par commande (`InventoryService`)

- `reservedOutstandingForOrderVariant()` :  
  `SUM(ABS(quantity))` sur `reservation` − `SUM(quantity)` sur `release`, filtré par `Order::class`, `reference_id`, `product_variant_id`.
- `releaseForOrderReference()` :  
  `delta = min(ligne commande, outstanding commande)` ; si `delta ≤ 0` → pas de mouvement, pas de décrément agrégat ; sinon décrément `inventories.reserved` de `delta` et journal `release` avec **quantité = delta**.

### `OrderService::transitionTo`

- Transaction avec `Order::lockForUpdate()` et **revalidation** du graphe de statuts après verrou.
- Inventaire : `commit` sur `PAID` ; libération uniquement si `shouldReleaseUncommittedReservation()`.
- Plus d’appel à `release()` agrégat legacy pour les transitions commande.

---

## 3. Tests et résultats

### Backend

```text
php artisan test
Tests: 116 passed (549 assertions)
```

Couverture ajoutée :

| Test | Résultat |
|------|----------|
| `PAYMENT_FAILED` ne libère pas | ✓ |
| `PAYMENT_FAILED → PAYMENT_PENDING` sans réservation supplémentaire | ✓ |
| `PAYMENT_FAILED → CANCELLED` → 1 release | ✓ |
| Double `releaseForOrderReference` même commande | ✓ noop |
| Double release commande A n’affecte pas commande B | ✓ |
| Deux annulations indépendantes même produit | ✓ |
| Annulation répétée (API) | ✓ pas de mouvement en double |
| Transition invalide → pas d’effet inventaire | ✓ |
| Régression E2E cancel + reserve création | ✓ (suite existante) |

### Frontend (non impacté fonctionnellement)

```text
npm test   — 67 passed
npm run lint — avertissements préexistants uniquement
npm run build — OK
```

---

## 4. Compatibilité données existantes

- Commandes historiques avec **double ligne `release`** : **non modifiées** ; les nouveaux calculs `outstanding` s’appuient sur le journal existant.
- Après déploiement, les **nouvelles** transitions respectent S1 (pas de release sur échec paiement seul).
- Agrégat `inventories.reserved` en prod : **aucune correction automatique** ; un éventuel écart historique reste un sujet d’audit séparé.

---

## 5. Risques et limites résiduelles

| Sujet | Note |
|-------|------|
| **`PAID` → `CANCELLED`** | Toujours sans réappro `quantity` automatique (hors scope). |
| **Journal historique** | Anciennes secondes lignes `release` (ex. `PAYMENT_FAILED` + `CANCELLED`) restent en base. |
| **`release()` legacy** | Conservé pour compatibilité ; **ne plus utiliser** pour les commandes. |
| **Concurrence multi-serveur** | Verrous commande + inventaire appliqués ; test parallèle non automatisé. |
| **S1 + échec paiement** | Stock reste réservé jusqu’à annulation — comportement voulu ; libère de la dispo pour d’**autres** clients uniquement après annulation (pas à l’échec). |

---

## 6. Synthèse

| Critère | Statut |
|---------|--------|
| Pas de double libération efficace (S1 + quota commande) | **PASS** |
| Isolation commande A / commande B | **PASS** |
| Pas de nouvelle table / backfill | **PASS** |
| Suite tests backend / frontend | **PASS** |

**Verdict global : PASS**

---

*Implémentation livrée sans migration ni altération des commandes ou clients existants en base de travail locale.*