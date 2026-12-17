# Audit technique READ-ONLY — Refunds & Returns (AUROUS)

**Projet :** `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Date :** 2026-12-06  
**Méthode :** inspection statique du code (backend Laravel 12, frontend React), sans exécution de tests, migrations, seeders ni accès MySQL en écriture.  
**Périmètre inventaire :** le correctif **Inventory Post-Payment** validé n’a **pas** été modifié ni réévalué en profondeur ; constats limités aux interactions refund/return ↔ stock.

---

## Verdict global : **FAIL**

Le domaine **Refunds & Returns** n’est **pas opérationnel** en production : schéma BDD et stubs PSP existent, mais **aucun flux métier** ne crée de remboursement, ne synchronise les montants, ne expose d’API admin/client dédiée, et **aucun workflow de retour physique** n’est implémenté.  
Points positifs : **pas de restock automatique** au remboursement ; **admin ne peut pas** forcer `REFUNDED` via l’UI ; inventaire post-paiement reste cohérent si quelqu’un appelle `transitionTo(REFUNDED)` sans toucher au stock.

---

## 1. Executive summary

| Domaine | État réel |
|---------|-----------|
| **Remboursements financiers** | Modèle `Refund`, table `refunds`, champs `refunded_amount` / `refunded_total`, méthodes `refund()` sur gateways — **jamais branchés** à un service applicatif ni à une route API. |
| **Statut commande `REFUNDED`** | Présent dans l’enum et le graphe ; **bloqué** pour le back-office (`AdminOrderTransitionService`) ; atteignable uniquement via **`OrderService::transitionTo` direct** (hors garde paiement) — aujourd’hui **uniquement en test**. |
| **Webhooks PSP « refund »** | Stripe / PayPal mappent des événements vers le statut `'refunded'`, mais **`PaymentService::handleWebhook`** ne crée pas de `Refund`, ne met pas à jour `refunded_amount` / `refunded_total`, ne passe pas la commande en `REFUNDED`. |
| **Retours produits** | **Aucune** entité (table, modèle, API) pour demande / acceptation / lignes / quantités. Statut colis `shipments.status = returned` = **logistique transport**, sans lien stock. Page légale CMS **texte statique** uniquement. |
| **Inventaire** | Paiement → `commit` (`out`) ; `REFUNDED` / remboursement → **aucun** mouvement stock (conforme aux règles impératives). Restock = `InventoryService::adjust()` manuel (`TYPE_ADJUSTMENT`), hors commande. |
| **Sécurité** | Permission `orders.refund` **définie en seeder**, **jamais vérifiée** dans le code. Pas d’endpoint refund exploitable par un client. |

---

## 2. Architecture existante (chemins)

### 2.1 Backend — Paiements & remboursements

| Composant | Chemin |
|-----------|--------|
| Modèle remboursement | `backend/app/Domains/Payments/Models/Refund.php` |
| Modèle paiement | `backend/app/Domains/Payments/Models/Payment.php` (`refunded_amount`, `refundableAmount()`) |
| Service paiement | `backend/app/Domains/Payments/Services/PaymentService.php` (`initiate`, `handleWebhook` uniquement) |
| Contrôleur | `backend/app/Domains/Payments/Http/Controllers/PaymentController.php` |
| Routes | `backend/app/Domains/Payments/Routes/api.php` — `methods`, `webhook/{gateway}`, `orders/{uuid}/pay` |
| Interface gateway | `backend/app/Domains/Payments/Contracts/PaymentGatewayInterface.php` (`refund()`) |
| Gateways | `backend/app/Domains/Payments/Gateways/StripeGateway.php`, `PayPalGateway.php`, `CMIGateway.php` |
| Transactions | `backend/app/Domains/Payments/Models/PaymentTransaction.php` ; migration type `refund` autorisé |
| Migration refunds | `backend/database/migrations/2026_09_15_000173_create_refunds_table.php` |
| Migration payments | `backend/database/migrations/2026_09_15_000171_create_payments_table.php` (`refunded`, `partially_refunded`) |

### 2.2 Backend — Commandes

| Composant | Chemin |
|-----------|--------|
| Statuts | `backend/app/Domains/Orders/Enums/OrderStatus.php` (`REFUNDED`, transitions depuis cycle payé) |
| Dérivé affichage | `backend/app/Domains/Orders/Enums/PaymentStatus.php` (`REFUNDED` si commande `REFUNDED`) |
| Orchestration | `backend/app/Domains/Orders/Services/OrderService.php` (`transitionTo` — inventaire : `commit` si `PAID`, release si policy) |
| Admin transitions | `backend/app/Domains/Orders/Services/AdminOrderTransitionService.php` (`BLOCKED_TARGETS` : `PAID`, `REFUNDED`) |
| Admin API | `backend/app/Domains/Orders/Http/Controllers/AdminOrderController.php` — index, show, `PATCH .../status`, `PATCH .../shipping` |
| Routes admin | `backend/app/Domains/Admin/Routes/api.php` — middleware `permission:orders.view|manage|manage_shipping` |
| Client API | `backend/app/Domains/Orders/Routes/api.php` — CRUD commande + `cancel` |
| Ressources | `backend/app/Domains/Orders/Http/Resources/OrderResource.php` (`refunded_total` exposé) |
| Relation | `backend/app/Domains/Orders/Models/Order.php` — `refunds()` HasMany |

**Absent :** `RefundService`, `RefundController`, repository refund, enum statut remboursement dédié, jobs retry, événements `RefundProcessed`, listeners, notifications refund.

### 2.3 Backend — Expédition (≠ retour marchandise)

| Composant | Chemin |
|-----------|--------|
| Shipments | `backend/database/migrations/2026_09_15_000182_create_shipments_table.php` — enum inclut `returned` |
| Mise à jour admin | `backend/app/Domains/Orders/Services/AdminOrderShippingService.php` |
| Request | `backend/app/Domains/Orders/Http/Requests/AdminUpdateOrderShippingRequest.php` (`shipment_status` peut être `returned`) |

Aucun appel `InventoryService` depuis ces services.

### 2.4 Inventaire (lecture seule, non modifié)

| Composant | Chemin |
|-----------|--------|
| Service | `backend/app/Domains/Inventory/Services/InventoryService.php` |
| Policy transitions | `backend/app/Domains/Orders/Services/OrderInventoryTransitionPolicy.php` |
| Mouvements | `backend/app/Domains/Inventory/Models/StockMovement.php` (`TYPE_IN` existe, non lié aux retours) |

### 2.5 Frontend

| Zone | Chemin | Rôle réel |
|------|--------|-----------|
| Admin commandes | `frontend/src/pages/admin/AdminOrders.tsx` | Filtre paiement `refunded`, changement statut via `allowed_admin_transitions` — **pas** de bouton remboursement |
| API admin | `frontend/src/api/adminOrdersApi.ts` | `PATCH /admin/orders/{uuid}/status` uniquement |
| Mapper | `frontend/src/api/adminOrderMapper.ts` | Filtre `refunded` → `payment_status=refunded` |
| Compte client | `frontend/src/pages/account/OrderDetails.tsx` | Annulation seulement ; texte i18n « pas de remboursement automatique à l’annulation » |
| Légal | `frontend/src/pages/legal/ReturnPolicy.tsx` | Politique **marketing** (email retours@aurous.ma), **pas** d’API |
| Badges | `frontend/src/components/features/PaymentStatusBadge.tsx`, `OrderStatusBadge.tsx` | Affichage statut `refunded` |

### 2.6 Permissions & seed

| Élément | Chemin |
|---------|--------|
| Permission | `backend/database/seeders/PermissionsSeeder.php` — `orders.refund` |
| Manager | **N’inclut pas** `orders.refund` dans `MANAGER_PERMISSIONS` |
| Admin | Reçoit toutes les permissions (dont `orders.refund`) |

Recherche globale `orders.refund` dans le code applicatif : **aucune** vérification middleware / policy / controller.

---

## 3. État réel des Refunds

### 3.1 Création et enregistrement

| Question | Verdict | Preuve |
|----------|---------|--------|
| Comment un remboursement est créé ? | **FAIL** | Aucun `Refund::create` / `new Refund` dans tout le dépôt (grep vide hors modèle). |
| Lien payment / order | **PARTIAL** | Schéma FK `refunds.payment_id`, `refunds.order_id` ; relation Eloquent `Refund`, `Payment::refunds()`, `Order::refunds()`. |
| Flux admin | **FAIL** | Pas de route `POST .../refund` ; `REFUNDED` dans `BLOCKED_TARGETS` (`AdminOrderTransitionService` l.18-21). |
| Flux PSP initiate | **FAIL** | `PaymentGatewayInterface::refund()` implémenté (log + `PaymentResult::captured` simulé) — **aucun appelant** dans `app/`. |

### 3.2 Partiel / complet

| Question | Verdict | Preuve |
|----------|---------|--------|
| Remboursement partiel | **FAIL** | `payments.status` prévoit `partially_refunded` (migration) ; **aucune logique** applicative. `Payment::refundableAmount()` existe mais inutilisé. |
| Remboursement complet | **FAIL** | Pas de workflow ; transition `REFUNDED` possible en code sans montant (`OrderService::transitionTo` ne touche pas `refunded_total`). |

### 3.3 Calcul et validation des montants

| Question | Verdict | Preuve |
|----------|---------|--------|
| `refunded_total` commande | **FAIL** | Champ fillable + API resource ; **aucune écriture** dans `backend/app` (grep : seulement resources/models). |
| `refunded_amount` paiement | **FAIL** | Idem. |
| Plafond ≤ payé | **FAIL** | Pas de service ; `refundableAmount()` non appelé. |
| Remboursement > montant payé | **FAIL** | Non testé, non empêché (pas d’API). |

### 3.4 Idempotence et doublons

| Question | Verdict | Preuve |
|----------|---------|--------|
| Double remboursement API | **PARTIAL** | Pas d’API → pas de risque exposé ; webhook refund **sans** idempotence dédiée ni ligne `refunds`. |
| Webhook capture | **PASS** | Idempotence `CAPTURED` déjà capturé (`PaymentService` l.141-143). |
| Webhook refund | **PARTIAL** | Événements mappés (`StripeGateway` l.95, `PayPalGateway` l.86) ; `handleWebhook` met à jour `payment.status` si traité, **sans** créer `Refund` ni aligner commande. |

### 3.5 Gateway errors / timeouts / retries

| Question | Verdict | Preuve |
|----------|---------|--------|
| Gestion erreurs refund | **FAIL** | Méthodes `refund()` retournent toujours succès simulé après log — pas d’HTTP réel documenté comme TODO (comme `process`). |
| Retry / jobs | **FAIL** | Aucun job, queue, ou statut `pending` refund exploité. |
| Transactions `payment_transactions` type `refund` | **FAIL** | `recordTransaction` appelé pour `authorize` / `webhook` seulement. |

### 3.6 Cohérence statuts commande / paiement / remboursement

| Scénario | Verdict | Comportement code |
|----------|---------|-------------------|
| Commande `REFUNDED` | **PARTIAL** | `PaymentStatus::fromOrderStatus` → `refunded` ; **`paid_total` inchangé** ; pas de sync `payments`. |
| Paiement webhook `refunded` | **PARTIAL** | `payment.status` → `refunded` possible (`forceFill` l.145-151) ; **commande reste** `PAID`/`PROCESSING`/etc. |
| Admin force `REFUNDED` | **PASS** (bloqué) | `BLOCKED_TARGETS` empêche PATCH status `REFUNDED`. |
| Code appelle `transitionTo(REFUNDED)` | **FAIL** (risque) | **Aucune** preuve de remboursement PSP ; **aucune** ligne `refunds` ; inventaire **non** modifié (sécurisé côté stock). |

### 3.7 `REFUNDED` sans remboursement confirmé ?

**Oui, techniquement possible** via `OrderService::transitionTo($order, OrderStatus::REFUNDED, ...)` si la transition est autorisée par le graphe (ex. depuis `PAID`).  
**Preuve :** `backend/tests/Feature/OrderInventoryTransitionTest.php` — `test_t5_paid_to_refunded_does_not_add_inventory_movements` appelle directement `OrderService`.  
**Pas exposé** au client ni à l’admin via API actuelle.

---

## 4. État réel des Returns

| Capacité | Verdict | Preuve |
|----------|---------|--------|
| Demande de retour client | **FAIL** | Aucune route, modèle, migration `return_requests` ou équivalent. |
| Admin accepte / refuse | **FAIL** | — |
| Lignes et quantités | **FAIL** | `order_items` figés à la commande ; pas de sous-entité retour. |
| Retour partiel | **FAIL** | — |
| État produit (endommagé, descellé, etc.) | **FAIL** | — |
| Remise en stock | **FAIL** | Pas de `restockForOrder` ; `TYPE_IN` non utilisé pour commandes. |
| Séparation retour / remboursement | **PASS** (par défaut) | Aucun lien code entre les deux. |
| Anti-doublon retour | **FAIL** | N/A — pas de fonctionnalité. |
| Colis `returned` | **PARTIAL** | `AdminOrderShippingService` peut poser `shipment.status = returned` — **cosmétique suivi colis**, pas retour entrepôt validé. |
| Page politique retours | **PARTIAL** | `frontend/src/pages/legal/ReturnPolicy.tsx` — process **manuel email**, hors application. |

---

## 5. Risques financiers et comptables

| ID | Sévérité | Risque | Détail |
|----|----------|--------|--------|
| F1 | **P0** | **Pas de remboursement traçable** | Table `refunds` vide en utilisation normale ; audit comptable / litige impossible côté app. |
| F2 | **P1** | **Désynchronisation PSP ↔ ledger** | Webhook peut passer `payments.status` à `refunded` sans `refunded_amount`, sans commande `REFUNDED`, sans `Refund`. |
| F3 | **P1** | **`REFUNDED` commande sans mouvement financier** | `transitionTo(REFUNDED)` sans garde — affichage « remboursée » potentiellement mensonger (outil interne / test / futur bug). |
| F4 | **P2** | **`paid_total` vs `refunded_total`** | Client voit `refunded_total` toujours 0 en prod ; CA dashboard exclut `REFUNDED` des ventes (`AdminDashboardService::REVENUE_STATUSES`) mais **ne soustrait pas** les remboursements partiels. |
| F5 | **P2** | **Gateways refund stub** | Succès simulé pourrait masquer l’absence d’intégration jusqu’en prod. |
| F6 | **P3** | **Permission `orders.refund` orpheline** | Fausse impression de contrôle d’accès. |

---

## 6. Risques d’inventaire

| ID | Sévérité | Verdict | Détail |
|----|----------|---------|--------|
| I1 | — | **PASS** | Remboursement / `REFUNDED` **n’augmente pas** le stock (`OrderService` : pas de branche inventaire pour `REFUNDED`). Test T5 le verrouille. |
| I2 | — | **PASS** | Retour colis `returned` **ne** appelle pas `InventoryService`. |
| I3 | **P2** | **PARTIAL** | Ops pourrait **manuellement** `adjust()` après retour physique — **sans** lien commande / traçabilité `stock_movements.reference`. |
| I4 | **P3** | **PARTIAL** | Annulation post-paiement (hors refund) : stock déjà sorti via `commit` — politique inventaire validée ailleurs ; **remboursement ne corrige pas** le stock (correct métier). |

*Le correctif Inventory Post-Payment n’a pas été altéré ; les règles impératives de l’audit sont respectées par le code actuel.*

---

## 7. Sécurité et permissions

| Point | Verdict | Preuve |
|-------|---------|--------|
| Endpoint refund public | **PASS** | N’existe pas. |
| Client initie remboursement | **PASS** | Routes client : pas de refund. |
| Client voit commande autrui | **PASS** | `OrderPolicy::view` + tests `OrderCustomerAuthorizationTest` (hors refund). |
| Admin rembourse sans permission dédiée | **N/A** | Pas d’action refund ; statut `REFUNDED` **interdit** via admin. |
| `orders.refund` | **FAIL** | Déclarée, **jamais** `middleware('permission:orders.refund')` ni `can('orders.refund')`. |
| Webhook refund | **PARTIAL** | Signature vérifiée (`verifyWebhook`) ; effet métier incomplet (voir F2). |
| Forge `paid_total` sur PATCH status | **PASS** | `AdminUpdateOrderStatusRequest` — `paid_total` prohibited (test admin). |

---

## 8. Tests existants et manquants

### 8.1 Tests existants (liés indirectement)

| Fichier | Couverture réelle |
|---------|-------------------|
| `OrderInventoryTransitionTest::test_t5_paid_to_refunded_...` | Inventaire inchangé sur `transitionTo(REFUNDED)` — **pas** un test refund financier. |
| `AdminDashboardApiTest::test_sales_exclude_...` | Commande fixture `REFUNDED` exclue du CA — **pas** de flux refund. |
| `AdminOrderManagementTest` | Transitions admin ; **pas** `REFUNDED` ; champs `refunded_total` à 0 en factory. |
| `OrderApiTest` / `OrderCustomerAuthorizationTest` | Commandes / cancel — **pas** refund. |

**Aucun** test : `Refund` model, gateway refund, webhook refund, montant partiel, idempotence remboursement, permission `orders.refund`.

### 8.2 Scénarios manquants (checklist audit)

| Scénario | Présent ? |
|----------|-----------|
| Remboursement complet | **Non** |
| Remboursement partiel | **Non** |
| Montant > payé | **Non** |
| Double requête remboursement | **Non** |
| Gateway failure / timeout / retry | **Non** |
| Commande déjà partiellement remboursée | **Non** |
| Accès client commande autre client (refund) | **N/A** (pas d’API) |
| Retour partiel / complet | **Non** |
| Retour accepté / refusé | **Non** |
| Restock répété | **Non** |
| Remboursement sans retour physique | **Non** (comportement stock OK si transition seule) |
| Retour physique sans remboursement | **Non** |

---

## 9. Problèmes classés P0 → P3

| ID | Priorité | Problème |
|----|----------|----------|
| P0-1 | **P0** | Aucun flux de remboursement bout-en-bout (API + service + persistance `refunds`). |
| P0-2 | **P0** | Aucun workflow retour marchandise (demande, validation, lignes, restock contrôlé). |
| P1-1 | **P1** | Webhook « refunded » partiellement traité — risque d’incohérence `payments` vs commande vs ledger. |
| P1-2 | **P1** | `transitionTo(REFUNDED)` sans validation paiement / sans écriture `refunds` / sans MAJ montants. |
| P1-3 | **P1** | Permission `orders.refund` non utilisée — gouvernance fausse. |
| P2-1 | **P2** | Gateways `refund()` en stub (pas d’appel PSP réel). |
| P2-2 | **P2** | `partially_refunded` et remboursements multiples non gérés. |
| P2-3 | **P2** | Restock manuel `adjust` sans traçabilité retour commande. |
| P3-1 | **P3** | UI admin : filtre `refunded` sans moyen de produire cet état via l’app. |
| P3-2 | **P3** | Page légale promet processus email non intégré à l’ERP. |
| P3-3 | **P3** | `PaymentStatus::CANCELLED` → `UNPAID` avec `paid_total` possible (hors refund, confusion UX). |

---

## 10. Plan de correction recommandé (par phases)

### Phase 0 — Cadrage métier (prérequis)

- Définir : remboursement **avant** / **après** expédition, partiel par ligne, frais de port, gestes commerciaux sans retour.
- Séparer explicitement **Refund** (financier) et **Return** (logistique + restock optionnel).

### Phase 1 — Refund financier minimal (P0 / P1)

**Objectif :** un remboursement admin ou PSP = ligne `refunds` + MAJ `payments.refunded_amount` + `orders.refunded_total` + transition `REFUNDED` (ou `partially_refunded` payment) **uniquement après** succès gateway ou enregistrement manuel attesté.

**Fichiers concernés (à créer / modifier) :**

- **Créer** `backend/app/Domains/Payments/Services/RefundService.php`
- **Créer** `backend/app/Domains/Payments/Http/Controllers/AdminRefundController.php` (ou action sur `AdminOrderController`)
- **Créer** requests / resources refund
- **Modifier** `backend/app/Domains/Payments/Services/PaymentService.php` — branche webhook refund, idempotence
- **Modifier** `backend/app/Domains/Admin/Routes/api.php` — route + `permission:orders.refund`
- **Modifier** `backend/app/Domains/Orders/Services/OrderService.php` — **interdire** `REFUNDED` direct sauf via `RefundService` (ou garde dans `transitionTo`)
- **Modifier** gateways — implémentation réelle ou échec explicite
- **Frontend** `adminOrdersApi.ts`, `AdminOrders.tsx` — UI remboursement
- **Tests** Feature refund complet, partiel, sur-montant, double submit, webhook idempotent

**Inventaire :** ne **pas** lier refund à `release` / `TYPE_IN` (règles audit).

### Phase 2 — Webhooks & réconciliation PSP (P1)

- Traiter `charge.refunded` / `PAYMENT.CAPTURE.REFUNDED` : corrélation montant, mise à jour agrégats, statut payment `partially_refunded` vs `refunded`.
- Journal `payment_transactions` type `refund`.
- Retry / statut `refunds.status = pending|failed`.

**Fichiers :** `PaymentService`, gateways, `Refund`, éventuellement commande Artisan réconciliation (lecture seule en prod).

### Phase 3 — Returns logistiques (P0 retour)

**Objectif :** entité `return_requests` + lignes (`order_item_id`, `qty`, `reason`, `condition`) ; workflow admin approve/reject ; **pas** de remboursement auto.

**Fichiers (nouveaux) :**

- Migrations `return_requests`, `return_items`
- Models, services, policies client/admin
- Routes `orders/{uuid}/returns`, `admin/returns`
- Frontend compte + admin

### Phase 4 — Restock explicite (P2 inventaire)

**Objectif :** après `return` approuvé + contrôle qualité → `InventoryService` entrée `TYPE_IN` (ou méthode dédiée) avec `reference_type` = return/order, idempotence par return line.

**Fichiers :** `InventoryService`, service returns, tests restock répété bloqué.

### Phase 5 — Durcissement (P2 / P3)

- Tests concurrence remboursement, permissions manager vs admin.
- Notifications email (si `notifications` table utilisée).
- Alignement dashboard : ventes nettes = encaissements − remboursements.

---

## 11. Synthèse par critère d’audit (rapport FIX)

| Critère | Verdict |
|---------|---------|
| Cartographie complète | **PASS** |
| Refunds opérationnels | **FAIL** |
| Returns opérationnels | **FAIL** |
| Règles inventaire respectées (état actuel) | **PASS** |
| Sécurité exposition refund | **PASS** (par absence) |
| Couverture tests refund/return | **FAIL** |
| Alignement avec `INVENTORY_POST_PAYMENT_FIX_REPORT` | **PASS** (pas de régression inventaire sur `REFUNDED`) |

---

## 12. Conclusion

Le projet dispose d’**échafaudage** (migrations, modèles, enums, stubs gateway, permission seed, copy UX) mais **pas d’un système Refunds & Returns exécutable**. Tant que la Phase 1 n’est pas livrée, **aucun remboursement ne doit être considéré comme géré par l’application** — seulement manuellement hors bande (PSP, virement) avec risque de décalage avec `orders.status` et les agrégats.

**Recommandation :** traiter **P0-1** et **P1-2** avant toute mise en production où des remboursements sont attendus ; traiter **P0-2** / Phase 3 avant toute promesse client de « retour en ligne » au-delà de la page légale.

**Corrections supplémentaires nécessaires ?** **Oui** — implémentation complète des phases 1 à 4 selon priorités métier ; l’état actuel ne peut pas être validé comme **PASS** pour Refunds & Returns.

---

*Audit READ-ONLY — aucun fichier applicatif modifié, aucune donnée MySQL modifiée, aucune migration/seeder/test/commande destructive exécutée. Seul ce document a été créé.*