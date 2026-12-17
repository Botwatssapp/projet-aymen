# Phase 3.2 — Checkout & commandes client (UI)

## 1. Inspection initiale

- **Backend (Phase 3.1)** : `POST/GET /api/v1/orders`, `GET /orders/{uuid}`, `POST /orders/{uuid}/cancel`, enveloppe `{ success, data, message }`, pagination via `meta`, création avec `shipping_address_uuid` + en-tête `Idempotency-Key`.
- **Frontend existant** : `orders.ts` branché sur mocks ; checkout formulaire adresse libre + totaux client ; historique compte sans pagination API ; pas de statut paiement distinct côté UI.
- **Écart rapport / code** : le rapport 3.1 mentionne `status` API en majuscules (`PENDING`) — confirmé dans `OrderResource` ; le frontend normalise vers des clés `pending`, `payment_pending`, etc.

## 2. Fonctionnalités découvertes / réutilisées

- Client HTTP : `apiClient`, `http.ts` (`apiGet`, `apiPost`, `apiGetPaginated`), `envelope.ts`.
- Adresses : `addresses.ts`, hooks `useAddresses` / `useDefaultAddress`.
- Panier : Zustand + `serverTotals` lorsque `VITE_USE_MOCKS=false`.
- Livraison : `GET /shipping/quote?country=XX` (devis serveur selon panier courant).
- Auth : `useAuthStore`, redirection login avec `?redirect=`.

## 3. Contrats API utilisés

| Action | Méthode | Corps / en-têtes |
|--------|---------|------------------|
| Créer commande | `POST /orders` | `{ shipping_address_uuid, billing_address_uuid?, shipping_method?, customer_note? }` + `Idempotency-Key` |
| Lister | `GET /orders?page=&per_page=` | `data[]` + `meta` |
| Détail | `GET /orders/{uuid}` | `OrderResource` complet (items, addresses, history) |
| Annuler | `POST /orders/{uuid}/cancel` | `{ reason? }` |
| Devis livraison | `GET /shipping/quote?country=MA` | `options[]` avec `code`, `cost`, etc. |

Types bruts : `frontend/src/api/orderTypes.ts`  
Mapping UI : `frontend/src/api/orderMapper.ts` → type `Order` enrichi (paiement, remise, `lineTotal` snapshot).

## 4. Fichiers modifiés (principaux)

**API / domaine**

- `frontend/src/api/orders.ts` — API réelle isolée des mocks.
- `frontend/src/api/orderTypes.ts`, `orderMapper.ts`, `checkoutIdempotency.ts`, `shipping.ts`.
- `frontend/src/api/envelope.ts` — restauré après accident d’édition.

**Hooks**

- `frontend/src/hooks/useOrders.ts` — pagination, annulation, clés React Query.

**Pages & composants**

- `frontend/src/pages/Checkout.tsx` — route vers API ou démo.
- `frontend/src/pages/checkout/CheckoutAuthenticated.tsx` — checkout connecté.
- `frontend/src/pages/checkout/CheckoutLegacy.tsx` — démo `VITE_USE_MOCKS=true`.
- `frontend/src/pages/checkout/CheckoutSummary.tsx`.
- `frontend/src/pages/account/Orders.tsx`, `OrderDetails.tsx`.
- `frontend/src/pages/OrderSuccess.tsx`, `auth/Login.tsx`, `account/Dashboard.tsx`.
- `frontend/src/components/features/PaymentStatusBadge.tsx`, `OrderStatusBadge.tsx`.

**Types / i18n**

- `frontend/src/types/index.ts` — statuts commande/paiement, lignes snapshot.
- `frontend/src/i18n/locales/fr.json`, `en.json`, `ar.json`.

**Tests**

- `frontend/src/api/orderMapper.test.ts`, `checkoutIdempotency.test.ts`, `vitest.config.ts`, `package.json` script `test`.

## 5. Parcours checkout

