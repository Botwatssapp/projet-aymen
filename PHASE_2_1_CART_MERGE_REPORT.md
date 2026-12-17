# AUROUS — Rapport Phase 2.1 : Fusion panier invité → compte client

**Date :** 27 novembre 2025  
**Prérequis :** Phase 2 (intégration API storefront)

---

## 1. Architecture de la fusion

### Flux serveur

1. Le panier invité est identifié uniquement par **`session_token`** (`X-Cart-Token`), jamais par un `user_id` fourni par le client.
2. **`CartService::mergeGuestCartForUser(User $user, ?string $guestToken)`** — point d’entrée **idempotent** :
   - Jeton vide → panier compte courant (`resolve($user, null)`).
   - Jeton valide + panier invité actif (`user_id` null) → **`attachGuestCartToUser`** (transaction).
   - Jeton invalide / déjà fusionné (`status = converted`) → panier compte sans erreur.
3. **`attachGuestCartToUser`** (transactionnel, `lockForUpdate` sur le panier compte) :
   - **Pas de panier compte** : rattache le panier invité (`user_id`, `session_token = null`), `pruneAndRefreshCartLines`, `recalculate`.
   - **Panier compte existant** : fusion ligne à ligne (clé `product_id` + `product_variant_id`), coupon invité repris si compte sans coupon, panier invité → `converted` + lignes supprimées.
4. Chaque ligne fusionnée :
   - Produit **publié** requis ; variante supprimée → ligne ignorée.
   - **Prix** repris du catalogue (`variant->price` ou `product->price`).
   - **Stock** : quantité plafonnée au stock disponible (pas de perte silencieuse de produits valides ; lignes à 0 supprimées).
5. **`recalculate`** : totaux + **revalidation coupon** côté serveur.

### Déclencheurs

| Moment | Mécanisme |
|--------|-----------|
| `POST /auth/register` | Header `X-Cart-Token` → `AuthService` → `mergeGuestCartForUser` |
| `POST /auth/login` | Idem |
| `POST /api/v1/cart/merge` | Sanctum + `X-Cart-Token` (retry / restauration session) |

### Flux frontend

1. **`X-Cart-Token`** et Bearer coexistants pendant la fusion ; jeton invité **conservé** tant que la fusion n’a pas réussi.
2. Après **login / register** : `useCartStore.mergeGuestIntoAccount()` → `POST /cart/merge` puis `applyServerCart` ; **`setStoredCartToken(null)`** seulement en cas de succès.
3. Échec de fusion : jeton invité conservé, `lastError` renseigné, `hydrate()` en secours après auth.
4. **`SessionBootstrap`** : si session restaurée + jeton invité persistant → fusion unique (verrou `sessionStorage` `aurous-cart-merge-lock` après succès pour limiter les doublons au refresh).
5. **Logout** : `resetForGuestSession()` — nouveau cycle invité propre.

---

## 2. Modifications backend

- **`CartService`** : `mergeGuestCartForUser`, refonte `attachGuestCartToUser`, `mergeGuestLineIntoUserCart`, `pruneAndRefreshCartLines`.
- **`AuthService`** : register/login appellent `mergeGuestCartForUser`.
- **`CartController::merge`** + route `POST cart/merge` (`auth:sanctum`).
- **`tests/Feature/CartMergeTest.php`** (6 scénarios).

---

## 3. Modifications frontend

- **`api/cart.ts`** : `mergeGuestCart()`.
- **`api/client.ts`** : `CART_MERGE_LOCK_KEY`.
- **`store/cart.ts`** : `mergeGuestIntoAccount`, `resetForGuestSession`, `merging`, effacement jeton invité si panier authentifié sans `token`.
- **`store/auth.ts`** : fusion après login/register ; reset panier au logout.
- **`SessionBootstrap.tsx`** : fusion à la restauration session si jeton invité présent ; hydration invité uniquement sans bearer.

---

## 4. Fichiers modifiés

**Backend**

- `app/Domains/Cart/Services/CartService.php`
- `app/Domains/Auth/Services/AuthService.php`
- `app/Domains/Cart/Http/Controllers/CartController.php`
- `app/Domains/Cart/Routes/api.php`
- `tests/Feature/CartMergeTest.php`

**Frontend**

- `src/api/cart.ts`, `src/api/client.ts`
- `src/store/cart.ts`, `src/store/auth.ts`
- `src/components/bootstrap/SessionBootstrap.tsx`

---

## 5. Cas limites couverts (tests automatisés)

| Scénario | Test |
|----------|------|
| Panier invité → inscription (sans panier compte) | ✅ `guest_cart_assigns_to_user_on_register_without_existing_cart` |
| Doublon produit invité + compte au login | ✅ `login_merges_duplicate_product_lines` |
| Fusion répétée (idempotence) | ✅ `cart_merge_endpoint_is_idempotent` |
| Merge sans auth | ✅ `cart_merge_requires_authentication` |
| Jeton invalide | ✅ `invalid_guest_token_does_not_fail_merge` |
| Jeton déjà fusionné chez un autre compte | ✅ `converted_guest_token_cannot_be_merged_by_another_user` |

**Non couverts en PHPUnit (manuel / Phase ultérieure)** : produit dépublié, stock insuffisant partiel, variante absente, token expiré (`expires_at`), coupon invité invalide après fusion.

---

## 6. Résultats des tests (exécutés)

| Commande | Résultat |
|----------|----------|
| `php artisan test` | **29 passed** |
| `npm run build` | **Succès** |
| `npm run lint` | **Succès** (avertissements oxlint inchangés) |

Pas de framework de tests unitaires frontend ; logique de fusion validée côté API + build TS.

---

## 7. Limitations connues

- Pas de notification UI dédiée en cas d’échec de fusion (hors toast générique / `lastError` store).
- Stock insuffisant : **réduction** de quantité, pas de message par ligne.
- Fusion au **refresh** si login a fusionné côté auth mais le front n’a pas effacé le jeton : appel merge idempotent supplémentaire.
- Pas de fusion automatique côté `GET /cart` lorsqu’un compte possède déjà un panier et qu’un jeton invité orphelin traîne (fusion explicite login/register/merge uniquement).

---

## 8. Vérification manuelle

1. `VITE_USE_MOCKS=false`, backend seedé, `php artisan serve`.
2. Navigation privée : ajouter un produit au panier (noter le jeton dans DevTools → `localStorage['aurous-cart-token']`).
3. Se connecter ou s’inscrire : le panier doit afficher les lignes fusionnées ; `aurous-cart-token` supprimé après succès.
4. Déconnexion : nouveau panier invité possible via `GET /cart`.
5. Retry : avec session connectée, `POST /api/v1/cart/merge` + header `X-Cart-Token` (avant effacement) → réponse identique, pas de doublons.

---

## Définition de done (Phase 2.1)

- ✅ Fusion sécurisée, transactionnelle et idempotente côté Laravel.
- ✅ Intégration login, register, restauration session et endpoint dédié côté React.
- ✅ Jeton invité préservé jusqu’au succès ; non réutilisable par un autre compte après fusion.
- ✅ Tests backend étendus ; build/lint frontend verts.