# Plan d’implémentation — Refunds & Returns (AUROUS)

**Projet :** `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Date :** 2026-12-06 (révisions planification : 2026-12-09, **2026-12-09 déc. 34**)  
**Type :** planification — **contrat technique Phase 0 :** [`REFUNDS_RETURNS_PHASE0_SPEC.md`](./REFUNDS_RETURNS_PHASE0_SPEC.md) (en cas de divergence sur la conception détaillée, **la spec Phase 0 prévaut**).  
**Références :** [`REFUNDS_RETURNS_AUDIT.md`](./REFUNDS_RETURNS_AUDIT.md), correctif inventaire post-paiement validé (non modifié).

**Décisions métier :** les **34** règles approuvées (1–28 d’origine + 29–34) sont **conservées intégralement** ; le tableau ci-dessous résume les compléments récents **29–34**.

| # | Synthèse |
|---|----------|
| **29** | Fenêtre opérationnelle **7 jours calendaires** depuis livraison réelle ; aligner le site (ex. `ReturnPolicy.tsx`) — **revue juridique Maroc obligatoire** avant publication ; la politique interne 7j ne présume pas de primer sur les droits légaux. |
| **30** | Retours en ligne **réservés aux clients enregistrés** ; **pas** de flux invité V1 ; support hors ligne hors périmètre sauf approbation séparée. |
| **31** | Le client **sélectionne** une ou plusieurs lignes et quantités à la création de la demande (saisie initiale flexible). |
| **32** | **V1 PSP :** Stripe et PayPal **uniquement si** remboursement réel vérifié ; **manuel** avec preuves ; **CMI exclu** ; **jamais** simuler un succès PSP. |
| **33** | Pré-expédition annulée + remboursement intégral : `OrderStatus` **`CANCELLED`**, statut paiement **`REFUNDED`**, `Refund` **`succeeded`** — **ne pas** utiliser `OrderStatus::REFUNDED` sur ce chemin. |
| **34** | **Retour commande complète pour remboursement :** remboursement intégral **uniquement** si **toutes** les lignes et **toutes** les quantités commandées sont retournées et passent inspection (`UNOPENED`/`GOOD`) ; retour partiel **≠** droit au remboursement ; pas de prorata ni compensation alternative ; UI explicite avant soumission. |

---

## 1. Executive summary

Le projet dispose d’un **socle de données** (commandes, paiements, table `refunds`, enums `REFUNDED`, permissions seed `orders.refund`) et d’**interfaces PSP** (`refund()` + événements webhook « refund »), mais **aucun domaine métier** ne relie ces pièces. Les décisions propriétaire imposent des flux **financiers** (remboursement intégral du montant payé uniquement, PSP ou manuel — **jamais** après retour partiel, déc. **34**) et **logistiques** (demande client par lignes sélectionnées, inspection, appel, restock explicite) **strictement séparés**, sans mouvement stock automatique.

Ce plan propose **7 phases + Phase 0** alignées sur l’architecture modulaire Laravel existante (`Domains/*`), le middleware `permission:`, les patterns `OrderService` / transactions / `MediaService`, et une **nouvelle zone admin** dédiée. Il répond aux 12 questions techniques et préserve les invariants inventaire S1 / post-paiement.

**Verdict de préparation technique :** **PARTIAL** — fondations solides ; domaine refund/return à implémenter ; webhooks refund à sécuriser ; **déc. 34** résout le conflit 31/34 (politique retour vs remboursement intégral) ; **déc. 33** adressée par conception `PaymentStatus` §12 bis ; **seul bloqueur publication** : revue juridique **29** (texte légal).

**Phase 0 :** **prête à démarrer** sur le plan technique (schéma, services d’éligibilité, `PaymentStatus`) dès **approbation explicite** du propriétaire — sans attendre la publication légale 7j.

### 1.1 Décisions propriétaire (1–34) — périmètre inchangé

Les **28** règles d’origine (remboursement intégral uniquement, séparation retour/refund, pas de restock auto, appels → nouvelle demande, permissions `orders.refund` / `orders.returns.manage`, audit, notifications, etc.) restent la référence métier dans [`REFUNDS_RETURNS_AUDIT.md`](./REFUNDS_RETURNS_AUDIT.md) §« décisions approuvées ». Ce plan **ne les réécrit pas** ; il les applique avec les compléments **29–34** (tableau d’en-tête).

**Décision 34** tranche l’ancien conflit **31** : la sélection partielle sert au **parcours logistique** ; le **droit au remboursement** n’existe que lorsque **100 %** des quantités commandées sont couvertes par des retours inspectés éligibles — pas de remboursement pour un seul article retourné.

**Décisions inspection (extrait 18–20, source approuvée 2026-12-06) :** libellé verbatim déc. **19** et application dans [`REFUNDS_RETURNS_PHASE0_SPEC.md`](./REFUNDS_RETURNS_PHASE0_SPEC.md) **§15**. La déc. **20** (« remboursement intégral peut être envisagé » après `UNOPENED`/`GOOD`) est **subordonnée** à la déc. **34** (commande entière) et à l’exécution explicite `orders.refund`.

**Réconciliation paiement :** runbook §16 ; double validation **ODR-3 APPROUVÉ** (2× `orders.refund`, staff distincts).

---

## 2. État actuel de l’implémentation

### 2.1 Backend — constats vérifiés

| Zone | État | Fichiers clés |
|------|------|----------------|
| Modèle `Refund` | Schéma + Eloquent ; **jamais persisté** par l’app | `Payments/Models/Refund.php`, migration `000173_create_refunds_table` |
| `Payment` | `refunded_amount`, `refundableAmount()` **inutilisés** | `Payments/Models/Payment.php` |
| `Order` | `paid_total`, `refunded_total`, `delivered_at`, relation `refunds()` | `Orders/Models/Order.php` |
| `PaymentService` | `initiate` + `handleWebhook` (capture / échec seulement côté commande) | `Payments/Services/PaymentService.php` |
| Gateways `refund()` | Log + **succès simulé** (`PaymentResult::captured`) | `StripeGateway`, `PayPalGateway`, `CMIGateway` |
| Webhook refund | Statut `'refunded'` mappé ; peut mettre à jour `payments.status` **sans** `Refund` ni commande | `StripeGateway` l.95, `PayPalGateway` l.86, `PaymentService` l.145-160 |
| `OrderService::transitionTo` | `REFUNDED` **sans** effet inventaire (OK) ; **sans** garde financière | `Orders/Services/OrderService.php` |
| Admin statut | `REFUNDED` **bloqué** (`BLOCKED_TARGETS`) | `AdminOrderTransitionService.php` |
| Permission `orders.refund` | Seedée ; **aucun** route/middleware | `PermissionsSeeder.php` |
| Retours | **Absent** (tables, API, services) | — |
| Inspection / appels | **Absent** | — |
| Audit dédié returns/refunds | **Absent** ; `order_status_histories` existe pour commande uniquement | `OrderStatusHistory` |
| Notifications | Table Laravel `notifications` + API lecture ; `OrderPlacedNotification` (mail) | `Domains/Notifications/*` |
| Médias | `MediaService` + upload admin (`media.manage`) | `Domains/Media/*` |
| Inventaire | `commit` à `PAID` ; policy post-paiement ; pas de lien refund | `InventoryService`, `OrderInventoryTransitionPolicy` |

### 2.2 Frontend — constats

| Zone | État | Fichiers |
|------|------|----------|
| Admin commandes | Liste, détail, statut, expédition ; filtre `refunded` ; **pas** de remboursement | `AdminOrders.tsx`, `adminOrdersApi.ts` |
| Compte client | Détail commande, annulation ; texte « pas de remboursement auto à l’annulation » | `OrderDetails.tsx`, i18n `order.cancelExplain` |
| Politique retours | Page légale statique **30 jours** (à aligner sur **7 jours** opérationnels — déc. 29, après avis juridique) | `legal/ReturnPolicy.tsx`, i18n `returnsNote` / `guaranteeBody` |
| Notifications in-app UI | **Non trouvée** (API backend existe) | — |
| Dashboard admin dédié R&R | **Absent** | routes `AdminDashboard`, `AdminOrders` seulement |

### 2.3 Tests existants pertinents

| Suite | Couverture refund/return |
|-------|---------------------------|
| `OrderInventoryTransitionTest::test_t5_*` | `transitionTo(REFUNDED)` sans mouvement stock |
| `AdminOrderManagementTest` | Pas de `REFUNDED` ; interdiction forge `paid_total` |
| Paiement / webhook | Pas de scénario refund |
| Permissions | `orders.refund` non testée |

---

## 3. Composants réutilisables

| Composant | Réutilisation proposée |
|-----------|------------------------|
| `OrderService::transitionTo` + verrou commande | Transitions `REFUNDED` / `CANCELLED` **via** services métier uniquement |
| `OrderStatusHistory` | Conserver pour changements statut commande ; **ne pas** remplacer l’audit R&R |
| `PaymentService::recordTransaction` | Étendre type `refund` |
| `PaymentGatewayManager` + `PaymentGatewayInterface` | Brancher refunds réels avec feature flag / mode live |
| `EnsureUserHasPermission` | `orders.refund`, `orders.returns.manage` |
| `ApiResponse`, Form Requests, Resources | Conventions admin/client existantes |
| `MediaService` | Photos optionnelles client (`collection: return-requests`) |
| `AdminDashboardService` | Pattern agrégats pour stats R&R |
| `AdminOrderQueryService` | Pattern filtres paginés |
| `OrderPolicy::view` | Accès client aux demandes de retour liées à la commande |
| Inventaire | `InventoryService::adjust` ou nouvelle méthode `restockForReturn()` **explicite**, référence mouvement |
| Notifications Laravel | Classes `Notification` mail + database, comme `OrderPlacedNotification` |

---

## 4. Composants backend manquants

- `RefundService` (orchestration financière, idempotence).
- `RefundPolicy` / garde dans `OrderService` (interdiction `REFUNDED` direct).
- `AdminRefundController` + routes + requests/resources.
- Domaine **Returns** : modèles, enums statuts, `ReturnRequestService`, `ReturnInspectionService`, `ReturnAppealService`, **`FullOrderReturnEligibilityService`** (déc. 34).
- **`OrderPaymentStatusResolver`** (ou refactor `PaymentStatus`) — §12 bis.
- `ReturnAuditLog` (table append-only ou event sourcing léger).
- Middleware routes : `permission:orders.refund`, `permission:orders.returns.manage`.
- Migrations : extension `refunds`, tables returns/inspections/appeals/audit, pivots médias.
- Webhook handler refund **réconcilié** avec `RefundService`.
- Jobs retry refund PSP (optionnel phase 2).
- Politique métier **pré-expédition** : annulation payée + remboursement (nouveau use case ou extension `RefundService::refundUnshippedOrder`).
- Seed : ajouter `orders.returns.manage` + attribuer `orders.refund` au **Gestionnaire** (règle 8/28).

---

## 5. Composants frontend manquants

- Page admin **`AdminReturnsRefunds`** (dashboard dédié) + route `/admin/retours-remboursements` (ou équivalent).
- API client `returnsRefundsApi.ts`, hooks React Query.
- Formulaire demande de retour sur **`OrderDetails`** (raison, photos optionnelles, fenêtre 7 jours).
- Vue statut retour + motif rejet + appel pour le client.
- Centre notifications compte (consommer `GET /api/v1/notifications`).
- Flux admin : file d’attente, acceptation/rejet, inspection, exécution remboursement, restock explicite.
- **Planification contenu (déc. 29) :** mettre à jour `frontend/src/pages/legal/ReturnPolicy.tsx` et chaînes i18n (`fr.json` / `en.json` / `ar.json` : `returnsNote`, `guaranteeBody`, `returnPolicy`) pour refléter la **fenêtre opérationnelle de 7 jours calendaires à compter de la livraison réelle** (`orders.delivered_at`), avec mention que les droits statutaires du consommateur (Maroc) prévalent si plus favorables — **publication interdite** tant que la revue juridique obligatoire n’est pas documentée.
- Formulaire retour (déc. **31 + 34**) : sélection lignes/quantités ; **bandeau obligatoire** avant soumission : le remboursement intégral n’est possible **que** si **100 %** des articles et quantités commandés sont retournés et acceptés à l’inspection ; retourner seulement une partie **ne donne pas** droit au remboursement ; indicateur visuel **couverture commande** (sélectionné vs restant vs commandé).
- Pas de CTA retour pour commandes **sans `user_id`** (invité — déc. 30).
- Tests Vitest : mappers, permissions UI, intégration formulaire retour.

---

## 6. Évolutions base de données proposées

### 6.1 Extension table `refunds` (migration additive)

Champs **à ajouter** (noms indicatifs) :

| Champ | Type | Contrainte / note |
|-------|------|-------------------|
| `channel` | enum `psp`, `manual` | Obligatoire |
| `psp_gateway` | enum `stripe`, `paypal` nullable | Renseigné si `channel = psp` ; **CMI interdit en V1** (déc. 32) |
| `refund_context` | enum `pre_shipment_cancellation`, `post_return_full` | Distingue chemins déc. 33 vs remboursement post-retour livré |
| `idempotency_key` | string(64) unique nullable | Anti double-submit |
| `external_reference` | string nullable | Virement / réf. banque (manual) |
| `evidence_media_ids` | json nullable | UUIDs médias staff |
| `gateway_payload` | json nullable | Réponse PSP réelle |
| `failure_code` / `failure_message` | string nullable | Échec PSP |
| `initiated_by_user_id` | FK users | Staff |
| `confirmed_at` | timestamp nullable | Succès financier |

**Contraintes :**

- Un seul remboursement **réussi** intégral par commande : index unique partiel `UNIQUE(order_id) WHERE status = 'succeeded'` (MySQL 8 : contrainte applicative + vérif transaction si index partiel non utilisé).
- `amount` doit égaler le montant remboursable calculé au moment de l’exécution (validation service).

**Décision métier :** remboursements partiels **interdits** — retirer l’usage de `partially_refunded` ou le réserver à « jamais » avec garde code.

### 6.2 Nouvelles tables

#### `return_requests`

| Champ | Note |
|-------|------|
| `uuid` | Route key |
| `order_id` | FK |
| `user_id` | Client |
| `status` | enum workflow (voir §9) |
| `reason` | text obligatoire |
| `delivery_deadline_at` | Copie figée : `delivered_at + 7 days` pour contrôle |
| `shipping_method` | nullable jusqu’à acceptation : `courier_pickup`, `drop_off` |
| `rejection_reason` | nullable, obligatoire si rejet |
| `accepted_at`, `rejected_at`, `cancelled_at` | timestamps |
| `received_at` | réception physique entrepôt |
| `parent_return_request_id` | nullable — lien appel approuvé → nouvelle demande |
| `appeal_id` | nullable — lien appel source |
| `original_return_request_id` | nullable — première demande de la chaîne |
| indexes | `(status, created_at)`, `(order_id)`, `(user_id)` |

#### `return_request_items`

| Champ | Note |
|-------|------|
| `return_request_id`, `order_item_id` | FK |
| `quantity` | int — sélection client : `1 ≤ quantity ≤ order_items.quantity` (déc. 31, 34) |

**Comptabilité des quantités (déc. 34)** — pas de table séparée obligatoire ; agrégats **calculés** (service + éventuel cache lecture) :

| Agrégat | Définition |
|---------|------------|
| `ordered_qty` | `order_items.quantity` par `order_item_id` |
| `allocated_qty` | Σ quantités dont statut ∈ **`PENDING`, `ACCEPTED`, `IN_TRANSIT`, `RECEIVED`** (voir contrat [`REFUNDS_RETURNS_PHASE0_SPEC.md`](./REFUNDS_RETURNS_PHASE0_SPEC.md) §5) |
| `inspected_eligible_qty` | Σ quantités dont statut = **`CLOSED_ELIGIBLE`** + inspection `UNOPENED`/`GOOD` |
| `remaining_returnable_qty` | `ordered_qty - inspected_eligible_qty - allocated_qty` (≥ 0) |
| `outstanding_for_refund` | Par ligne : `ordered_qty - inspected_eligible_qty` (plancher 0) |

**Règle création demande (déc. 34) :** `requested_qty ≤ remaining_returnable_qty` par ligne.

**Règle remboursement post-retour :** `canExecuteFullRefund` = true **ssi** ∀ lignes : `inspected_eligible_qty === ordered_qty` + réconciliation financière (spec §5.5, §7).

**Anti-doublon / concurrence :**

- Transaction + `Order::lockForUpdate` ; **`requested_qty ≤ remaining_returnable_qty`** (pas seulement `allocated + requested ≤ ordered`).
- Index recommandé : `(return_request_id, order_item_id)` UNIQUE ; `(order_id)` sur `return_requests`.
- Demandes **concurrentes** : verrou commande sérialise les créations ; seconde demande reçoit 422 `RETURN_QUANTITY_EXCEEDS_AVAILABLE` si quota épuisé.
- Chaînes **appel** : nouvelle demande liée (`parent_return_request_id`, `original_return_request_id`) ; les quantités des demandes **rejetées / annulées** ne comptent plus dans `allocated_qty` mais restent en audit.

*Politique (déc. 34) :* le client peut créer une demande ne couvrant **qu’une partie** des lignes (logistique / intention de retour progressif), mais **aucun** remboursement tant que la couverture inspectée eligible n’atteint pas **100 %** de la commande. Pas de prorata, avoir, échange.

#### `return_request_media`

| Champ | Note |
|-------|------|
| `return_request_id`, `media_id` | Photos client optionnelles |

#### `return_inspections`

| Champ | Note |
|-------|------|
| `return_request_id` | FK unique (une inspection active par demande) |
| `condition` | enum `UNOPENED`, `GOOD`, `DAMAGED`, `USED`, `INCOMPLETE` |
| `notes` | nullable |
| `inspected_by_user_id`, `inspected_at` | obligatoires |

#### `return_appeals`

| Champ | Note |
|-------|------|
| `return_request_id` | demande **rejetée** d’origine (immuable) |
| `user_id`, `body` | texte client |
| `status` | `PENDING`, `APPROVED`, `REJECTED` |
| `reviewed_by_user_id`, `reviewed_at`, `decision_comment` | staff |

#### `return_restock_events` (explicite, pas automatique)

| Champ | Note |
|-------|------|
| `return_request_id`, `order_item_id`, `quantity` | |
| `stock_movement_id` | nullable FK vers `stock_movements` |
| `performed_by_user_id`, `performed_at` | |

#### `return_refund_audit_logs` (ou `commerce_audit_logs` polymorphe)

| Champ | Note |
|-------|------|
| `auditable_type`, `auditable_id` | Return, Refund, Appeal, Inspection |
| `action` | string normalisé |
| `actor_type` | `customer`, `staff`, `system` |
| `actor_id` | nullable |
| `payload` | json before/after |
| `occurred_at` | |

**Relations :** Order 1—N ReturnRequest ; ReturnRequest 1—N Items ; 0—1 Inspection ; 0—N Appeals ; Order 1—N Refund.

---

## 7. Modèles et services domaine proposés

### 7.1 Payments / Refunds

| Classe | Responsabilités |
|--------|-----------------|
| `RefundAmountCalculator` | `refundableAmount = paid_total` (source : dernier paiement `captured` ou somme paiements réussis — **à figer** : voir §12 Q1) ; inclut shipping + tax ; reflète remises via `paid_total` / `grand_total` |
| `RefundService` | **Un seul chemin** : remboursement **intégral** `paid_total` ; **aucun** paramètre `amount` client ; **aucun** endpoint partiel. Avant exécution : si `context = post_return_full` → **exiger** `FullOrderReturnEligibilityService::canExecuteFullRefund()` (déc. 34). Lock `Order` + `Payment` ; idempotence ; PSP réel ou manuel (déc. 32). Statuts : déc. 33 / §12 bis. |
| `FullOrderReturnEligibilityService` | Agrège quantités §6.2 ; expose `coverageSummary(order)` pour API/UI ; `canExecuteFullRefund` ; utilisé par admin **et** garde `RefundService` |
| `ManualRefundRecorder` | Channel `manual` : référence externe, preuves, staff, horodatage (règles 2, 32) |
| `PspRefundExecutor` | V1 : **Stripe / PayPal seulement** après `supportsVerifiedLiveRefunds()` ; **rejeter** `cmi` ; en environnement sans capacité réelle → erreur explicite, `Refund` `failed`, **aucun** changement de statut commande trompeur |

### 7.2 Returns

| Classe | Responsabilités |
|--------|-----------------|
| `ReturnEligibilityService` | `user_id` non null (déc. 30) ; `DELIVERED` + **7j** (déc. 29) ; **plusieurs** demandes si `remaining_returnable_qty > 0` (spec §5) ; refund `succeeded` → refuser nouvelle demande |
| `ReturnRequestService` | `Order::lockForUpdate` à la création ; valide `allocated_qty` §6.2 ; **payload `items[]`** ; cancel (`PENDING`) ; accept/reject ; receipt ; n’appelle **jamais** `RefundService` |
| `ReturnInspectionService` | inspection **uniquement** si `RECEIVED` → `CLOSED_ELIGIBLE` ou `REJECTED` ; `DAMAGED`/`USED`/`INCOMPLETE` jamais éligibles (spec §4–§5) |
| `ReturnAppealService` | créer appel ; review ; si approuvé → **nouvelle** `ReturnRequest` liée, **sans** réouvrir l’ancienne ; vérifier toujours `delivery_deadline_at` |
| `ReturnRestockService` | Restock **explicite** par `return_request_item` inspecté `UNOPENED`/`GOOD` uniquement ; **pas** auto ; indépendant du déclenchement refund ; peut restocker une sous-partie même si remboursement pas encore éligible (déc. 34) |
| `ReturnAuditLogger` | append log pour chaque action §3.E.23 |

### 7.3 Intégration commandes

| Modification | Détail |
|--------------|--------|
| `OrderService::transitionTo` | `REFUNDED` / `CANCELLED` post-remboursement **uniquement** via `RefundService` |
| `PreShipmentCancellationRefundService` | Déc. 6 + 33 : non expédié → refund intégral → **`CANCELLED`** + paiement **REFUNDED** (via §12 bis) ; **ne passe pas** par éligibilité retour commande complète |
| Affichage paiement | Voir **§12 bis** (`OrderPaymentStatusResolver`) — ne pas dépendre aveuglément du statut commande |

### 7.4 Intégrité financière (résumé)

- Remboursement **= montant total payé** (produits + livraison + taxes/fees inclus dans `paid_total`).
- **Une** ligne `refunds` `succeeded` par commande (index / garde transaction).
- `post_return_full` : refund **bloqué** tant que déc. 34 non satisfaite.
- Aucun code path « partial refund » ; rejeter tout `amount < refundableAmount` en développement et revue PR.

---

## 8. API proposées

Préfixe : `/api/v1`. Auth Sanctum sauf webhooks.

### 8.1 Client (compte)

| Méthode | Route | Permission | Validation |
|---------|-------|------------|------------|
| POST | `orders/{uuid}/return-requests` | owner + `user_id` (déc. 30) | `reason` ; `items[]` (≥1) ; `allocated_qty` check (déc. 34) ; 422 si dépassement ; `media_uuids[]` ; fenêtre **7j** (déc. 29) |
| GET | `orders/{uuid}/return-coverage` | owner | Résumé **commandé / alloué / inspecté eligible / manquant** pour UI (déc. 34) |
| GET | `orders/{uuid}/return-requests` | owner | Liste demandes |
| GET | `return-requests/{uuid}` | owner | Détail + statut + rejection_reason |
| POST | `return-requests/{uuid}/cancel` | owner | status must be `PENDING` |
| POST | `return-requests/{uuid}/appeals` | owner | body required ; return rejected |
| POST | `media` (existant) | auth | collection `return-requests` si autorisé |

### 8.2 Admin — Remboursements

| Méthode | Route | Permission | Validation |
|---------|-------|------------|------------|
| POST | `admin/orders/{uuid}/refunds` | `orders.refund` | `channel` ; `context` ∈ `pre_shipment_cancellation` \| `post_return_full` ; si `post_return_full` → **422** si `!canExecuteFullRefund` (déc. 34) ; Stripe/PayPal/manuel (déc. 32) ; idempotency-key ; **pas** de `amount` dans le body |
| GET | `admin/orders/{uuid}/refund-eligibility` | `orders.refund` | `{ can_execute, coverage, blocking_reasons[] }` |
| GET | `admin/refunds` | `orders.refund` ou `orders.returns.manage` | filtres date, statut, commande |
| GET | `admin/refunds/{uuid}` | idem | détail |

**Pré-expédition (règles 6, 33) :**  
`POST admin/orders/{uuid}/cancel-and-refund` — `orders.refund` + vérif non expédié → remboursement intégral → `OrderStatus::CANCELLED` + `PaymentStatus`/paiement **`REFUNDED`** + `Refund.succeeded` — **ne pas** poser `OrderStatus::REFUNDED`. Inventaire : **pas** de release post-pay / **pas** de restock auto.

### 8.3 Admin — Retours

| Méthode | Route | Permission |
|---------|-------|------------|
| GET | `admin/return-requests` | `orders.returns.manage` |
| GET | `admin/return-requests/{uuid}` | idem |
| POST | `admin/return-requests/{uuid}/accept` | idem ; body : `shipping_method` |
| POST | `admin/return-requests/{uuid}/reject` | idem ; `rejection_reason` required |
| POST | `admin/return-requests/{uuid}/mark-received` | idem |
| POST | `admin/return-requests/{uuid}/inspection` | idem ; `condition`, `notes?` |
| POST | `admin/return-requests/{uuid}/restock` | `orders.returns.manage` — corps optionnel `items[]` ; par défaut lignes inspectées éligibles ; action **explicite** (déc. 20 règle métier) |
| POST | `admin/return-appeals/{uuid}/review` | `orders.returns.manage` ; `decision`, `comment` |

### 8.4 Dashboard R&R

| Méthode | Route | Permission |
|---------|-------|------------|
| GET | `admin/returns-refunds/dashboard` | `orders.returns.manage` ou `orders.refund` | stats, compteurs par statut |

### 8.5 Webhooks (existant)

| Route | Évolution |
|-------|-----------|
| `payments/webhook/{gateway}` | Déléguer événements refund à `RefundWebhookHandler` — **ne pas** seulement mettre `payment.status=refunded` |

---

## 9. Workflows UI

### 9.1 Client — demande de retour

1. Page détail commande (`OrderDetails.tsx`) : CTA retour si utilisateur connecté propriétaire, commande avec compte (pas invité), `DELIVERED`, fenêtre **7 jours** depuis livraison réelle, **et** ∃ ligne avec `remaining_returnable_qty > 0` (plusieurs demandes concurrentes **autorisées** tant que le quota §6.2 / spec §5.2 le permet). Pas de nouvelle demande si refund `succeeded`.
2. Formulaire (déc. 34) : liste **toutes** les lignes commande avec quantités commandées ; sélection partielle autorisée pour **soumettre une étape de retour** ; bannière + checklist : « Remboursement intégral uniquement si **tous** les produits et **toutes** les quantités sont retournés et acceptés après contrôle » ; indicateur **% couverture** ; validation client si soumission partielle : confirmation explicite « Je comprends qu’un remboursement nécessite le retour complet de la commande ».
3. Commande invité : message d’orientation support **hors ligne** (pas de workflow auth invité V1 — déc. 30).
4. Suivi : statut, motif rejet, appel si rejeté ; annuler tant que `PENDING`.

### 9.2 Admin — dashboard dédié (séparé de commandes)

- Vue commande : **toutes** les demandes de retour liées (y compris appels / remplacements).
- Tableau lignes : `commandé` | `alloué (en cours)` | `reçu` | `inspecté OK` | `rejeté` | `manquant pour remboursement`.
- Indicateur binaire : **« Éligible remboursement intégral »** (déc. 34).
- KPI : en attente, acceptées, rejetées, appels, remboursements.

### 9.3 Admin — remboursement

- Bouton « Exécuter remboursement intégral » **désactivé** tant que `canExecuteFullRefund` = false (ligne ou quantité manquante, inspection échouée, refund déjà succeeded).
- Pré-expédition : flux séparé `cancel-and-refund` (déc. 33) sans exigence retour physique.
- Post-retour : wizard PSP/manuel **uniquement** si couverture 100 % inspectée eligible.
- Confirmation montant intégral calculé serveur (non éditable).
- Affichage échec PSP **sans** statut financier ou logistique trompeur (pas de `succeeded` simulé — déc. 32).
- Pré-expédition : libellé **Annulée + Remboursée** (commande `CANCELLED`, paiement `REFUNDED`) — pas « commande remboursée » via `OrderStatus::REFUNDED` (déc. 33).

---

## 10. Diagrammes de cycle de vie

### 10.1 Remboursement (financier)

```mermaid
stateDiagram-v2
    [*] --> Eligible: commande payée
    Eligible --> CheckFullReturn: context post_return_full
    CheckFullReturn --> Blocked: couverture incomplete (dec 34)
    CheckFullReturn --> RefundPending: couverture 100% OK
    Eligible --> RefundPending: context pre_shipment_cancellation
    RefundPending --> RefundSucceeded: PSP réel OK ou manuel confirmé
    RefundPending --> RefundFailed: PSP erreur / stub refusé / timeout
    RefundFailed --> RefundPending: retry contrôlé (idempotency)
    RefundSucceeded --> PreShipDone: context pre_shipment_cancellation
    RefundSucceeded --> PostReturnDone: context post_return_full
    PreShipDone --> [*]: Order CANCELLED, Payment REFUNDED
    PostReturnDone --> [*]: Order REFUNDED, Payment REFUNDED
```

*CMI : hors diagramme V1 (déc. 32).*

### 10.2 Retour (logistique)

```mermaid
stateDiagram-v2
    [*] --> PENDING: client crée (items, quota remaining_returnable_qty)
    PENDING --> CANCELLED: client annule
    PENDING --> ACCEPTED: staff accepte + mode envoi
    PENDING --> REJECTED: staff rejette + motif
    ACCEPTED --> IN_TRANSIT: enlèvement / dépôt
    IN_TRANSIT --> RECEIVED: staff mark-received
    RECEIVED --> CLOSED_ELIGIBLE: inspection UNOPENED/GOOD
    RECEIVED --> REJECTED: inspection DAMAGED/USED/INCOMPLETE
    note right of CLOSED_ELIGIBLE: Statut terminal positif (spec §4)
    REJECTED --> AppealTable: client appel (return_appeals)
    AppealTable --> PENDING: appel approuvé → nouvelle ReturnRequest liée
    note right of PENDING: Remboursement financier séparé via RefundService\nsi canExecuteFullRefund commande entière (dec 34)
```

*Statuts persistés = `ReturnRequestStatus` uniquement ([`REFUNDS_RETURNS_PHASE0_SPEC.md`](./REFUNDS_RETURNS_PHASE0_SPEC.md) §3.3–§4). Inspection interdite si statut ≠ `RECEIVED`.*

---

## 11. Matrice des permissions

| Action | Client | Gestionnaire (`orders.refund` + `orders.returns.manage`) | Administrateur |
|--------|--------|----------------------------------------------------------|----------------|
| Créer demande retour | Oui (**compte enregistré**, ses commandes — déc. 30) | Non | Non |
| Demande retour commande invité | **Non (V1)** | Non | Non |
| Annuler demande `PENDING` | Oui | Non | Non |
| Appel après rejet | Oui | Non | Non |
| Accepter / rejeter retour | Non | Oui | Oui (toutes permissions) |
| Inspection | Non | Oui | Oui |
| Restock explicite | Non | Oui | Oui |
| Exécuter remboursement | Non | Oui (**si** `canExecuteFullRefund` ou pré-expédition — déc. 34 / 33) | Oui |
| Remboursement manuel | Non | Oui | Oui |
| Voir dashboard R&R | Non | Oui | Oui |
| Annuler + rembourser pré-expédition | Non | Oui | Oui |

**Seed à mettre à jour :** ajouter `orders.returns.manage` ; inclure `orders.refund` **et** `orders.returns.manage` dans `MANAGER_PERMISSIONS` (règles 8 et 28).

---

## 12. Réponses aux questions techniques

### Q1 — Montant remboursable exact

**Contrat (Phase 0 spec §7) :** source autoritaire = **Σ paiements `captured` réussis** en **minor units** ; doit être **strictement égal** à `orders.paid_total`. Si écart → `PAYMENT_RECONCILIATION_REQUIRED` ; **ne jamais** modifier `paid_total` pour forcer un refund. Montant refund intégral = `successful_capture_minor` (livraison/taxes inclus dans le capture effectif). Client ne soumet pas de montant.

### Q2 — Doublons refund / webhook

- Header `Idempotency-Key` sur `POST refunds`.
- Colonne unique `idempotency_key` sur `refunds`.
- Webhook : clé idempotence = `gateway + event_id` (Stripe) stockée dans `payment_transactions` ou table `webhook_receipts`.
- Verrou `Payment::lockForUpdate()` + vérif `refunds.status=succeeded` existant pour `order_id`.

### Q3 — PSP réel vs simulé

- `PaymentGatewayInterface::supportsVerifiedLiveRefunds(): bool` + config par gateway (**stripe**, **paypal** seulement V1).
- **CMI :** `supportsVerifiedLiveRefunds()` = **false** en V1 ; toute tentative PSP CMI → erreur `CMI_REFUND_NOT_SUPPORTED_V1` (déc. 32).
- En **stub** ou non vérifié : `RefundService` **refuse** le channel PSP — **jamais** `PaymentResult::captured` simulé comme succès financier.
- `PaymentResult` : champ `simulated: bool` ; si `true`, traiter comme **échec** côté `RefundService`.

### Q4 — Échec PSP sans statut financier faux

- Ordre : créer `Refund` `pending` → appel PSP **réel** (Stripe/PayPal) → si échec ou stub : `failed`, **pas** de MAJ `refunded_total`, **pas** de transition commande, **pas** de succès simulé (déc. 32).
- Commande reste `PAID` / `DELIVERED` / `PROCESSING` / etc.

### Q5 — Sync Refund / Payment / Order (déc. 33 + post-retour)

| Contexte | `refunds.status` | `payments` | `orders.status` | `orders.refunded_total` | Affichage `payment_status` |
|----------|------------------|------------|-----------------|-------------------------|----------------------------|
| Pré-expédition annulation + remboursement | `succeeded` | `refunded_amount = paid`, `status = refunded` | **`CANCELLED`** | `= paid_total` | **`REFUNDED`** (**§12 bis**, pas `fromOrderStatus`) |
| Post-retour livré, remboursement intégral | `succeeded` | idem | **`REFUNDED`** | `= paid_total` | `REFUNDED` |
| Échec | `failed` | inchangé | inchangé | inchangé | inchangé |

`partially_refunded` : **non utilisé** (remboursement intégral seul). Transaction `DB::transaction` unique.

### Q6 — Bloquer `REFUNDED` sans refund

- `OrderService::transitionTo(REFUNDED)` : lever exception sauf si `RefundService` passe un **internal flag** (classe dédiée `OrderRefundMarker` dans même domaine) ou transition via `RefundService::applyOrderRefundedState()` seule.

### Q7 — Webhook refund actuel

- **Court terme :** traiter `charge.refunded` comme **notification** → enqueue réconciliation, **ne pas** écraser seul `payment.status`.
- **Cible :** matcher montant + créer/mettre à jour `Refund` puis sync (Phase 2).

### Q8 — Invariants inventaire

- Aucun hook sur `RefundService` / `ReturnRequestService` vers `release` post-pay.
- Restock uniquement `ReturnRestockService` → `TYPE_IN` référencé `return_request_id`.
- Tests régression : réutiliser T5 post-paiement + nouveaux tests restock/refund.

### Q9 — Restock explicite

- Endpoint dédié ; vérif inspection `UNOPENED`/`GOOD` ; idempotence par `return_restock_events` (pas double `IN` pour même ligne).

### Q10 — Permissions backend

- Uniquement middleware `permission:` sur routes admin ; policies client sur `Order` / `ReturnRequest`.
- Jamais se fier au frontend (`staffCanManageOrder` insuffisant pour refund).

### Q11 — Appels et préservation rejet

- `return_requests.parent_return_request_id` / `original_return_request_id` / `appeal_id`.
- Statut demande rejetée **immuable** (pas de UPDATE status → PENDING).

### Q12 — Concurrence

- `Order::lockForUpdate()`, `ReturnRequest::lockForUpdate()`, contraintes uniques, transactions courtes.
- Double acceptation : vérifier statut après lock.

---

## 12 bis. `PaymentStatus` — conception rétrocompatible (déc. 33)

**Contrat détaillé :** [`REFUNDS_RETURNS_PHASE0_SPEC.md`](./REFUNDS_RETURNS_PHASE0_SPEC.md) **§9** (référence normative).

### Problème constaté

`PaymentStatus::fromOrderStatus(OrderStatus)` mappe **`CANCELLED` → `UNPAID`**, faux après remboursement pré-expédition réussi (déc. 33).

### Principe

Trois axes indépendants : `orders.status`, faits financiers (`payments`, `refunded_total`, captures), orchestration `refunds`. **Ne pas** dériver `payment_status` du seul statut commande. **Ne pas** afficher `REFUNDED` depuis seul `refunds.status = succeeded`.

### `OrderPaymentStatusResolver` — résumé

`REFUNDED` **uniquement** si réconciliation OK (`paid_total_minor === successful_capture_minor === refunded_total_minor > 0`) et paiements capturés passés `refunded` (spec §9.2). Sinon `PAID` / `UNPAID` / `PENDING` / `FAILED` selon captures et échecs. Égalité **stricte** en minor units (pas d’epsilon).

`fromOrderStatus` : **déprécié** pour l’API (test PS7).

### Règles de transition (indépendantes)

| Événement | `orders.status` | `payments` | `refunds` | `payment_status` (dérivé) |
|-----------|-----------------|------------|-----------|----------------------------|
| Annulation **non payée** (invité / timeout) | `CANCELLED` | inchangé ou `cancelled` | — | `UNPAID` |
| Pré-expédition payée + refund OK (déc. 33) | `CANCELLED` | `refunded`, montants alignés | `succeeded` | **`REFUNDED`** |
| Post-retour complet + refund OK (déc. 34) | `REFUNDED` | `refunded` | `succeeded` | **`REFUNDED`** |
| Refund **échoué** | inchangé | inchangé | `failed` | inchangé (`PAID` si encore payé) |
| Webhook refund reçu **après** succès API | inchangé | réconcilié | idempotent | `REFUNDED` si montant intégral |

### Webhook reconciliation

`RefundWebhookHandler` : matcher `order_id` / `payment_id` ; si montant = intégral attendu et pas de `Refund.succeeded` → compléter ou confirmer ; **ne jamais** passer `payment.status=refunded` sans ligne `refunds` cohérente ; si montant partiel reçu du PSP → **rejeter / alerter** (pas de chemin partiel V1).

### Rétrocompatibilité

- Commandes historiques `CANCELLED` non payées : résolveur → `UNPAID` (inchangé côté UX).
- Commandes `REFUNDED` sans ligne `refunds` : script repérage §19 ; affichage basé sur `refunded_total` si renseigné.
- `OrderResource` / admin : champ `payment_status` calculé via résolveur ; tests snapshot API.

### Tests planifiés (PaymentStatus)

| # | Scénario |
|---|----------|
| PS1 | `CANCELLED` + `paid_total=0` → `UNPAID` |
| PS2 | `CANCELLED` + refund succeeded pré-expédition → `REFUNDED` |
| PS3 | `REFUNDED` post-retour + refund succeeded → `REFUNDED` |
| PS4 | `DELIVERED` + payé, refund failed → reste `PAID` |
| PS5 | Webhook refund intégral idempotent → `REFUNDED` une seule fois |
| PS6 | Webhook montant < `paid_total` → pas de `REFUNDED`, alerte / failed |
| PS7 | `fromOrderStatus` seul ne doit plus être la source API (régression) |

---

## 13. Stratégie PSP & webhooks (déc. 32)

| Gateway | V1 | Plan |
|---------|-----|------|
| **Stripe** | Autorisé **si** capacité remboursement live **vérifiée** (doc + test bac à sable/signé) | Intégration API réelle ; webhook `charge.refunded` → `RefundWebhookHandler` ; pas de succès fictif |
| **PayPal** | Idem | API refund capture + webhook `PAYMENT.CAPTURE.REFUNDED` réconcilié |
| **CMI** | **Hors périmètre V1** | Remboursements CMI = **manuel** jusqu’à validation API/fournisseur ; `PaymentGatewayManager` / `RefundService` **rejettent** `channel=psp` + `gateway=cmi` ; ne pas appeler `CMIGateway::refund()` en production V1 |

**Webhook :** idempotence obligatoire ; jamais `payment.status=refunded` sans enregistrement `Refund` cohérent ; ignorer ou mettre en file les événements refund tant que Phase 2 n’est pas prête.

---

## 14. Notifications & email

| Événement | In-app (`database`) | Mail |
|-----------|---------------------|------|
| Changement statut retour | Oui | Oui |
| Rejet + motif | Oui | Oui |
| Appel déposé / décidé | Oui | Oui |
| Remboursement exécuté | Oui | Oui |

Pattern : notifications Laravel ciblant `$order->user` ; email invité sur `customer_email` si besoin.

**Frontend :** nouvelle section compte ou cloche consommant l’API existante `Notifications/Http/Controllers/NotificationController.php`.

---

## 15. Conception audit log

- Table append-only §6.2 ; **chaque** méthode service appelle `ReturnRefundAuditLogger::record(action, actor, auditable, payload)`.
- Actions normalisées : `return.created`, `return.cancelled`, `return.accepted`, `return.rejected`, `return.received`, `inspection.recorded`, `restock.performed`, `refund.initiated`, `refund.succeeded`, `refund.failed`, `appeal.created`, `appeal.reviewed`, `return.created_from_appeal`, `payment.reconciliation_proposed`, `payment.reconciliation_approved` (runbook spec §16).
- Ne pas supprimer les entrées ; conservation conformité.

---

## 16. Stratégie sécurité inventaire

**Norme :** [`REFUNDS_RETURNS_PHASE0_SPEC.md`](./REFUNDS_RETURNS_PHASE0_SPEC.md) **§11** (contrat).

- Aucun release / adjust / restock automatique depuis refund ou transitions retour.
- Restock **uniquement** endpoint explicite post-`CLOSED_ELIGIBLE`.
- `OrderInventoryTransitionPolicy` et réservation S1 / post-paiement **inchangés**.
- Tests régression §18 ; checklist PR grep domaine Returns/Refunds → pas d’`InventoryService` non autorisé.

---

## 17. Cas limites & échecs

| Scénario | Comportement attendu |
|----------|---------------------|
| Demande retour jour 8 | 422 `RETURN_WINDOW_EXPIRED` |
| Commande non `DELIVERED` | pas de demande retour (sauf pré-expédition = flux refund sans retour) |
| Double clic remboursement | idempotency → même résultat ou 409 |
| Webhook refund avant API | réconciliation, pas double montant |
| Inspection négative | rejet, pas refund, pas restock |
| Appel approuvé hors délai 7j | refuser nouvelle demande (règle 27) |
| Commande multi-paiement | **à trancher** (Q1) |
| Client invité (déc. 30) | API retour **403** `GUEST_RETURN_NOT_SUPPORTED` ; UI sans formulaire ; support hors ligne hors scope |
| Sélection partielle (déc. 31 + 34) | Demandes partielles autorisées ; **aucun** refund tant que couverture inspectée ≠ 100 % ; messages UI/admin explicites |
| Deux demandes sur même ligne | Somme `allocated_qty` ≤ `ordered_qty` ; 422 si dépassement |
| Inspection OK sur 1 article, reste manquant | Pas de refund ; admin bouton désactivé |
| Inspection échoue sur une ligne déjà OK ailleurs | Ligne en échec compte dans `blocking_reasons` ; refund bloqué |
| Appel → nouvelle demande | Quantités ré-allouées ; chaîne `original_return_request_id` conservée |
| Commande `CANCELLED` + paiement remboursé (déc. 33) | `OrderPaymentStatusResolver` §12 bis |
| Refund succeeded sans retour complet (tentative) | `RefundService` refuse `post_return_full` avec 422 |
| Remboursement PSP OK, DB fail | transaction rollback ; retry PSP idempotent |

---

## 18. Stratégie de tests

| Phase | Tests backend (Feature + Unit) | Tests frontend |
|-------|-------------------------------|----------------|
| 0-1 | Calculator ; idempotency ; gardes `RefundService` ; pré-expédition déc. 33 ; **PS1–PS7** §12 bis ; CMI refusé ; **aucun** endpoint `partial refund` | — |
| 2 | Webhook Stripe/PayPal ; idempotence ; PS5–PS6 | — |
| 3 | 7-day rule ; guest 403 ; `items[]` ; allocation qty ; **D34-1, D34-2, D34-4, D34-5, D34-9** | Bannière déc. 34 ; couverture % |
| 4 | Inspect/reject/appeal ; **D34-6, D34-7, D34-8** | Tableau quantités admin |
| 5 | Restock lignes inspectées ; no auto | — |
| 6 | `refund-eligibility` ; refund bouton désactivé si incomplet ; **D34-10, D34-11** | — |
| 7 | Notifications ; audit ; E2E parcours complet | Notification UI |

### Couverture explicite — décision 34 (+ intégrité financière)

| ID | Scénario |
|----|----------|
| D34-1 | Commande multi-lignes : une seule ligne sélectionnée → demande créée ; `canExecuteFullRefund` = false |
| D34-2 | Plusieurs lignes mais quantité totale < commande → pas de refund |
| D34-3 | Toutes lignes et quantités inspectées `UNOPENED`/`GOOD` → `canExecuteFullRefund` = true |
| D34-4 | Double demande dépassant `ordered_qty` sur une ligne → 422 |
| D34-5 | Deux demandes complémentaires couvrant 100 % → éligible après dernière inspection |
| D34-6 | Demande rejetée / annulée : quantités libérées de `allocated_qty`, historique conservé |
| D34-7 | Une ligne inspection `DAMAGED` → refund bloqué même si autres lignes OK |
| D34-8 | Appel approuvé → nouvelle demande liée ; comptabilité quantités correcte |
| D34-9 | Créations concurrentes (tests parallèles / lock) → pas de sur-allocation |
| D34-10 | Admin tente refund avec couverture incomplète → 422 |
| D34-11 | Refund succeeded une fois ; seconde tentative → 409 ; `refunded_total = paid_total` |
| D34-12 | Aucun service/route n’accepte `amount < paid_total` (scan tests + negatif controller) |

Réutiliser patterns `OrderInventoryTransitionTest`, `AdminOrderManagementTest`, `OrderCustomerAuthorizationTest`.

---

## 19. Migration & rétrocompatibilité

- Migrations **additives** uniquement ; pas de rewrite `refunds` existants (table vide en pratique).
- Données historiques : commandes `REFUNDED` manuelles en DB sans ligne `refunds` → script **lecture seule** de repérage ; pas de backfill automatique sans validation.
- Webhook : désactiver mapping `payment.status=refunded` jusqu’à Phase 2 prête.
- Page légale : alignement **7 jours** (déc. 29) **après** revue juridique Maroc documentée.

---

## 20. Questions techniques résiduelles (non bloquantes si tranchées en Phase 0)

| # | Sujet | Statut |
|---|--------|--------|
| T1 | Calcul `paid_total` vs Σ `captured` | **Figé** — spec Phase 0 §7 : égalité stricte ou blocage réconciliation |
| T2 | `partially_refunded` en base | Désutilisé (règle remboursement intégral) — garde code |

*Les anciennes questions O1–O6 sont **tranchées** par les décisions 29–34 (O3 / conflit 31 résolu par **34**).*

---

## 20 bis. Owner Decisions Requiring Final Confirmation

### RÉSOLU — Retour partiel vs remboursement intégral (décisions 31 + 34)

| | |
|-|-|
| **Règle approuvée (34)** | Sélection partielle à la création **autorisée** ; remboursement intégral **uniquement** si retour + inspection **100 %** de la commande ; sinon **aucun** remboursement. |
| **Statut** | **CONFIRMÉ** — implémentation via `FullOrderReturnEligibilityService` + UI §9. |

### RÉSOLU — ODR-1 / ODR-2 (spec Phase 0)

| | |
|-|-|
| **ODR-1** | Décision **19** : libellé vérifié (transcript propriétaire 2026-12-06) — spec §15. |
| **ODR-2** | Runbook écart `paid_total` / captures — spec §16. |

### RÉSOLU / APPROUVÉ — ODR-3 (double revue réconciliation V1)

| | |
|-|-|
| **Règle** | Deux staff **distincts**, chacun **`orders.refund`** : A enquête + `payment.reconciliation_proposed` ; B revue indépendante + `payment.reconciliation_approved` ; pas de double rôle ; audit complet ; refund bloqué jusqu’à B ; **pas** de refund auto après réconciliation ; **pas** de nouvelle permission. |
| **Référence** | [`REFUNDS_RETURNS_PHASE0_SPEC.md`](./REFUNDS_RETURNS_PHASE0_SPEC.md) §16.3–16.3 bis |

### BLOQUANT — Revue juridique politique 7 jours (décision 29) — publication uniquement

| | |
|-|-|
| **Exigence** | Avant publication de `ReturnPolicy.tsx` / i18n alignés sur **7 jours calendaires** depuis livraison réelle, **vérifier la conformité** avec la réglementation marocaine de protection du consommateur. |
| **Principe** | La fenêtre opérationnelle interne **7j** ne doit pas être présentée comme annulant des droits légaux plus favorables. |
| **Livrable attendu** | Note juridique ou validation formelle archivée (hors dépôt code). |
| **Statut** | **NON CONFIRMÉ — BLOQUANT** pour **publication** front légale (`ReturnPolicy.tsx`, i18n) ; **ne bloque pas** l’implémentation backend de la fenêtre 7j (déc. **29** opérationnelle). |

### CONFIRMÉ — Décisions intégrées au plan (ne pas re-demander)

| Décision | Statut plan |
|----------|-------------|
| 29 fenêtre 7j opérationnelle | Intégrée (`ReturnEligibilityService`, validation API, plan `ReturnPolicy.tsx`) |
| 30 invités hors ligne V1 | Intégrée |
| 32 CMI hors V1 ; pas de faux succès PSP | Intégrée |
| 33 pré-expédition `CANCELLED` + paiement `REFUNDED` | Intégrée |
| 34 retour commande complète requis pour refund | Intégrée |

### À SURVEILLER — Conflits techniques découlant des décisions

| Conflit | Mitigation proposée |
|---------|---------------------|
| `PaymentStatus::fromOrderStatus(CANCELLED)` vs déc. 33 | **§12 bis** `OrderPaymentStatusResolver` — Phase 0/1 |
| Dashboard CA (`AdminDashboardService`) et commandes `CANCELLED` remboursées | Exclure du CA selon règles existantes ; documenter reporting remboursements séparé |
| `OrderInventoryTransitionTest::test_t5` utilise `OrderStatus::REFUNDED` | Conserver pour chemin **post-retour** ; ajouter tests pré-expédition `CANCELLED` |

---

## 21. Phases d’implémentation détaillées

### Phase 0 — Architecture & schéma

| | |
|-|-|
| **Objectif** | Schéma returns/refunds ; permissions ; gardes financières ; **§12 bis** ; squelette `FullOrderReturnEligibilityService`. |
| **Créer** | Migrations §6 ; enums ; `ReturnRefundAuditLogger` ; `orders.returns.manage` ; contrat résolveur paiement. |
| **Modifier** | `PermissionsSeeder.php` ; `OrderService.php` ; spec `OrderResource.payment_status`. |
| **Dépendances** | **Approbation explicite** propriétaire pour démarrer Phase 0 ; juridique **29** bloque **publication** légale uniquement. |
| **Tests** | Garde transitions ; migration smoke ; PS1, PS7. |
| **Critères d’acceptation** | Pas de contournement `RefundService` ; données supportent items + agrégats déc. 34 ; résolveur paiement spécifié en tests unitaires. |
| **Exécution 2026-12-09** | Spec initiale + **révision corrections** (contrat [`REFUNDS_RETURNS_PHASE0_SPEC.md`](./REFUNDS_RETURNS_PHASE0_SPEC.md)). Code/migrations **non** réalisés. **Phase 1** = implémentation sous approbation séparée. |

### Phase 1 — Domaine Refund & intégrité financière

| | |
|-|-|
| **Objectif** | Remboursement intégral ; manuel V1 ; PSP Stripe/PayPal **refusés tant que non vérifiés** (pas de simulate) ; `PreShipmentCancellationRefundService` (déc. 33). |
| **Créer** | `RefundService`, `RefundAmountCalculator`, `PreShipmentCancellationRefundService`, `AdminRefundController`, requests/resources, routes. |
| **Modifier** | `Refund`, `Payment`, `OrderPaymentStatusResolver`, `Admin/Routes/api.php` ; CMI non exposé refund V1. |
| **Dépendances** | Phase 0. |
| **Tests** | Integral amount ; D34-10, D34-11, D34-12 ; PS2–PS4 ; pré-expédition déc. 33 ; CMI 422 ; inventaire inchangé. |
| **Critères** | `post_return_full` impossible sans éligibilité 100 % ; un seul succeeded ; payment_status correct. |

### Phase 2 — PSP & webhooks (Stripe / PayPal uniquement)

| | |
|-|-|
| **Objectif** | Activer remboursements **réels** après validation technique ; réconciliation webhook ; **CMI toujours hors scope**. |
| **Créer** | `RefundWebhookHandler`, `WebhookReceipt` (optionnel), jobs retry. |
| **Modifier** | `PaymentService::handleWebhook`, `StripeGateway`, `PayPalGateway` (HTTP réel), config ; **ne pas** activer `CMIGateway::refund` en V1. |
| **Dépendances** | Phase 1 ; preuve « genuine PSP refund support » (déc. 32). |
| **Tests** | Webhook idempotent ; production refuse stub ; CMI refund endpoint absent ou 422. |
| **Critères** | Aucun `payment.status=refunded` sans `Refund` ; aucun succès simulé en prod. |

### Phase 3 — Demandes de retour (client)

| | |
|-|-|
| **Objectif** | API + 7j ; items + **allocation** ; endpoint `return-coverage` (déc. 34). |
| **Créer** | `Domains/Returns/*`, controllers client, resources, policies. |
| **Modifier** | `Orders/Routes/api.php` ; `OrderResource` (lien return_requests si chargé). |
| **Dépendances** | Phase 0 (tables). |
| **Tests** | Window, auth cross-user, cancel, media attach. |
| **Critères** | Client voit statut et motif rejet ; audit `return.created`. |

### Phase 4 — Inspection, acceptation, rejet, appels

| | |
|-|-|
| **Objectif** | Flux staff ; `FullOrderReturnEligibilityService` alimente admin ; pas d’exécution refund ici. |
| **Créer** | `ReturnInspectionService`, `ReturnAppealService`, admin controllers. |
| **Modifier** | Notifications (classes mail/database). |
| **Dépendances** | Phase 3. |
| **Tests** | Reject damaged, appeal creates new request, original stays rejected, deadline on appeal. |
| **Critères** | Règles 18–27 respectées ; notifications sur chaque transition. |

### Phase 5 — Restock explicite

| | |
|-|-|
| **Objectif** | `TYPE_IN` lié return, conditions UNOPENED/GOOD uniquement. |
| **Créer** | `ReturnRestockService`, endpoint admin restock. |
| **Modifier** | `InventoryService` (méthode dédiée minime, référence mouvement). |
| **Dépendances** | Phase 4. |
| **Tests** | No restock on DAMAGED ; double restock blocked. |
| **Critères** | Aucun stock sans action staff explicite. |

### Phase 6 — UI admin & client

| | |
|-|-|
| **Objectif** | Dashboard R&R séparé ; formulaires ; flux remboursement. |
| **Créer** | `AdminReturnsRefunds.tsx`, APIs, hooks, routes ; UI retour `OrderDetails`. |
| **Modifier** | `routes/index.tsx`, `AdminLayout` nav, i18n. |
| **Dépendances** | Phases 1–5 APIs stables. |
| **Tests** | Vitest mappers ; intégration login staff. |
| **Critères** | Opérations staff réalisables sans passer par page commandes générale. |

### Phase 7 — Durcissement final

| | |
|-|-|
| **Objectif** | Audit complet, monitoring, E2E, publication légale **après** avis juridique (déc. 29). |
| **Créer** | — (pré-expédition déplacé **Phase 1** selon déc. 33). |
| **Modifier** | `ReturnPolicy.tsx` + i18n (post-juridique) ; dashboard ventes / remboursements ; rate limits. |
| **Tests** | E2E D34-* ; guest ; pré-expédition ; parcours 100 % retour ; permissions. |
| **Critères** | §16 verte ; publication `ReturnPolicy` **après** juridique 29 ; revue sécurité. |

---

## 22. Fichiers probables par phase (synthèse)

| Phase | Créations principales | Modifications principales |
|-------|----------------------|---------------------------|
| 0 | migrations returns ; `FullOrderReturnEligibilityService` (stub) ; `OrderPaymentStatusResolver` | `OrderService.php`, `PermissionsSeeder.php` |
| 1 | `RefundService.php`, `PreShipmentCancellationRefundService.php`, `AdminRefundController.php` | `Refund.php`, `OrderPaymentStatusResolver.php`, `OrderResource.php`, `Admin/Routes/api.php` |
| 2 | `RefundWebhookHandler.php` | `PaymentService.php`, gateways |
| 3 | `Domains/Returns/**`, client controllers | `Orders/Routes/api.php` |
| 4 | Appeal/Inspection services, admin return controllers | Notifications classes |
| 5 | `ReturnRestockService.php` | `InventoryService.php` |
| 6 | `AdminReturnsRefunds.tsx`, APIs client retour | `OrderDetails.tsx`, `ReturnPolicy.tsx` (texte **après** juridique), routes, i18n |
| 7 | — | `ReturnPolicy.tsx`, i18n, dashboard, tests E2E |

---

## 23. Critères d’acceptation globaux (V1)

- Décisions **1–34** respectées dans code, API, UI et tests.
- Remboursement **intégral** uniquement ; **zéro** chemin partiel (D34-12).
- Post-retour : refund **bloqué** tant que couverture inspectée ≠ 100 % (déc. 34).
- Pré-expédition : `CANCELLED` + payment **REFUNDED** sans `OrderStatus::REFUNDED` (déc. 33).
- `payment_status` via **§12 bis**, pas via mapping aveugle commande → paiement.
- Permissions **server-side** ; audit complet ; notifications ; appels → nouvelle demande.
- Inventaire : pas de restock auto ; politiques S1 / post-paiement inchangées.
- Publication texte légal 7j **uniquement** après note juridique Maroc (déc. 29).

---

## 24. Évaluation de readiness (post décision 34)

| # | Question | Réponse |
|---|----------|---------|
| 1 | Conflit décisions **31 / 34** entièrement résolu ? | **Oui** — politique unique : sélection partielle OK, refund uniquement si commande entièrement retournée et inspectée eligible. |
| 2 | Design **PaymentStatus** techniquement résolu ? | **Oui dans la spec Phase 0 §9** ; implémentation + tests PS1–PS7 en Phase 1. |
| 3 | Autres décisions métier non résolues ? | **Aucune ODR** (1–3 **RÉSOLUS**). **L1** : publication légale **29** seulement. T1 figé spec §7. |
| 4 | **Phase 0** prête à démarrer ? | **Oui**, sur le plan (schéma, résolveur, squelette éligibilité) — **sous réserve de votre approbation explicite** pour ouvrir l’implémentation. |
| 5 | **Phase 1** bloquée par des dépendances ? | **Non** métier ; dépend **uniquement** de la complétion Phase 0 + pas de blocage juridique pour le **code** backend refund. |
| 6 | Risques résiduels | Voir liste ci-dessous. |

### Risques résiduels (précis)

1. **Webhook refund** mal réconcilié avant Phase 2 → état paiement incohérent (mitigation : file d’attente / pas de MAJ aveugle).
2. **Succès PSP simulé** en prod si garde déc. 32 contournée (mitigation : tests + refus stub).
3. **Complexité UX** retours progressifs (plusieurs demandes) — charge support si copy insuffisante (mitigation : couverture % + admin tableau quantités).
4. **Concurrence** sur allocation quantités — doit être validée par D34-9 en implémentation.
5. **Revue juridique 29** retardée → risque publication d’un texte 7j non conforme (bloqueur **publication** uniquement).
6. **Stripe/PayPal** : capacité refund live non encore prouvée (déc. 32) → Phase 2 conditionnelle.
7. **Multi-paiements** (T1) : calcul `paid_total` à figer avant edge cases financiers rares.
8. **Reporting CA** : commandes `CANCELLED` remboursées — clarifier tableaux de bord (§20 bis).

**Inventaire :** aucune proposition du plan n’introduit restock automatique ni contournement des politiques réservation / release / post-paiement validées.

---

*Révision planification 2026-12-09 (décision **34** + §12 bis PaymentStatus) — **aucun** code source applicatif modifié, **aucune** migration exécutée, **aucune** donnée MySQL altérée, **aucun** package installé.*

**Ne pas démarrer la Phase 0 ni aucune implémentation sans votre approbation explicite.**