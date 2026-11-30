# Yazhara backend (Laravel + Lunar)

Laravel 13 with [Lunar](https://lunarphp.com) 1.5 for e-commerce (products,
variants, prices, carts, orders, customers) and its Filament 4 admin panel at
`/lunar` (set `ADMIN_PATH` to move it).

## What's in it

- **Admin** (`/lunar`): Lunar's product, order, customer and discount screens,
  plus Yazhara's additions:
  - **Catalog > Purchases**: record bottles bought (size, quantity, cost per
    bottle, date). Each purchase adds to that size's stock and sets its
    purchase price to the latest purchase; deleting one takes the stock back.
  - On each product, **Stock**: availability (**Available** follows stock:
    in stock above zero, pre-order at zero or below; **Pre-order** and
    **Out of stock** override it) and the purchase price of each size.
  - **Customers**: a Mobile column, searchable, and **Download CSV** (every
    customer's name, mobile, email and address; opens in Excel).
  - On each product: **Fragrance** (brand, top/heart/base notes, accords,
    wear, label details). Combo products get
    **Combo contents** (included perfumes, gender) instead.
- **Store API** (read-only, used by the React storefront):
  - `GET /api/catalog`: published products and combos, in the
    shapes the storefront components use
  - `GET /api/products/{slug}`: one product or combo
- **Customer accounts** (mobile number and password, kept signed in by a
  secure session cookie):
  - `GET /api/auth/session`: the signed-in customer or `null`; also sets the
    `XSRF-TOKEN` cookie the storefront sends back on changes
  - `POST /api/auth/register/code`, then `POST /api/auth/register`: check the
    details, text a 6-digit code, then create the account with the code
  - `POST /api/auth/login`, `POST /api/auth/logout`
  - `POST /api/auth/password/code`, then `POST /api/auth/password/reset`
  - `GET` and `PUT /api/account`: the customer's name, email and address
  Each account is a `User` linked to a Lunar customer, whose default address
  holds the delivery address. SMS codes expire after 10 minutes; a number
  gets at most one code a minute and five an hour.
- **Orders** (`app/Support/Orders.php`): `POST /api/orders` places a cash on
  delivery order for the signed-in customer (bank transfer is arranged on
  WhatsApp and online payment is not available yet, so neither creates an
  order here). Each order:
  - refuses items set to **Out of stock** and takes the rest out of stock;
    pre-orders take stock below zero, so the shortfall is what is owed
  - adds delivery, anywhere in Sri Lanka: LKR 200 on the customer's first
    order, LKR 400 after that; cancelled orders don't count
    (`app/Support/DeliveryCharge.php`; keep in step with `deliveryFee` in the
    storefront's `src/format.js`)
  - gets an invoice number such as `YAZ-000123` (the Lunar order reference)
  - texts the customer the invoice number, items and total

  In the admin, new orders are under **Orders** with the status **New (Cash
  on Delivery)**. Open one and use **Update status** to mark it
  **Dispatched**, then **Completed (Paid)** once the cash is collected, or
  **Cancelled**. **Download PDF** gives a printable invoice. Cancelling puts
  the items back in stock, and un-cancelling takes them again.
- **Authenticity codes** (`app/Support/AuthenticityCodes.php`): the serial
  numbers printed on genuine products. `POST /api/authenticity` checks one
  for the storefront's Check Authenticity page (10 checks a minute per
  visitor) and counts the check; a code checked more than 5 times gets a
  "may not be authentic" warning. In the admin, **Catalog > Authenticity
  codes** lists every code with its check count (filter: checked more than 5
  times), and **Import CSV** adds codes: one per row or many per row, codes
  already in the list are skipped. Keep the code files out of git.
- **SMS** (`config/sms.php`, `app/Support/SmsSender.php`): Dialog eSMS. It
  logs in for a token (kept in the cache for about 12 hours), then sends each
  message with a new transaction id. With `SMS_DRIVER=log` messages are written
  to `storage/logs/laravel.log` instead of being sent. Check the settings with
  `php artisan sms:test 07XXXXXXXX`. eSMS refuses messages during its blackout
  period (usually 8 PM to 8 AM, error 118) unless Dialog exempts the account.
- **Seed data**: Yazhara's perfumes with photos
  (`database/data/perfumes.json`, `database/data/images/`), brand collections,
  the Size option, LKR and the product types **Perfume** and **Combo**. The storefront
  matches these type names, so don't rename them.

Code: `app/Models` (FragranceProfile, ComboItem, StockPurchase),
`app/Support/Availability.php` (in stock, pre-order, out of stock),
`app/Filament` (admin), `app/Support/Catalog.php` (API shapes),
`app/Support/CustomerAccounts.php` and `OneTimeCode.php` (accounts),
`database/seeders`. Tests: `php artisan test` (uses the `yazhara_lunar_test`
database in the Docker MariaDB; create it once with
`docker compose exec mariadb mariadb -uroot -pelvora_root -e "CREATE DATABASE yazhara_lunar_test; GRANT ALL ON yazhara_lunar_test.* TO 'yazhara'@'%'"`).

## Requirements

It needs only PHP and MySQL/MariaDB:
no Node, Redis, queue worker or build step on the server. The admin panel's
CSS/JS are already published into `public/` and committed.

- PHP 8.3+ with `bcmath`, `exif`, `intl`, `gd`, `zip`, `pdo_mysql`
- Composer 2
- MariaDB 10.11+/11.x or MySQL 8

## Local setup

```bash
cd backend-laravel
composer install
cp .env.example .env
php artisan key:generate

docker compose up -d          # MariaDB 11.8 on port 3307 (matches .env.example)

php artisan migrate
php artisan lunar:install     # asks for the admin login, adds default channel, countries, tax
php artisan db:seed           # LKR, product types, sizes, the perfume catalogue
php artisan storage:link

php artisan serve             # http://localhost:8000/lunar
```

## Hosting

Any cPanel-style shared host with PHP 8.3 and MySQL/MariaDB works. Point a
subdomain's document root at `backend-laravel/public`, then:

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env          # then edit it, see below
php artisan key:generate --force
php artisan migrate --force
php artisan lunar:install
php artisan db:seed --force
php artisan storage:link
php artisan optimize
```

Production `.env` changes:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.example.com          # image URLs are built from this
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=<database>
DB_USERNAME=<user>
DB_PASSWORD=<password>
CORS_ALLOWED_ORIGINS=https://example.com,https://www.example.com

# Customer sign-in cookies, shared with the storefront's domain
SESSION_DOMAIN=.example.com
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=example.com,www.example.com

# Admin panel address: pick your own hard-to-guess value
ADMIN_PATH=<secret-path>

# Dialog eSMS: the account login and the approved mask
SMS_DRIVER=esms
ESMS_USERNAME=<eSMS username>
ESMS_PASSWORD=<eSMS password>
ESMS_SOURCE_ADDRESS=<mask>
ESMS_PAYMENT_METHOD=0
```

If SSH's `php -v` is older than 8.3, call the 8.3 binary directly (on
CloudLinux hosts `/opt/alt/php83/usr/bin/php`). If Composer fails with
"proc_open ... not available", run it with `--no-scripts`, then
`php artisan package:discover`.

After each update: `git pull`, `composer install --no-dev --optimize-autoloader`,
`php artisan migrate --force` and `php artisan optimize`.
