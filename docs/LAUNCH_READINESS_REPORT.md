# AUROUS — Rapport final launch readiness

**Date :** 2026-12-10  
**Décision :** **CONDITIONAL GO** (scénario A — vitrine + parcours commande sans PSP production)  
**Base MySQL projet :** aucune migration exécutée (conforme politique launch).

---

## A. Résumé exécutif

### Corrigé / renforcé

- **H6** : webhooks PSP « refund » n’actualisent plus `payments.status` sans passer par le ledger `refunds`.
- **H5 (partiel)** : `partially_refunded` bloque la réconciliation financière (`isReconciled` → false).
- **H1 (audit)** : retry d’un refund `failed` conserve `failure_code` / `failure_message` et journalise `refund.retry_from_failed`.
- **Fenêtre 7 jours** : service `ReturnDeliveryWindowEligibility` branché sur `FullOrderReturnEligibilityService` + tests.
- **Front production** : `.env.production` avec `VITE_USE_MOCKS=false`, garde `console.error` si mocks en prod, recherche globale sur API réelle, admin catalogue/clients sans données factices en mode API.
- **Runbook** migrations staging : `docs/STAGING_MIGRATION_RUNBOOK.md`.

### Fonctionnel aujourd’hui (preuves tests)

- Catalogue, panier, commandes client, auth, admin commandes/dashboard (API), remboursements Phase 1 (manuel), inventaire (règles S1), idempotence H1, preflight H2.

### Bloqué / incomplet

- **PSP** : pas de SDK Stripe/PayPal vérifié en sandbox ; remboursements PSP refusés (`PSP_REFUND_NOT_VERIFIED`) ; capture en ligne non validée pour lancement commercial complet.
- **MySQL H2** : contrainte unique non validée sur MySQL réel (1 test PHPUnit skipped).
- **Retours client** : pas d’API HTTP complète (workflow staff/client minimal absent côté routes publiques).
- **Admin produits/clients** : état « API non disponible » (pas de faux catalogue).
- **Pages légales 7j** : backend aligné ; publication juridique Maroc (L1) non documentée.

### Recommandation

- **Scénario A** : ouvrir boutique (navigation, catalogue API, compte, panier, checkout créant commande **non payée** en ligne tant que PSP non branché).
- **Scénario B** : **NO-GO** tant que PSP sandbox + migrations MySQL staging + notifications prod ne sont pas validés.

---

## B. Changements (fichiers)

| Fichier | But |
|---------|-----|
| `backend/app/Domains/Returns/Services/ReturnDeliveryWindowEligibility.php` | Calcul fenêtre 7j depuis `delivered_at`. |
| `backend/app/Domains/Returns/Services/FullOrderReturnEligibilityService.php` | Bloque `RETURN_WINDOW_EXPIRED`. |
| `backend/app/Domains/Payments/Services/PaymentService.php` | Ignore webhooks refund sans ledger (H6). |
| `backend/app/Domains/Payments/Services/OrderFinancialReconciliationService.php` | Refuse réconciliation si `partially_refunded` (H5). |
| `backend/app/Domains/Payments/Services/RefundService.php` | Audit + conservation échec au retry H1. |
| `backend/tests/Feature/ReturnDeliveryWindowEligibilityTest.php` | Tests fenêtre 7j. |
| `backend/tests/Feature/PaymentWebhookRefundSafetyTest.php` | Test H6 webhook. |
| `backend/tests/Feature/RefundsReturnsPhase1Test.php` | Assertion audit retry. |
| `frontend/.env.production` | Mocks désactivés en build prod. |
| `frontend/src/api/client.ts` | Alerte prod si mocks actifs. |
| `frontend/src/components/features/SearchBar.tsx` | Recherche overlay via API. |
| `frontend/src/pages/admin/AdminProducts.tsx` / `AdminCustomers.tsx` | Plus de données demo en mode API. |
| `frontend/src/i18n/locales/*.json` | Clés indisponibilité admin. |
| `docs/STAGING_MIGRATION_RUNBOOK.md` | Procédure staging. |

---

## C. Résultats tests

| Commande | Environnement | Résultat |
|----------|---------------|----------|
| `php artisan test` | SQLite `:memory:` | **165 passed**, **1 skipped** (H2 MySQL) |
| `npm test -- --run` | Vitest local | **67 passed** |
| `npm run build` | Vite prod + `.env.production` | **PASS** |
| `npm run lint` | oxlint | voir exécution CI locale |

**Non exécuté / non vérifié :** migrations sur MySQL projet ; PSP sandbox ; pentest.

---

## D. Conformité règles métier

| Domaine | Statut |
|---------|--------|
| Inventaire S1 | **PASS** (tests OrderInventoryTransition inchangés) |
| C1 pré-expédition | **PASS** (tests Phase 1) |
| H1 idempotence | **PASS** + audit retry |
| H2 contrainte DB | **PARTIEL** (fichier + preflight ; MySQL **NOT VERIFIED**) |
| H5 états financiers | **PARTIEL** (`partially_refunded` bloque ; pas de flux partiel supporté) |
| H6 webhook refund | **PASS** (test dédié) |
| D34 couverture retour | **PASS** (tests existants) |
| ODR-2 / ODR-3 | **PASS** (tests réconciliation) |
| Fenêtre 7j | **PASS** (backend ; API client retour **absente**) |

---

## E. Sécurité financière

- Aucun succès PSP simulé enregistré comme réel (`PspRefundExecutor` / tests PSP rejet).
- Webhook refund ne désynchronise plus ledger / payment.
- `paid_total` non modifié silencieusement (inchangé).

---

## F. Production readiness

- Front : build prod sans mocks par défaut (`VITE_USE_MOCKS=false`).
- Déployer avec `VITE_API_URL` pointant vers l’API publique.
- Migrations : suivre `docs/STAGING_MIGRATION_RUNBOOK.md` sur **staging** uniquement.
- SMTP, monitoring, sauvegardes : **à configurer** (non vérifié).

---

## G. Bloqueurs restants (priorité)

| P0 | PSP capture/refund vérifiés + secrets prod |
| P0 | Validation migration H2 sur MySQL 8 staging |
| P1 | API retours client + staff (inspection, restock explicite) |
| P1 | Paiement checkout UI relié à initiation PSP ou message blocage explicite |
| P2 | Admin CRUD produits/clients via API |
| P3 | CI : job build avec `VITE_USE_MOCKS=false` |
| P3 | Alignement texte légal 7j (L1 juridique) |

---

## H. Décision launch

**CONDITIONAL GO** — lancement **vitrine + commande hors paiement en ligne vérifié**.

**Pas GO commercial complet** : preuves PSP et MySQL H2 manquantes.

---

## I. Prochaines actions (ordre)

1. Environnement staging MySQL 8.4 + sauvegarde + preflight H2 + `migrate`.
2. Brancher Stripe/PayPal sandbox (capture + webhook + refund via `RefundService`).
3. Configurer `VITE_API_URL` et secrets serveur ; désactiver méthodes paiement non configurées.
4. Implémenter routes retours client (7j) + admin returns sans restock auto.
5. Revue juridique texte `ReturnPolicy` (7j).
6. Rejouer suite PHPUnit + E2E manuel checkout → commande impayée → admin remboursement manuel pré-expédition.