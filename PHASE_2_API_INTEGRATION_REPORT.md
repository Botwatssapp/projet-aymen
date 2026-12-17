# AUROUS — Rapport Phase 2 : Intégration API Storefront

**Date :** 27 novembre 2025  
**Périmètre :** Auth, catalogue, panier (invité + client), wishlist, adresses — sans admin CRUD, paiements, ni Phase 3.

---

## 1. Intégrations réalisées

| Domaine | Statut | Source de vérité |
|--------|--------|-------------------|
| Client HTTP (enveloppe, erreurs, jetons) | ✅ | Laravel `{ success, data, message }` |
| Auth (login, register, logout, `/auth/me`, restauration session) | ✅ | API Sanctum |
| Catalogue (liste, détail, featured, related, avis par slug) | ✅ | API Catalogue |
| Panier (CRUD lignes, totaux, coupon, `X-Cart-Token`) | ✅ | API Cart |
| Wishlist (liste, add, remove — auth requis) | ✅ | API Wishlist |
| Adresses compte (list, create, delete) | ⚠️ partiel | API `/account/addresses` (formulaire UI encore minimal) |

**Mode mocks :** conservé via `VITE_USE_MOCKS=true` (défaut). Aucun repli automatique vers les mocks en cas d’échec API.

---

## 2. Endpoints API consommés

### Auth
- `POST /auth/register`, `POST /auth/login`, `POST /auth/logout`
- `GET /auth/me`

### Catalogue
- `GET /products` (pagination + `meta`)
- `GET /products/featured`
- `GET /products/{slug}`
- `GET /products/{slug}/related`
- `GET /products/{slug}/reviews`

### Panier
- `GET /cart`, `POST /cart/items`, `PATCH /cart/items/{id}`, `DELETE /cart/items/{id}`
- `DELETE /cart`, `POST /cart/coupon`, `DELETE /cart/coupon`  
- Header invité : **`X-Cart-Token`**

### Wishlist (Sanctum)
- `GET /wishlist`, `POST /wishlist/items`, `DELETE /wishlist/items/{product}`

### Compte
- `GET /account/addresses`, `POST /account/addresses`, `DELETE /account/addresses/{uuid}`

---

## 3. Modifications backend

- **`ProductQueryService`** : méthodes `featured()` et `related()`.
- **`ProductController`** : actions `featured`, `related`.
- **`Domains/Catalog/Routes/api.php`** : routes `products/featured`, `products/{slug}/related` (avant `products/{slug}`).
- **Tests** : `CatalogApiTest` — 2 scénarios featured/related ajoutés.

---

## 4. Modifications frontend (principales)

- **Couche API** : `errors.ts`, `http.ts`, `envelope.ts` (assert/unwrap), `productMapper.ts`, `cart.ts`, `cartMapper.ts`, `wishlist.ts`, `addresses.ts`.
- **`client.ts`** : `X-Cart-Token`, gestion 401 auth, `ApiClientError`.
- **`products.ts`** : mapping query boutique → paramètres Laravel (`q`, `category`, `sort`, `per_page`, …).
- **Stores** : `cart.ts` (sync serveur), `wishlist.ts` (API si connecté), `auth.ts` (logout API + reset wishlist).
- **`SessionBootstrap.tsx`** : restauration utilisateur, hydration panier/wishlist.
- **UI** : appels panier/wishlist async ; bouton favoris redirige visiteur non connecté (toast).

---

## 5. Fichiers modifiés (liste non exhaustive)

**Backend**
- `app/Domains/Catalog/Services/ProductQueryService.php`
- `app/Domains/Catalog/Http/Controllers/ProductController.php`
- `app/Domains/Catalog/Routes/api.php`
- `tests/Feature/CatalogApiTest.php`

