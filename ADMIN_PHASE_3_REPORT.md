# AUROUS — Phase 3 : Gestion admin des commandes (API réelle)

**Projet :** `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Date :** 2026-11-27

---

## Résumé

La page `/admin/commandes` consomme l’API ` /api/v1/admin/orders` avec liste paginée, filtres, tiroir de détail, changement de statut (cycle métier) et mise à jour expédition/suivi. Autorisation par permissions explicites ; aucun mock sur cette page en mode API.

---

## Endpoints

Base : `auth:sanctum` + `admin.panel` sur le groupe admin.

| Méthode | Route | Permission | Description |
|---------|-------|------------|-------------|
| GET | `/api/v1/admin/orders` | `orders.view` | Liste paginée + filtres |
| GET | `/api/v1/admin/orders/{uuid}` | `orders.view` | Détail + `allowed_admin_transitions` |
| PATCH | `/api/v1/admin/orders/{uuid}/status` | `orders.manage` | Transition de statut |
| PATCH | `/api/v1/admin/orders/{uuid}/shipping` | `orders.manage_shipping` | Transporteur / suivi |

### Liste — query

| Paramètre | Description |
|-----------|-------------|
| `q` | Recherche `order_number` (LIKE) |
| `status` | Statut commande (`PENDING`, `PROCESSING`, …) |
| `payment_status` | `unpaid`, `pending`, `paid`, `failed`, `refunded` (dérivé du statut) |
| `placed_from` / `placed_to` | Plage de dates (`placed_at`) |
| `sort` | `placed_at`, `grand_total`, `order_number`, `status`, `created_at` |
| `direction` | `asc` / `desc` |
| `page`, `per_page` (1–50) | Pagination |

**Réponse liste :** enveloppe paginée d’`AdminOrderSummaryResource` (référence, statuts, client fulfillment, aperçu ligne, totaux).

### Détail

`AdminOrderResource` (hérite de `OrderResource`, **sans** `card_brand` / `card_last4` dans `payments`) + champ :

```json
"allowed_admin_transitions": ["PROCESSING", "CANCELLED"]
```

### PATCH statut

Body : `{ "status": "PROCESSING", "comment": "…" }`  
Champs interdits : `payment_status`, `paid_total`, `grand_total`.

### PATCH shipping

Body : `{ "carrier", "tracking_number", "tracking_url", "shipment_status" }`  
Crée ou met à jour un `Shipment` + entrée `ShipmentTracking` (audit expédition).

---

## Matrice des permissions

| Action | Admin | Gestionnaire (explicite) | Client |
|--------|-------|---------------------------|--------|
| Liste / détail | ✅ | `orders.view` | ❌ |
| Statut | ✅ | `orders.manage` | ❌ |
| Expédition | ✅ | `orders.manage_shipping` | ❌ |

**Nouvelle permission :** `orders.manage_shipping` (ajoutée au seeder, incluse dans `MANAGER_PERMISSIONS` opérationnel existant — pas d’élargissement automatique hors rôle manager seedé).

API client `/api/v1/orders` : **inchangée** (toujours filtrée par `user_id`).

---

## Règles de transition (back-office)

S’appuie sur `OrderStatus::allowedTransitions()` + `OrderService::transitionTo()` (stock, historique `order_status_histories`).

**Interdit au back-office :**
- Passer à `PAID` ou `REFUNDED` (paiement / remboursement = flux dédiés, pas de marquage manuel « payé »).
- Réactiver une commande `CANCELLED` / `REFUNDED` (transitions vides).

**Autorisé :** sous-ensemble des transitions légales (ex. `PAID` → `PROCESSING`, `PROCESSING` → `SHIPPED`, annulations selon cycle, etc.).

Chaque transition enregistre l’historique avec l’`user_id` staff acteur.

---

## Fichiers principaux

### Backend

- `Orders/Services/AdminOrderQueryService.php`
- `Orders/Services/AdminOrderTransitionService.php`
- `Orders/Services/AdminOrderShippingService.php`
- `Orders/Http/Controllers/AdminOrderController.php`
- Resources / Requests admin commandes
- `Admin/Routes/api.php` (routes `orders`)
- `database/seeders/PermissionsSeeder.php` (`orders.manage_shipping`)
- `tests/Feature/AdminOrderManagementTest.php`

### Frontend

- `api/adminOrdersApi.ts`, `adminOrderTypes.ts`, `adminOrderMapper.ts`
- `hooks/useAdminOrders.ts`
- `pages/admin/AdminOrders.tsx` (drawer détail)
- Tests : `adminOrderMapper.test.ts`, `AdminOrders.integration.test.ts`
- i18n fr / en / ar (clés commandes admin)

**Mocks retirés :** `@/data/admin` sur `AdminOrders.tsx` uniquement (`data/admin.ts` reste pour autres pages).

---

## Intégration UI

- Recherche, filtres statut + paiement, pagination.
- Clic ligne → tiroir : articles, totaux, adresses (via détail API), historique.
- Contrôles statut visibles si `orders.manage` (options = `allowed_admin_transitions`).
- Formulaire suivi si `orders.manage_shipping`.
- États chargement / erreur / vide / messages succès-échec.
- Mode mocks : message API requise (pas de données fictives).

---

## Tests

| Suite | Résultat |
|-------|----------|
| PHP `php artisan test` | **100 passed** |
| `AdminOrderManagementTest` | 13 scénarios |
| Frontend `npm test` | **24 passed** |
| Build + lint | OK |

---

## Migration / configuration

- **Pas de migration SQL** : schéma commandes / expéditions existant.
- Après déploiement, exécuter `PermissionsSeeder` (ou sync ciblé) pour créer `orders.manage_shipping` en base **sans** réécriture de données commandes.
- Gestionnaires : attribuer explicitement les permissions nécessaires sur le rôle ou via provisioning futur.

---

## Limitations

1. Pas d’export CSV, pas de plage de dates dans l’UI (API prête).
2. Pas de remboursement admin (`orders.refund` non branché).
3. Passage à `SHIPPED` commande non automatique à la saisie du suivi (maj shipment seule ; statut via `orders.manage`).
4. Détail : adresse affichée dans le payload API ; UI montre surtout email + lignes (adresse complète consultable via extension UI).
5. `AdminOrders` / `AdminCustomers` / autres pages encore mock hors commandes.