# API AUROUS — référence rapide

Base URL : `{APP_URL}/api/v1`  
Exemple local : `http://localhost:8000/api/v1`

Toutes les réponses JSON utilisent l’enveloppe `App\Support\ApiResponse` :

| Champ | Description |
|-------|-------------|
| `success` | `true` ou `false` |
| `data` | Payload métier |
| `message` | Message humain (optionnel) |
| `meta` | Pagination (liste paginée uniquement) |
| `errors` | Détails de validation (erreurs 422) |

Authentification : **Bearer token** Sanctum (`Authorization: Bearer {token}`).

Panier invité : en-tête optionnel **`X-Cart-Token`** (token renvoyé dans `data.token` du panier).

---

## Santé

### `GET /health`

Contrôle base de données et cache.

**200** — `data.status` : `ok` | `degraded`

---

## Authentification

Préfixe : `/auth`

| Méthode | Route | Auth | Description |
|---------|-------|------|-------------|
| POST | `/auth/register` | Non | Création de compte + token |
| POST | `/auth/login` | Non | Connexion + token |
| POST | `/auth/logout` | Oui | Révoque le token courant |
| GET | `/auth/me` | Oui | Profil utilisateur |
| POST | `/auth/forgot-password` | Non | Email de réinitialisation |
| POST | `/auth/reset-password` | Non | Nouveau mot de passe |

### Inscription — `POST /auth/register`

```json
{
  "first_name": "Amina",
  "last_name": "Benali",
  "email": "amina@example.com",
  "password": "Secret123",
  "password_confirmation": "Secret123",
  "phone": "+212600000000",
  "locale": "fr",
  "newsletter_opt_in": true,
  "device_name": "web"
}
```

**201** — `data.user`, `data.token`, `data.token_type` : `Bearer`

### Connexion — `POST /auth/login`

```json
{
  "email": "client@aurous.com",
  "password": "password",
  "device_name": "web"
}
```

**200** — même structure que l’inscription.

---

## Catalogue

| Méthode | Route | Description |
|---------|-------|-------------|
| GET | `/products` | Liste paginée (filtres : `search`, `category`, `brand`, `sort`, `page`, `per_page`) |
| GET | `/products/filters` | Fourchettes de prix et tris disponibles |
| GET | `/products/{slug}` | Fiche produit |
| GET | `/categories`, `/categories/{slug}` | Arborescence |
| GET | `/brands`, `/brands/{slug}` | Marques |

**200** — listes : `data` = tableau de produits, `meta` = pagination.

---

## Panier

Préfixe : `/cart` (auth optionnelle ; invité via `X-Cart-Token`)

| Méthode | Route | Description |
|---------|-------|-------------|
| GET | `/cart` | Panier courant |
| POST | `/cart/items` | Ajouter une ligne |
| PATCH | `/cart/items/{itemUuid}` | Modifier quantité |
| DELETE | `/cart/items/{itemUuid}` | Retirer une ligne |
| DELETE | `/cart` | Vider le panier |
| POST | `/cart/coupon` | Appliquer un code promo |
| DELETE | `/cart/coupon` | Retirer le coupon |

### Ajouter au panier — `POST /cart/items`

```json
{
  "product": "huile-argan-bio-pure",
  "variant": null,
  "quantity": 1
}
```

`product` : slug ou UUID. `variant` : UUID ou SKU (optionnel).

**201** — `data` : objet panier (`items`, `totals`, `token` pour invité).

---

## Commandes

Préfixe : `/orders` — **auth requise**, throttle `checkout`

| Méthode | Route | Description |
|---------|-------|-------------|
| POST | `/orders` | Créer une commande depuis le panier |
| GET | `/orders` | Historique client |
| GET | `/orders/{uuid}` | Détail |
| POST | `/orders/{uuid}/cancel` | Annulation (si autorisée) |

### Créer — `POST /orders`

Corps typique (voir `StoreOrderRequest`) : adresses de livraison / facturation, méthode d’expédition, notes.

En-tête **`X-Cart-Token`** si le panier n’est pas encore lié au compte.

**201** — `data` : commande avec statut initial ; enchaîner avec le paiement.

---

## Paiements

| Méthode | Route | Auth | Description |
|---------|-------|------|-------------|
| GET | `/payments/methods` | Non | Moyens actifs (Stripe, PayPal, CMI, etc.) |
| POST | `/orders/{uuid}/pay` | Oui | Initier un paiement pour une commande |
| GET/POST | `/payments/webhook/{gateway}` | Signature PSP | Webhooks (`stripe`, `paypal`, `cmi`) |

### Initier — `POST /orders/{uuid}/pay`

```json
{
  "gateway": "stripe",
  "return_url": "https://front/checkout/success",
  "cancel_url": "https://front/checkout/cancel"
}
```

**200/201** — selon la passerelle : client secret Stripe, URL PayPal, formulaire CMI, etc.

Configurer les clés dans `.env` : `STRIPE_*`, `PAYPAL_*`, `CMI_*`.

---

## Codes HTTP courants

| Code | Cas |
|------|-----|
| 200 | Succès |
| 201 | Ressource créée |
| 401 | Token manquant ou invalide |
| 403 | Rôle / permission insuffisante |
| 404 | Ressource introuvable (`DomainException`) |
| 422 | Erreur de validation |
| 429 | Rate limit (auth, checkout, webhooks) |
| 503 | `/health` dégradé |

---

## Ressources complémentaires

- Routes domaines : `backend/app/Domains/*/Routes/api.php`
- Comptes seed : voir [README.md](../README.md)