1. **Accès** : mode API → client connecté obligatoire, sinon `/connexion?redirect=/commande`.
2. **Étape adresse** : liste adresses compte (`GET /account/addresses`), défaut pré-sélectionné.
3. **Étape livraison** : options depuis `GET /shipping/quote` (pays de l’adresse) ; code envoyé au backend (`shipping_method`).
4. **Étape confirmation** : note optionnelle ; message « paiement non intégré » ; pas de champs carte.
5. **Soumission** : uniquement champs autorisés ; `Idempotency-Key` stable par tentative ; désactivation anti double-clic.
6. **Succès** : `/commande/confirmation` avec commande serveur ; `hydrate()` panier ; totaux issus de la réponse (pas du panier local pour le total final affiché sur confirmation).

## 6. Historique & détail

- Liste paginée (`meta.total`, navigation pages).
- Liens détail par **UUID** (`/compte/commandes/{id}`).
- Détail : snapshots lignes, adresse, totaux serveur, historique (`history` → timeline).
- Annulation si `is_cancellable` (API) : confirmation en deux clics, `POST .../cancel`, invalidation cache ; message sans promesse de remboursement.

## 7. Idempotence

- `beginCheckoutAttempt()` à l’entrée checkout (sessionStorage).
- `ensureCheckoutAttempt()` avant `POST /orders`.
- Clé conservée en cas d’erreur réseau ; effacée uniquement après succès.
- Tests unitaires sur stabilité / renouvellement de clé.

## 8. Sécurité

- Aucun champ carte/CVV en mode API.
- Totaux panier affichés comme **estimation** avant validation ; total contractuel = réponse `POST /orders`.
- Pas de repli mock sur erreur API (`USE_MOCKS` strict via `VITE_USE_MOCKS !== 'false'` seulement pour opt-in explicite inverse).
- Détail commande : 404 si commande d’un autre client (scope backend).

## 9. Localisation & RTL

Nouvelles clés checkout (adresse, confirmation, paiement en attente), statuts commande/paiement, annulation, pagination — **fr / en / ar**.

## 10. Tests & résultats

```text
# Frontend
npm test
Test Files  2 passed (2)
Tests       4 passed (4)

npm run build
✓ built successfully

npm run lint
oxlint: warnings only (pas d’erreurs bloquantes)

# Backend (régression)
php artisan test
Tests:    56 passed (248 assertions)
```

**Non exécuté** : tests E2E navigateur contre Laravel en cours d’exécution (voir §13).

## 11. Build & lint

- **Build** : OK (`tsc -b && vite build`).
- **Lint** : OK avec avertissements existants (react-hook-form, effets React).

## 12. Limites connues

- Paiement en ligne et passerelle : hors scope ; message explicite côté UI.
- Devis livraison au checkout met à jour les options, mais le **total final** de la commande reste celui recalculé par le backend (frais livraison définitifs à la création).
- Mode démo (`VITE_USE_MOCKS=true`) conserve l’ancien checkout multi-étapes avec adresse saisie à la main.
- Pagination liste : libellé bouton « suivant » utilise `common.next`.

## 13. Vérification manuelle

**Mode API (`VITE_USE_MOCKS=false`)** : non validé de bout en bout dans cette session contre un backend Laravel démarré (pas de smoke HTTP automatisé). Procédure recommandée :

1. Backend `php artisan serve`, `.env` front `VITE_API_URL`, `VITE_USE_MOCKS=false`.
2. Compte client + adresse MA + article au panier.
3. `/commande` → confirmer → vérifier commande dans `/compte/commandes` et totaux.
4. Réessayer soumission avec même idempotency (double clic / retry réseau simulé).

## 14. Confirmation de scope

- Passerelle de paiement, champs carte, admin commandes, règles fiscales inventées : **non implémentés**.
- Intégration checkout/commandes client avec API Laravel 3.1 : **implémentée côté frontend**, avec tests unitaires et build verts ; validation runtime manuelle à finaliser par l’équipe.