**Frontend**
- `src/api/*` (client, envelope, http, errors, products, auth, orders, cart, cartMapper, wishlist, addresses, productMapper)
- `src/store/{cart,auth,wishlist}.ts`
- `src/components/bootstrap/SessionBootstrap.tsx`, `App.tsx`
- `src/components/features/{ProductCard,WishlistButton}.tsx`
- `src/pages/{ProductDetail,Cart,Checkout,account/Wishlist,account/Addresses}.tsx`
- `src/hooks/{useProducts,useAddresses}.ts`
- `frontend/.env.example`

---

## 6. Mocks — conservés ou retirés

| Élément | Comportement |
|---------|----------------|
| `VITE_USE_MOCKS=true` (défaut) | Données locales (produits, auth démo, panier local, wishlist locale) |
| `VITE_USE_MOCKS=false` | 100 % API ; **pas de fallback** sur erreur réseau/API |
| Admin UI / commandes checkout | Toujours mock ou partiellement mock (hors scope Phase 2) |
| CMS, contact, newsletter | Inchangé (mocks) |

---

## 7. Tests exécutés (résultats réels)

| Suite | Commande | Résultat |
|-------|----------|----------|
| Backend | `php artisan test` | **23 passed** (78 assertions) |
| Frontend build | `npm run build` | **Succès** |
| Frontend lint | `npm run lint` | **Succès** (avertissements oxlint existants, non bloquants) |
| Tests unitaires frontend | — | **Non configurés** (Vitest non ajouté ; validation via build + tests API Laravel) |

**Vérification runtime E2E** contre Laravel local : non exécutée dans cet environnement (backend disponible pour tests PHPUnit avec base seedée).

---

## 8. Limitations connues

1. **Filtre « type de peau »** : non supporté par l’API ; filtrage résiduel côté client sur la page courante uniquement en mode API.
2. **Images catalogue** : le front utilise toujours les illustrations `ProductImage` (vessel/hue dérivés du slug), pas les URLs `image` API.
3. **Fusion panier invité → utilisateur** après login : non implémentée.
4. **Formulaire adresses** : création branchée sur l’API mais champs du modal non liés (saisie UI à compléter) ; pas d’édition PATCH depuis l’UI.
5. **Commandes / checkout** : `POST /orders` toujours mock côté front (hors scope).
6. **Wishlist visiteur** : pas de liste locale synchronisée ; message invitant à se connecter.

---

## 9. Travaux d’intégration restants (Phase 3+)

- Checkout commande réel + adresses de livraison depuis le compte.
- Fusion paniers invité / authentifié.
- Formulaire adresses complet (create/update, pays `MA`/`FR`, défaut).
- Tests frontend (Vitest) pour `envelope` / `productMapper` / `cartMapper`.
- CMS, contact, newsletter, admin CRUD.

---

## 10. Configuration manuelle

### Backend (exemple)

```bash
cd backend
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
# Admin : AUROUS_ADMIN_* ou php artisan aurous:provision-admin
```

### Frontend contre l’API réelle

```bash
cd frontend
cp .env.example .env
# Dans .env :
#   VITE_USE_MOCKS=false
#   VITE_API_URL=http://localhost:8000/api/v1
npm install
npm run dev
```

### CORS / Sanctum

S’assurer que `SANCTUM_STATEFUL_DOMAINS` et `FRONTEND_URL` (ou équivalent) autorisent l’origine Vite (`http://localhost:5173`).

### Panier invité

Le jeton renvoyé dans `data.token` est stocké sous `aurous-cart-token` et renvoyé via **`X-Cart-Token`** sur chaque requête panier.

---

## Definition of Done (Phase 2)

- ✅ Auth, catalogue, panier, wishlist et lecture/création/suppression d’adresses utilisent l’API Laravel lorsque `VITE_USE_MOCKS=false`.
- ✅ Protections Phase 1 (admin, register, checkout carte) préservées.
- ✅ Rapport, `.env.example`, tests backend étendus, build/lint frontend verts.