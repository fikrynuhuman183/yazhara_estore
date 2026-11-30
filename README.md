# Yazhara Perfumes

Online store for Yazhara, a Sri Lankan reseller of original designer and
Middle-Eastern perfumes. Customers browse the catalogue, sign in with their
mobile number and order with cash on delivery anywhere in Sri Lanka.

| Folder | What it is |
|---|---|
| `frontend/` | The storefront: React 18 + Vite, built to static files |
| `backend-laravel/` | The API and admin panel: Laravel 13 + [Lunar](https://lunarphp.com) 1.5 (Filament 4 admin) |

## Features

**Storefront**

- Home page with best sellers, combos, new arrivals, and rows for him and for her
- Shop with filters for type, gender, brand and fragrance note, plus search and sort
- Product pages with sizes, top/heart/base notes, accords and label details
- Availability on every product: in stock, pre-order or out of stock (stock counts are never shown)
- Cart and wishlist that work signed out and merge into the account on sign-in
- Sign-up and password reset by SMS code; checkout with cash on delivery
- Authenticity check for the serial code on genuine products
- Full-page loading screen, page transitions and small motion details that respect reduced-motion settings

**Admin panel** (Lunar + Filament)

- Products, orders, customers and discounts from Lunar
- Per product: **Fragrance** (brand, notes, accords), **Stock** (availability and purchase price per size) and, for combos, **Combo contents**
- **Purchases**: record bottles bought; each purchase adds to stock and sets the latest purchase price
- Pre-orders take stock below zero, so the shortfall shows what is owed; cancelling an order puts the stock back
- Customer CSV export and authenticity-code import

More detail on the API and admin is in [`backend-laravel/README.md`](backend-laravel/README.md).

## Run it locally

Needs PHP 8.3, Composer 2, Node 20+ and Docker (for the database).

**Backend** (http://localhost:8000):

```bash
cd backend-laravel
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d          # MariaDB on port 3307, matching .env.example
php artisan migrate
php artisan lunar:install     # asks for the admin login
php artisan db:seed           # LKR, product types, sizes and the perfume catalogue
php artisan storage:link
php artisan serve
```

The admin panel is at http://localhost:8000/lunar.

**Frontend** (http://localhost:5173):

```bash
cd frontend
npm install
npm run dev
```

The dev server forwards `/api` and `/storage` to the backend on port 8000, so
no `.env` is needed locally. To try it on a phone on the same Wi-Fi, start the
backend with your computer's address in `APP_URL` and `SANCTUM_STATEFUL_DOMAINS`
and run `npx vite --host`.

## Tests

```bash
cd backend-laravel && php artisan test   # uses the yazhara_lunar_test database
cd frontend && npm test
```

## Deployment outline

Shared hosting with PHP and MySQL/MariaDB is enough: no Node, Redis or queue
worker runs on the server.

- **Backend**: a subdomain (for example `api.example.com`) whose document root
  is `backend-laravel/public`. Install with
  `composer install --no-dev --optimize-autoloader`, fill in `.env` for
  production (see `backend-laravel/README.md`), then run the migrations,
  `lunar:install`, the seeders, `storage:link` and `optimize`.
- **Frontend**: set `VITE_API_URL` to the backend's address in
  `frontend/.env.production`, run `npm run build`, and upload the contents of
  `frontend/dist/` to the main domain's document root. Links use `#/` routes,
  so no rewrite rules are needed.
- The backend's `SESSION_DOMAIN`, `SANCTUM_STATEFUL_DOMAINS` and
  `CORS_ALLOWED_ORIGINS` must name the storefront's domain, or sign-in will
  not work.
