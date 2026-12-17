# AUROUS — Refunds & Returns — Phase 0 (contrat de spécification technique)

**Projet :** `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Date :** 2026-12-09 (révision corrections revue indépendante)  
**Références :** [`REFUNDS_RETURNS_IMPLEMENTATION_PLAN.md`](./REFUNDS_RETURNS_IMPLEMENTATION_PLAN.md) (décisions **1–34**), [`REFUNDS_RETURNS_AUDIT.md`](./REFUNDS_RETURNS_AUDIT.md)  
**Nature :** **contrat d’implémentation** (documentation uniquement — aucun artefact runtime).

**Vocabulaire canonique retour :** seul l’enum **`ReturnRequestStatus`** ci-dessous fait foi. Les libellés historiques `INSPECTED`, `ACCEPTED_AFTER_INSPECTION`, `REFUND_READY`, `PARTIAL_COVERAGE` du plan antérieur sont **des états de processus / UI**, pas des statuts persistés en base.

---

## 1. Périmètre Phase 0 vs implémentation

| Livrable | Statut documentation Phase 0 | Implémentation |
|----------|-------------------------------|----------------|
| Schéma DDL, enums, machines à états, formules financières | **Spécifié** dans ce document | Phase 1+ (approbation séparée) |
| Code, migrations, tests | **Non réalisé** | Phase 1+ |

---

## 2. Ancrage architecture existante (lecture seule)

| Élément | État actuel | Contrainte spec |
|---------|-------------|-----------------|
| `payments.status` | `pending`, `authorized`, `captured`, `failed`, `cancelled`, `refunded`, `partially_refunded` | V1 : pas de transition métier vers `partially_refunded` |
| `orders.paid_total`, `refunded_total` | `decimal(12,2)` | Comparaisons en **minor units** (centimes MAD) |
| `PaymentStatus::fromOrderStatus` | `CANCELLED` → `UNPAID` | **Remplacer** pour l’API par §9 |
| `PermissionsSeeder` | `orders.refund` ; pas `orders.returns.manage` ; manager sans refund | §11 |
| Inventaire | `commit` / policy post-paiement ; pas de lien refund | §12 |

---

## 3. Schéma base de données (DDL)

### 3.1 Extension `refunds`

Champs additionnels (inchangés dans l’intention) : `channel`, `psp_gateway` (`stripe`|`paypal` uniquement V1), `refund_context`, `idempotency_key` (unique), `external_reference`, `evidence_media_ids`, `gateway_payload`, `failure_*`, `initiated_by_user_id`, `confirmed_at`.

**Manuel V1 :** `channel = manual` exige `external_reference` **non vide** **et** (`evidence_media_ids` non vide **ou** `gateway_payload` preuve structurée) **et** `initiated_by_user_id`.

**Intégralité :** un seul `refunds.status = succeeded` par `order_id` (garde transaction + contrainte/index documenté).

### 3.2 Tables retours

Structure alignée plan §6.2 ; statuts persistés = §4 uniquement.

### 3.3 Enum `ReturnRequestStatus` (seule représentation persistée)

| Valeur | Terminal | Rôle |
|--------|----------|------|
| `PENDING` | non | Créée par client ; alloue quantités |
| `CANCELLED` | oui | Annulée par client tant que `PENDING` |
| `ACCEPTED` | non | Acceptée staff + mode envoi |
| `REJECTED` | oui | Rejet staff **ou** échec inspection |
| `IN_TRANSIT` | non | Expédition retour en cours |
| `RECEIVED` | non | Réception physique confirmée staff |
| `CLOSED_ELIGIBLE` | oui | Inspection `UNOPENED`/`GOOD` enregistrée |

**Interdit en persistance :** `INSPECTED`, `ACCEPTED_AFTER_INSPECTION`, `APPEAL_PENDING` (l’appel vit dans `return_appeals.status`).

---

## 4. Machine à états retour (canonique)

### 4.1 Transitions autorisées

| De | Vers | Acteur | Précondition |
|----|------|--------|--------------|
| — | `PENDING` | Client | Éligibilité retour §5.8 ; `requested_qty ≤ remaining_returnable_qty` |
| `PENDING` | `CANCELLED` | Client | — |
| `PENDING` | `ACCEPTED` | Staff `orders.returns.manage` | `shipping_method` renseigné |
| `PENDING` | `REJECTED` | Staff | `rejection_reason` obligatoire |
| `ACCEPTED` | `IN_TRANSIT` | Staff ou système | — |
| `IN_TRANSIT` | `RECEIVED` | Staff `mark-received` | — |
| `RECEIVED` | `CLOSED_ELIGIBLE` | Staff inspection | `condition ∈ {UNOPENED, GOOD}` |
| `RECEIVED` | `REJECTED` | Staff inspection | `condition ∈ {DAMAGED, USED, INCOMPLETE}` + motif |
| `REJECTED` | — | — | **Aucune** réouverture de la même demande |

### 4.2 Transitions interdites

- Inspection (`POST …/inspection`) si statut **≠** `RECEIVED` → `422 RETURN_NOT_RECEIVED`.
- Toute transition depuis `CANCELLED`, `REJECTED`, `CLOSED_ELIGIBLE`.
- `PENDING` → `RECEIVED` ou `CLOSED_ELIGIBLE` (saut d’étapes).
- Mise à jour `status` d’une demande `REJECTED` vers un état non terminal autre qu’immutable.

### 4.3 Appels et nouvelles demandes (décisions approuvées)

- Client peut déposer un appel **uniquement** si demande `REJECTED` (y compris après échec inspection).
- Appel approuvé → **nouvelle** `return_requests` (`parent_return_request_id`, `original_return_request_id`, `appeal_id`) ; l’ancienne reste `REJECTED`.
- Nouvelle demande soumise aux mêmes règles **§5** (fenêtre `delivery_deadline_at`, formula allocation).
- **Les quantités de l’inspection échouée ne comptent jamais** dans `inspected_eligible_qty`.

### 4.4 Coexistence de plusieurs demandes

- **Autorisée** si, pour chaque `order_item_id`, la somme des nouvelles allocations respecte `remaining_returnable_qty > 0`.
- **Interdite** de créer une demande avec `items[]` vide ou si `remaining_returnable_qty = 0` pour toutes les lignes demandées.

### 4.5 Libellés UI / processus (non persistés)

| Libellé UI | Signification |
|------------|----------------|
| « Prêt pour remboursement » | `FullOrderReturnEligibilityService::canExecuteFullRefund` = true (commande entière) |
| « Couverture partielle » | ∃ ligne avec `inspected_eligible_qty < ordered_qty` |
| « Appel en cours » | `return_appeals.status = PENDING` sur une demande `REJECTED` |

---

## 5. Décision 34 — allocation et éligibilité remboursement

### 5.1 Définitions par `order_item_id`

| Agrégat | Formule |
|---------|---------|
| `ordered_qty` | `order_items.quantity` |
| `allocated_qty` | Σ `return_request_items.quantity` où `return_requests.status ∈ {PENDING, ACCEPTED, IN_TRANSIT, RECEIVED}` |
| `inspected_eligible_qty` | Σ `return_request_items.quantity` où `return_requests.status = CLOSED_ELIGIBLE` **et** inspection `UNOPENED`/`GOOD` |
| `remaining_returnable_qty` | `ordered_qty - inspected_eligible_qty - allocated_qty` (plancher **0**) |

**Invariant :** `allocated_qty` et `inspected_eligible_qty` sont **disjoints** (un statut n’est jamais compté dans les deux).

### 5.2 Création de demande — règle autoritaire

Pour chaque ligne du payload :

```text
requested_qty <= remaining_returnable_qty
```

Sinon : `422 RETURN_QUANTITY_EXCEEDS_REMAINING` avec détail par `order_item_id`.

**Conséquence :** lorsque `inspected_eligible_qty = ordered_qty` pour une ligne, **aucune** nouvelle quantité ne peut être demandée pour cette ligne.

### 5.3 Mouvement des quantités

1. **Création** `PENDING` : quantités entrent dans `allocated_qty`.
2. **Réception** : toujours dans `allocated_qty` (statuts jusqu’à `RECEIVED` inclus).
3. **Inspection positive** → `CLOSED_ELIGIBLE` : quantités **sortent** de `allocated_qty`, **entrent** dans `inspected_eligible_qty`.
4. **`CANCELLED`** (depuis `PENDING`) : quantités **libérées** de `allocated_qty`.
5. **`REJECTED`** (staff ou inspection) : quantités **libérées** de `allocated_qty` ; **jamais** ajoutées à `inspected_eligible_qty`.
6. **Nouvelle demande post-appel** : recompte depuis zéro selon §5.1–5.2.

### 5.4 Concurrence et verrous

**Transaction obligatoire** à la création / acceptation qui modifie l’allocation :

1. `SELECT orders WHERE id = ? FOR UPDATE`
2. Recalcul `remaining_returnable_qty` depuis les lignes `return_request_items` + statuts à jour
3. Validation payload
4. Insert demande + items

**Verrous recommandés :** `orders` (obligatoire) ; optionnel `return_requests` sur acceptation concurrente.

### 5.5 `canExecuteFullRefund` (contexte `post_return_full` uniquement)

**Vrai** si et seulement si :

1. Commande possède au moins un `order_item`.
2. Pour **chaque** `order_item_id` : `inspected_eligible_qty === ordered_qty` (égalité entière sur quantités).
3. Aucun `refunds.status = succeeded` pour la commande.
4. `OrderFinancialReconciliationService::isReconciled($order)` = true (§7.2).
5. Aucun code bloquant dans `blockingReasons` (§5.6).

**Pré-expédition (`pre_shipment_cancellation`) :** **ne passe pas** par §5.5 ; pas d’exigence retour physique (déc. 33).

### 5.6 `blockingReasons` (codes machine)

| Code | Condition |
|------|-----------|
| `RETURN_COVERAGE_INCOMPLETE` | ∃ ligne : `inspected_eligible_qty < ordered_qty` |
| `RETURN_ALLOCATION_IN_PROGRESS` | ∃ ligne : `allocated_qty > 0` **et** `inspected_eligible_qty < ordered_qty` (optionnel warning UI ; n’empêche pas refund si (2) satisfait — **le refund exige 100 % inspecté**, pas 100 % alloué en cours**) |
| `REFUND_ALREADY_SUCCEEDED` | Refund succeeded existant |
| `PAYMENT_RECONCILIATION_REQUIRED` | §7.2 échoue |
| `CAPTURE_REFUND_AMOUNT_MISMATCH` | Montant remboursable ≠ agrégat capturable |
| `ORDER_NOT_DELIVERED` | Contexte post-retour mais commande non livrée |
| `GUEST_RETURN_NOT_SUPPORTED` | `user_id` null (déc. 30) |
| `RETURN_WINDOW_EXPIRED` | Nouvelle demande hors `delivery_deadline_at` |
| `INSPECTION_FAILED_QUANTITY_GAPS` | ∃ demande `REJECTED` après inspection négative sur une ligne encore déficitaire en `inspected_eligible_qty` — informatif ; levée **uniquement** par nouvelles demandes + inspections réussies, **jamais** en comptant l’échec |

**Inspection négative :** `DAMAGED`, `USED`, `INCOMPLETE` → **jamais** éligibles (**déc. 19**, §15).

### 5.7 Éligibilité création retour (client)

- Compte enregistré, `DELIVERED`, fenêtre 7j (déc. 29).
- **Plusieurs demandes autorisées** tant que §5.2 satisfait.
- Pas de refund déjà `succeeded` pour nouvelle demande retour (bloquer création si politique : refund terminal — **à appliquer** : refuser nouvelle demande si `REFUND_ALREADY_SUCCEEDED`).

### 5.8 CMI / compensation

Pas de prorata, avoir, échange, crédit magasin, ni refund partiel (déc. 34, 32).

---

## 6. `FullOrderReturnEligibilityService` (contrat)

Méthodes : `coverageSummary`, `canExecuteFullRefund`, `blockingReasons` — implémentation Phase 3/4 ; formules **§5** obligatoires.

---

## 7. Finances — captures, T1, montant remboursable

### 7.1 Minor units

Tous les montants comparés pour refund / resolver :  
`amount_minor = (int) round((string) decimal_amount * 100)` en `MAD` (2 décimales schema). **Égalité stricte** (`===`) — pas d’epsilon.

### 7.2 `OrderFinancialReconciliationService` (contrat Phase 1)

Pour une commande verrouillée :

| Agrégat | Règle |
|---------|--------|
| `successful_capture_minor` | Σ `payments.amount_minor` où `status = captured` |
| `paid_total_minor` | `orders.paid_total` converti |
| `refunded_total_minor` | `orders.refunded_total` converti |
| `pending_capture_minor` | Σ paiements `pending`/`authorized` non échoués (informatif) |
| `failed_capture` | Paiements `failed` — **ignorés** pour le plafond remboursable |

**Réconciliation OK (`isReconciled`)** si :

- `successful_capture_minor === paid_total_minor`
- Monnaie unique `MAD` cohérente sur paiements capturés et commande
- Au plus un paiement `captured` **attendu V1** ; si **plusieurs** `captured` : réconciliation OK **uniquement** si Σ captured = `paid_total_minor` (sinon `PAYMENT_RECONCILIATION_REQUIRED`)

**Règle de sécurité stricte :**

- **Ne jamais** modifier `orders.paid_total` pour « forcer » un refund.
- Si `successful_capture_minor !== paid_total_minor` → **bloquer** tout refund (`PAYMENT_RECONCILIATION_REQUIRED`) jusqu’à intervention ops manuelle hors flux automatique.

### 7.3 Montant remboursable intégral (V1)

```text
refundable_minor = successful_capture_minor - refunded_total_minor
```

**Exécution full refund** exige :

```text
refundable_minor === successful_capture_minor
```

(i.e. `refunded_total_minor === 0` avant exécution — un seul refund intégral V1).

Le montant remboursé (`refunds.amount`) = `successful_capture_minor` converti en decimal — couvre produits + livraison + taxes **dans** le montant effectivement capturé (déc. 34 / montant payé réel).

### 7.4 Échecs capture partiels / multi-paiements

- Paiement `failed` : n’entre pas dans Σ captured.
- Plusieurs `captured` dont la somme ≠ `paid_total` : **bloquer** refund (réconciliation).
- Refund ne peut **jamais** dépasser `successful_capture_minor`.

---

## 8. Cycle de vie remboursement (`RefundService`)

### 8.1 États `refunds.status`

`pending` → `succeeded` | `failed` (pas de partial).

### 8.2 Séquence

1. Vérifier permissions `orders.refund`, idempotency-key, garde contexte (§5.5 pour `post_return_full`).
2. `Order::lockForUpdate` + `Payment::lockForUpdate` (paiement(s) capturés).
3. Vérifier `isReconciled`, `refundable_minor`, pas de `succeeded` existant.
4. Créer `refunds` **`pending`** ; `initiated_by_user_id` ; **pas** de `confirmed_at`.
5. **PSP :** appeler gateway **uniquement** si `supportsVerifiedLiveRefunds() === true` (config signée + env) **et** gateway ∈ `{stripe, paypal}` **et** `PaymentResult.simulated !== true` **et** résultat réseau authentifié.
6. **Manuel :** valider référence + preuve + staff ; enregistrer preuve.
7. **Succès financier confirmé** (réponse PSP réelle ou validation manuelle) **dans la même transaction DB** :
   - `refunds.status = succeeded` ; `confirmed_at = now()` ; `amount` = montant intégral
   - `orders.refunded_total` = montant intégral capturé
   - `payments` capturés → `status = refunded`, `refunded_amount` aligné
   - Transitions commande via token interne uniquement : pré-expédition → `CANCELLED` (déc. 33) ; post-retour → `REFUNDED`
8. **Échec PSP / stub / simulated :** `refunds.failed` ; **aucune** MAJ `refunded_total` ; **aucune** transition commande ; payment reste `captured`.

### 8.3 CMI

`psp_gateway = cmi` ou appel `CMIGateway::refund` → `422 CMI_REFUND_NOT_SUPPORTED_V1`.

### 8.4 Idempotence

- Header `Idempotency-Key` sur POST refund ; unique sur `refunds`.
- Seconde requête : renvoyer même résultat ou `409`.
- Webhook (Phase 2) : idempotence `gateway + event_id` ; ne pas créer second `succeeded`.

### 8.5 PSP succès, persistance locale échoue

- Transaction DB englobe étapes 7 : rollback complet.
- Job de réconciliation (Phase 2) compare PSP vs DB ; **pas** de `succeeded` affiché resolver tant que §9.2 non satisfait.
- Retry idempotent côté PSP avec même clé.

### 8.6 Refund `pending`

- `payment_status` affiché : **PAID** (pas `REFUNDED`).
- Pas de transition commande.

---

## 9. `OrderPaymentStatusResolver`

### 9.1 Principe

**Jamais** `PaymentStatus::fromOrderStatus` pour l’API. **Jamais** `REFUNDED` depuis seul `refunds.status = succeeded`.

### 9.2 Conditions pour exposer `PaymentStatus::REFUNDED`

**Toutes** requises :

1. `isReconciled(order)` = true
2. `refunded_total_minor === successful_capture_minor`
3. `successful_capture_minor === paid_total_minor`
4. `successful_capture_minor > 0`
5. Tout paiement précédemment `captured` pour la commande est `refunded` (ou unique paiement `refunded`)

Sinon : ne pas retourner `REFUNDED` (même si une ligne `refunds` succeeded orpheline — traiter comme incident ops / réconciliation).

### 9.3 Autres cas

| Situation | `payment_status` |
|-----------|------------------|
| Jamais capturé ; `paid_total_minor = 0` ; annulation | `UNPAID` |
| Capturé ; `refunded_total_minor = 0` ; pas de refund complet confirmé | `PAID` |
| Refund `pending` | `PAID` |
| Refund `failed` | `PAID` |
| Incohérence agrégats | `PAID` + flag interne réconciliation (ne pas afficher `REFUNDED`) |
| Paiement en cours sans capture | `PENDING` / `FAILED` selon `payments.status` |

**Décision 33 :** commande `CANCELLED` + conditions §9.2 → **`REFUNDED`** (pas `UNPAID`).

### 9.4 Webhooks

- Retry / hors ordre : réconciliation idempotente ; appliquer §8.4–8.5.
- Ne pas passer `payment.status = refunded` sans §9.2 satisfait.
- Montant événement ≠ intégral attendu : rejeter, alerter (pas de partiel V1).

---

## 10. Permissions et audit

### 10.1 Autorisation serveur

- Routes admin refund : `middleware('permission:orders.refund')`.
- Routes admin retours / inspection / restock / appels : `middleware('permission:orders.returns.manage')`.
- Client : `OrderPolicy::view` + ownership ; pas de refund côté client.
- **Administrateur** : toutes permissions via seed, **sans contourner** middleware métier.
- **Gestionnaire** : agit **uniquement** si le slug est dans son jeu (`orders.refund` **et** `orders.returns.manage` distincts — déc. 8 / 28).

### 10.2 Audit obligatoire

Chaque action staff lifecycle (accept, reject, receive, inspect, restock, refund initiate/succeed/fail, appeal review, **payment.reconciliation_proposed / approved** §16) appelle `ReturnRefundAuditLogger::record` avec `actor_type = staff`, `actor_id` = user connecté.

Refund manuel / PSP : `initiated_by_user_id` obligatoire.

### 10.3 Tests obligatoires (Phase 1+)

- Feature : endpoint refund sans `orders.refund` → 403.
- Feature : inspection sans `orders.returns.manage` → 403.
- Unit / feature : manager sans permission → 403.

---

## 11. Inventaire (normatif)

1. **Interdit :** `RefundService`, `ReturnRequestService`, `ReturnInspectionService`, contrôleurs refund/return n’appellent **pas** `InventoryService::releaseForOrderReference`, `commit` inversé, ou `adjust` / `TYPE_IN`.
2. **Inchangé :** `OrderInventoryTransitionPolicy`, réservation S1, protections post-paiement existantes.
3. **Restock autorisé uniquement** via endpoint explicite `orders.returns.manage` + `ReturnRestockService` après `CLOSED_ELIGIBLE` + conditions `UNOPENED`/`GOOD` (déc. 20).
4. Annulation, acceptation retour, ou refund **ne déclenchent pas** de mouvement stock.
5. Checklist PR : grep interdiction hooks inventaire depuis domaine Returns/Refunds.

---

## 12. DDL — migrations indicatives

Ordre et fichiers : voir révision précédente §3 (inchangé dans l’intention). FK `appeal_id` : migration après `return_appeals`.

---

## 15. Décision 19 — libellé approuvé (ODR-1)

### 15.1 Résultat de vérification

| Élément | Statut |
|---------|--------|
| Libellé original dans fichiers versionnés du dépôt (`*.md` racine, `REFUNDS_RETURNS_*`) | **Non trouvé** comme entrée numérotée « décision 19 » |
| Libellé original dans enregistrement décision projet | **Retrouvé** dans la demande propriétaire du **2026-12-06** (*AUROUS — Refunds & Returns: Full Analysis & Implementation Plan*), section **« 3. Approved business decisions — ### D. Inspection »**, items **18–20** — transcript de projet Cursor : `bed34d9c-2b1b-4763-a419-8e3be238505e` |

**Conclusion ODR-1 :** **RÉSOLU** — le libellé approuvé est **vérifiable** via le transcript ci-dessus ; il n’a pas été cité comme citation inventée. Recommandation : copier l’appendice §15.2 dans un fichier d’archivage propriétaire hors dépôt si souhaité.

### 15.2 Texte approuvé — décision **19** (verbatim, source transcript 2026-12-06)

> **19.** If inspection condition is `DAMAGED`, `USED`, or `INCOMPLETE`:
> - Reject the return.
> - Do not issue a refund.
> - Do not add the item to sellable inventory.
> - Preserve inspection details and rejection reason.

### 15.3 Texte contextuel — décisions **18** et **20** (même source, sans modification métier)

**18.** Inspection obligatoire avec valeurs `UNOPENED`, `GOOD`, `DAMAGED`, `USED`, `INCOMPLETE` ; staff et horodatage ; avant poursuite du workflow.

**20.** Si `UNOPENED` ou `GOOD` : retour peut être accepté après inspection ; **un remboursement intégral peut être envisagé** — **sous réserve de la décision 34** (commande entière inspectée eligible) et exécution manuelle par staff `orders.refund` ; restock séparé et explicite.

### 15.4 Application technique (inchangée)

- Déc. **19** : transition `RECEIVED` → `REJECTED` ; jamais `inspected_eligible_qty` ; pas de restock vendable.
- Déc. **34** : même si toutes les lignes sont `UNOPENED`/`GOOD`, refund **uniquement** si 100 % quantités commande (`§5.5`).
- Appel après `REJECTED` (déc. **24–26**) : nouvelle demande physique ; **ne compte pas** l’inspection échouée comme eligible.

---

## 16. Runbook — écart `paid_total` vs captures (ODR-2)

### 16.1 Déclencheur

`OrderFinancialReconciliationService::isReconciled(order) === false`, i.e. :

```text
paid_total_minor !== successful_capture_minor
```

où `successful_capture_minor = Σ payments.amount` pour `payments.status = captured` (même `order_id`, même `currency`).

### 16.2 Règles de sécurité obligatoires (système)

1. **Bloquer** `RefundService::executeFullRefund` → code `PAYMENT_RECONCILIATION_REQUIRED`.
2. **Ne jamais** ajuster `orders.paid_total` dans le flux refund automatique.
3. **Ne jamais** rembourser plus que `successful_capture_minor - refunded_total_minor`.
4. Affichage `payment_status` **≠ `REFUNDED`** tant que §9.2 non satisfait.

### 16.3 Acteurs — ODR-3 approuvé (V1)

**Aucune nouvelle permission.** Seul `orders.refund` existant (déc. 8 / 28) gouverne investigation et double validation.

| Étape | Staff | Permission | Action |
|-------|-------|------------|--------|
| **1 — Investigation et enregistrement** | Staff **A** | `orders.refund` | Constitue le dossier §16.4–16.6 ; enregistre `payment.reconciliation_proposed` (§16.7) avec preuves, calculs et correction proposée |
| **2 — Revue indépendante** | Staff **B** (≠ A) | `orders.refund` | Relit preuves et calculs **sans** avoir proposé le dossier ; enregistre `payment.reconciliation_approved` ou rejette avec motif audité |

Consultation lecture seule (`payments.view`, `orders.view`) autorisée pour préparer le dossier, mais **seuls** les utilisateurs avec `orders.refund` peuvent enregistrer les étapes 1 et 2.

**Administrateur** / **Gestionnaire** : mêmes règles — la permission `orders.refund` est obligatoire pour A et B.

### 16.3 bis — Règles propriétaire ODR-3 (approuvées explicitement)

1. **Deux** membres du staff **distincts** requis.
2. Chacun possède **`orders.refund`** (permission existante).
3. Le **premier** enquête et **enregistre** la réconciliation (étape 1).
4. Le **second** **revise indépendamment** preuves et calculs (étape 2).
5. **Interdit** : une même personne ne peut pas réaliser les deux validations.
6. **Audit obligatoire** : identités, horodatages, preuves et décisions des deux étapes (§16.7).
7. **Blocage refund** actif tant que l’étape 2 n’est **pas** complétée avec succès (`isReconciled` faux ou absence de `approved`).
8. L’approbation de réconciliation **n’exécute pas** automatiquement un remboursement — le staff doit toujours lancer `RefundService` séparément (§8).
9. **Pas** de nouvelle permission pour ce workflow.

### 16.4 Preuves PSP / ledger requises

Pour **chaque** paiement `captured` ou litigieux :

- Identifiant PSP (`gateway_reference`, `gateway_intent_id` dans `payments`).
- Capture / charge succeeded dans le tableau de bord Stripe ou PayPal (capture d’écran ou export PDF **horodaté**).
- Entrées corrélées dans `payment_transactions` (type `authorize` / capture webhook si présent).
- Montant, devise, frais PSP si visibles (frais **ne diminuent pas** le plafond client : remboursement client = montant capturé client).

### 16.5 Classification des enregistrements `payments`

| `payments.status` | Traitement runbook |
|-------------------|-------------------|
| `captured` | Compte dans `successful_capture_minor` |
| `failed` | **Exclu** du plafond ; conservé comme preuve d’échec |
| `pending`, `authorized` (non capturé) | **Exclu** du plafond ; ne pas rembourser tant que non `captured` |
| `refunded` | Compte dans historique ; `refunded_amount` / `orders.refunded_total` |
| `cancelled` | Non capturé ; exclu |
| `partially_refunded` | **V1 :** traiter comme incident — réconciliation obligatoire ; pas de refund auto |

**Captures multiples réussies :** documenter chaque ligne ; Σ `captured` doit égaler le montant client réellement payé avant refund.

**Capture partielle échouée puis capture réussie :** seule la ligne `captured` compte ; les `failed` restent auditées.

### 16.6 Documentation de l’écart

Ouvrir un dossier ops (ticket externe ou outil projet) contenant :

- `order_id`, `order_number`, date
- `paid_total_minor`, `successful_capture_minor`, écart
- Liste des `payments.id` / UUID
- Preuves §16.4
- **Cause racine** (webhook retard, double capture, saisie manuelle, bug historique, etc.)
- **Correction proposée** : quels champs DB seront modifiés (**liste explicite**), par qui, quand

**Ne pas** présenter la correction comme « aligner pour débloquer le refund » sans preuve.

### 16.7 Piste d’audit applicative (Phase 1+)

Deux entrées minimum dans `return_refund_audit_logs` (ou table dédiée **additive future** si le volume l’exige) :

1. `payment.reconciliation_proposed` — actor staff A, payload : before/after proposés (montants minor units), références preuves (UUID médias / liens ticket).
2. `payment.reconciliation_approved` — actor staff B, payload : confirme identique à proposé, timestamp.

**Champs obligatoires payload :** `paid_total_before`, `paid_total_after`, `capture_sum_before`, `payments[]` snapshot, `evidence_refs[]`.

### 16.8 Blocage jusqu’à clôture formelle

- Tant qu’aucune paire `proposed` + `approved` n’existe pour cet écart **ou** que `isReconciled` reste false après correction : **refund interdit**.
- Correction données : **hors** `RefundService` — script ops ou migration manuelle **supervisée**, jamais silencieuse.
- Si la vérité financière est Σ captures ≠ `paid_total` et que les preuves montrent que **`paid_total` est faux** : correction **documentée** de `orders.paid_total` **et** alignement explicite des lignes `payments` — toujours avec double approbation et audit §16.7.
- Si les preuves montrent que **`paid_total` est correct** et qu’une ligne `payments` est fausse : corriger **`payments`** (et transactions), **pas** inventer une capture.

### 16.9 Recalcul éligibilité refund après réconciliation

1. **Uniquement après** étape 2 réussie et corrections données appliquées (si requises) : recharger commande ; réexécuter `isReconciled`.
2. Si `isReconciled` = true **et** règles retour satisfaites : `canExecuteFullRefund` / pré-expédition **éligibles en lecture** — **sans** déclencher de refund.
3. Un membre staff avec `orders.refund` doit **explicitement** invoquer `RefundService` (action audit `refund.initiated` distincte de la réconciliation).

*ODR-3 règle 8 :* clôture réconciliation ≠ remboursement.

### 16.10 Anti-doublon réconciliation et refund

- Un dossier réconciliation **clôturé** par commande porte un identifiant unique ; second `proposed` sans nouvel écart → rejeté.
- Refund : idempotency-key + unique `succeeded` par commande (§8.4).
- Deux approbateurs **doivent** être des `user_id` différents.

### 16.11 Conclusions ODR-2 / ODR-3

| ID | Statut |
|----|--------|
| **ODR-2** | **RÉSOLU** — runbook §16.1–16.10 |
| **ODR-3** | **RÉSOLU / APPROUVÉ** — double validation V1, §16.3–16.3 bis |

Implémentation Phase 1+ : actions audit `payment.reconciliation_*`, garde `isReconciled`, vérification `user_id` A ≠ B.

---

## OWNER DECISIONS — Phase 0

| ID | Statut | Sujet |
|----|--------|--------|
| **ODR-1** | **RÉSOLU** | Décision 19 — §15 |
| **ODR-2** | **RÉSOLU** | Runbook écart paiement — §16 |
| **ODR-3** | **RÉSOLU / APPROUVÉ** | Double revue : 2 staff distincts, chacun `orders.refund` ; §16.3 bis |
| **L1** | **OUVERT** (publication uniquement) | Revue juridique Maroc — `ReturnPolicy` 7j (déc. **29**) ; **ne bloque pas** l’implémentation backend 7j |

**Décisions métier 1–34 :** inchangées et préservées.

**Non requis (déjà tranché 1–34) :** appel après `REJECTED` → nouvelle demande ; refund intégral commande complète (déc. **34**) ; pas d’invité V1.

---

## 13. Auto-contrôle post-correction (revue)

| Exigence | Résultat |
|----------|----------|
| Pas de double allocation (formule `remaining_returnable_qty`) | **PASS** |
| 100 % lignes + quantités pour refund | **PASS** |
| Inspections échouées jamais éligibles | **PASS** |
| Refund ≤ captures réussies | **PASS** |
| Incohérence agrégats → blocage | **PASS** |
| `REFUNDED` affiché seulement après cohérence financière complète | **PASS** |
| Pas de succès PSP simulé | **PASS** |
| Pas de restock/release auto | **PASS** |
| Vocabulaire retour canonique | **PASS** |
| Décisions 1–34 préservées | **PASS** (ODR-1 traçabilité seulement) |

---

## 14. Historique révision

- 2026-12-09 : corrections revue indépendante (allocation, finances, resolver, états, inventaire, permissions).
- 2026-12-09 : ODR-1 (déc. 19 transcript) ; ODR-2 runbook §16 ; **ODR-3 approuvé** §16.3 bis.

*Documentation uniquement — aucun code, migration, ou donnée modifiée.*