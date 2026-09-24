# AUROUS

Plateforme e-commerce **cosmétique naturelle** (huile d’argan et soins associés), pensée pour le marché marocain et international. Le projet suit une architecture **monolithe modulaire** : un seul dépôt, un backend Laravel découpé par domaines métier, et un front React (SPA) consommant l’API REST.

## Architecture (monolithe modulaire)

```
Projet Aymen/
├── backend/          # Laravel 12 — domaines dans app/Domains/*
├── frontend/         # React 19 + Vite + Tailwind 4
├── docker/           # Images & config nginx / PHP
├── docs/             # Documentation API, design
└── docker-compose.yml
```

Chaque domaine (`Auth`, `Catalog`, `Cart`, `Orders`, `Payments`, etc.) possède ses propres routes, contrôleurs, services et modèles. Les routes API sont montées sous le préfixe **`/api/v1`** via `DomainServiceProvider`.

## Stack technique

| Couche | Technologies |
|--------|----------------|
| Backend | PHP 8.2, Laravel 12, Sanctum, SQLite (dev) / MySQL (prod) |
| Frontend | React 19, TypeScript, Vite 8, TanStack Query, Zustand, i18n (fr/en/ar) |
| Cache / files d’attente | Redis (prod / Docker), database (dev local) |
| Paiements | Stripe, PayPal, CMI (Maroc) — intégration côté backend |
| Conteneurs | nginx, php-fpm, Node (Vite), MySQL 8.4, Redis 7 |

## Prérequis

- **Sans Docker** : PHP 8.2+, Composer, Node 22+, npm
- **Avec Docker** : Docker Desktop / Docker Engine + Compose v2

## Installation locale (sans Docker)

### Backend

```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
# SQLite : le fichier database/database.sqlite est créé automatiquement si absent
php artisan migrate:fresh --seed
php artisan serve
```

API disponible sur `http://localhost:8000/api/v1`.

### Frontend

```bash
cd frontend
cp .env.example .env
npm ci
npm run dev
```

SPA sur `http://localhost:5173`. Définir `VITE_API_URL=http://localhost:8000/api/v1` et `VITE_USE_MOCKS=false` lorsque le backend est démarré.

### Tests backend

```bash
cd backend
php artisan test
```

## Installation avec Docker

```bash
# À la racine du projet
docker compose build
docker compose up -d

# Première fois : clés et base
docker compose exec backend php artisan key:generate
docker compose exec backend php artisan migrate:fresh --seed
```

| Service | URL / port |
|---------|------------|
| Passerelle nginx (API + proxy front) | http://localhost:8080 |
| Vite (direct) | http://localhost:5173 |
| MySQL | localhost:3306 (aurous / aurous) |
| Redis | localhost:6379 |

Variables utiles dans `.env` à la racine (optionnel) : `NGINX_PORT`, `VITE_PORT`, `MYSQL_PORT`, `REDIS_PORT`.

## Variables d’environnement (backend)

Voir `backend/.env.example` pour la liste complète. Points essentiels :

| Variable | Rôle |
|----------|------|
| `APP_URL`, `FRONTEND_URL`, `API_URL` | URLs publiques, CORS, emails, retours PSP |
| `DB_*` | SQLite en dev ; MySQL en prod / Docker |
| `REDIS_*`, `CACHE_STORE`, `QUEUE_CONNECTION` | Cache et workers |
| `SANCTUM_STATEFUL_DOMAINS`, `CORS_ALLOWED_ORIGINS` | Auth SPA |
| `STRIPE_*`, `PAYPAL_*`, `CMI_*` | Passerelles de paiement |
| `AUROUS_*` | Devise MAD, préfixe commandes, livraison offerte, etc. |

## API

- Base : **`/api/v1`**
- Santé : `GET /api/v1/health`
- Documentation détaillée : [docs/API.md](docs/API.md)

Enveloppe JSON standard :

```json
{ "success": true, "data": {}, "message": "..." }
```

Pagination : `data` = liste, `meta` = informations de page.

## Comptes de démonstration (seeder)

Mot de passe par défaut pour tous : **`password`** (à changer en production).

| Email | Rôle |
|-------|------|
| admin@aurous.com | Administrateur |
| manager@aurous.com | Gestionnaire |
| client@aurous.com | Client |

## État des phases (roadmap)

| Phase | Contenu | Statut |
|-------|---------|--------|
| 1 — Fondations | Laravel modulaire, auth Sanctum, migrations, seeders catalogue Maroc | ✅ |
| 2 — API boutique | Produits, panier, wishlist, promos, livraison | ✅ |
| 3 — Commandes & paiements | Orders, webhooks Stripe/PayPal/CMI (clés à configurer) | 🟡 |
| 4 — Front boutique | Pages shop, checkout, compte, i18n, mocks désactivables | ✅ |
| 5 — CMS & contenu | Pages, blog, menus seedés | ✅ |
| 6 — Admin UI | Tableaux de bord React (données partiellement mockées) | 🟡 |
| 7 — Infra | Docker, CI GitHub Actions | ✅ |
| 8 — Prod | Déploiement, monitoring, durcissement sécurité | ⏳ |

## Licence

Projet privé — usage interne AUROUS / Projet Aymen.
