# Phase 3.1 — Backend Order Foundation

## 1. Architecture initiale (inspection)

Le domaine **Orders** existait déjà (modèles, migrations, `OrderService`, contrôleur, ressources, politique, historique de statuts). Points constatés avant renforcement :

| Composant | État initial |
|-----------|----------------|
| Tables `orders`, `order_items`, `order_addresses`, `order_status_histories` | En place |
| `OrderStatus` enum | Cycle complet (PENDING → … → DELIVERED / CANCELLED / REFUNDED) |
| `POST /api/v1/orders` | Création depuis panier, mais corps HTTP acceptait une adresse complète côté client |
| Paiement | Pas de colonne `payment_status` ; statuts paiement mélangés dans `OrderStatus` |
| Idempotence | Absente |
| Tests commandes | Seul `SecurityOrderCheckoutTest` (invité + champs carte) |

Livraison : `ShippingService` + seed `ShippingSeeder` (ex. `ma-standard`, `pickup-agadir`). Stock : réservation via `InventoryService::reserve()` à la création, `commit()` au paiement, `release()` à l’annulation.

## 2. Écarts comblés

- Contrat **sécurisé** : `shipping_address_uuid` (+ `billing_address_uuid` optionnel) résolu côté serveur via `OrderAddressResolver` (relation `$user->addresses()`).
- Champs interdits : totaux, statuts, adresses brutes, coordonnées bancaires (`prohibited`).
- **PaymentStatus** exposé dans l’API (dérivé de `OrderStatus`, sans passerelle).
- Transaction unique avec verrou panier (`lockForUpdate`), revalidation stock/produits dans la transaction, recalcul des lignes panier.
- **Idempotence** : en-tête `Idempotency-Key` + table `order_idempotencies`.
- Liste / détail : filtre `forUser` (404 IDOR-safe).
- Suite **OrderApiTest** (18 scénarios).

## 3. Migrations

| Migration | Description |
|-----------|-------------|
| `2026_09_15_000164_create_order_idempotencies_table.php` | **Nouvelle** — clé `(user_id, idempotency_key)` → `order_id` |

Migrations commandes existantes (160–163) inchangées.

## 4. Fichiers modifiés / ajoutés

**Ajoutés**

- `backend/app/Domains/Orders/Enums/PaymentStatus.php`
- `backend/app/Domains/Orders/Models/OrderIdempotency.php`
- `backend/app/Domains/Orders/Services/OrderAddressResolver.php`
- `backend/database/migrations/2026_09_15_000164_create_order_idempotencies_table.php`
- `backend/tests/Feature/OrderApiTest.php`

**Modifiés**

- `OrderController.php` — adresses UUID, idempotence, livraison par défaut, panier `create: true`
- `StoreOrderRequest.php` — contrat minimal + champs interdits
- `OrderService.php` — transaction verrouillée, achatabilité, recalcul lignes
- `Order.php` — `paymentStatus()`
- `OrderResource.php` — `payment_status` / labels
- `CouponService.php` — coupon introuvable en **422** (cohérent checkout)
- `SecurityOrderCheckoutTest.php` — nouveau corps requête

## 5. Contrats d’API

Toutes les réponses : `{ success, data, message }` (+ `meta` pour la pagination).

### `POST /api/v1/orders` (auth Sanctum, throttle `checkout`)

**Corps autorisé**

```json
{
  "shipping_address_uuid": "uuid-adresse-livraison",
  "billing_address_uuid": "uuid-optionnel",
  "shipping_method": "ma-standard",
  "customer_note": "Note optionnelle"
}
```

**En-tête optionnel :** `Idempotency-Key: <128 car. max>`

**Réponse 201 (extrait)**

```json
{
  "success": true,
  "message": "Commande créée. Vous pouvez procéder au paiement.",
  "data": {
    "id": "uuid-commande",
    "order_number": "AUR-20261127-XXXXXX",
    "status": "PENDING",
    "payment_status": "unpaid",
    "totals": {
      "subtotal": 567,
      "discount_total": 0,
      "shipping_total": 35,
      "grand_total": 602
    },
    "items": [ /* snapshots */ ],
    "addresses": { "shipping": { /* snapshot */ }, "billing": { /* … */ } }
  }
}
```

**Idempotence :** même clé + même utilisateur → **200** avec la commande existante (pas de doublon).

### `GET /api/v1/orders` (paginé, `per_page` 1–50)

`data` = tableau de commandes ; `meta.total`, `meta.current_page`, etc.

### `GET /api/v1/orders/{uuid}`

Commande + items + adresses + historique (relations chargées). Autre client → **404**.

### `POST /api/v1/orders/{uuid}/cancel` (existant)

Annulation si `is_cancellable` (transitions `OrderStatus`). Remboursement passerelle **hors scope**.

## 6. Cycle commande / paiement

**OrderStatus** (inchangé) : `PENDING`, `PAYMENT_PENDING`, `PAID`, `PROCESSING`, `SHIPPED`, `DELIVERED`, `CANCELLED`, `REFUNDED`, `PAYMENT_FAILED`.

**PaymentStatus** (API, dérivé) : `unpaid`, `pending`, `paid`, `failed`, `refunded` — mapping documenté dans `PaymentStatus::fromOrderStatus()`.

Pas de passerelle ni collecte de cartes en Phase 3.1.

## 7. Prix, stock, coupons, livraison

- Totaux recalculés depuis produits/variantes en base ; lignes panier recalculées dans la transaction.
- Coupons : `CouponService::validate` au checkout ; rejet 422 si invalide/expiré ; usage enregistré après succès.
- Livraison : `ShippingService::resolve` ; si `shipping_method` absent, première méthode active du pays.
- Stock : `assertCanFulfill` puis `reserve` par variante ; panier → `converted` uniquement après succès.
- Taxes : `tax_total` = 0 (pas de règle métier taxe).

## 8. Transactions & concurrence

- Une transaction englobe verrou panier, commande, items, adresses, réservations, usage coupon, conversion panier.
- `lockForUpdate` sur le panier ; inventaire utilise déjà `lockForUpdate` (no-op effectif sous SQLite, effectif sous MySQL).
- Idempotence applicative (pas de doublon sur double clic / retry).
- **Limitation SQLite (tests)** : pas de verrouillage réel entre connexions ; les garanties anti-survente complètes supposent MySQL en production.

## 9. Sécurité

- Auth Sanctum obligatoire sur les routes client commandes.
- Adresses strictement rattachées au compte authentifié.
- Politique `OrderPolicy` pour la vue ; cancel avec `can('cancel')`.
- Mass-assignment limité aux champs serveur sur `Order` / `OrderItem`.
- Phase 1 préservée : champs carte `prohibited`, invité → 401.

## 10. Tests & résultats

```text
php artisan test
Tests:    56 passed (248 assertions)
Duration: ~4.3s
```

`OrderApiTest` couvre : création, panier vide, tarifs DB, champs interdits, produit inactif, stock, adresse, IDOR adresse/commande, coupons, liste/détail, échec sans effet de bord, stock réservé, idempotence, snapshots.

## 11. Commandes exécutées

```bash
php artisan test                    # 56 passed
php artisan route:list --path=api/v1/orders
php artisan migrate --force         # 000164 appliquée en local si en attente
php artisan migrate:status          # 160–164
```

## 12. Limites & décisions ouvertes

- **Paiement** : `POST /orders/{uuid}/pay` existe mais init passerelle **non couverte** en 3.1.
- **TVA / taxes** : non implémentées.
- **Annulation client** : règles via `OrderStatus::allowedTransitions()` ; pas de remboursement automatique.
- **Frontend checkout React** : inchangé (mocks possibles via `VITE_USE_MOCKS`).
- **Admin orders** : hors scope.

## 13. Vérification manuelle (exemple)

```bash
# 1. Register + token
# 2. POST /api/v1/cart/items { "product": "huile-argan-bio-pure", "quantity": 1 }
# 3. POST /api/v1/account/addresses { ... type: shipping, country_code: MA }
# 4. POST /api/v1/orders
#    Authorization: Bearer <token>
#    Idempotency-Key: demo-key-001
#    { "shipping_address_uuid": "<uuid-adresse>", "shipping_method": "ma-standard" }
# 5. GET /api/v1/orders / GET /api/v1/orders/<uuid>
```

## 14. Confirmation de scope

- Passerelle de paiement et UI Checkout React : **hors scope Phase 3.1**.
- Fondation backend commandes client : **implémentée et testée** sur l’architecture existante (sans duplication du panier/coupon/inventaire).