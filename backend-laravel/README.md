# Yazhara backend (Laravel + Lunar)

Laravel 13 with [Lunar](https://lunarphp.com) 1.5 for e-commerce (products,
variants, prices, carts, orders, customers) and its Filament 4 admin panel at
`/lunar` (set `ADMIN_PATH` to move it).

## What's in it

- **Admin** (`/lunar`): Lunar's product, order, customer and discount screens,
  plus Yazhara's additions:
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
  - checks stock and takes the items out of stock
  - adds delivery, anywhere in Sri Lanka: LKR 200 on the customer's first
    order, LKR 400 after that; cancelled orders don't count
    (`app/Support/DeliveryCharge.php`; keep in step with `POLICY` in the
    storefront's `src/lib/business.js`)
  - gets an invoice number such as `ELV-000123` (the Lunar order reference)
  - texts the customer the invoice number, items and total

  In the admin, new orders are under **Orders** with the status **New (Cash
  on Delivery)**. Open one and use **Update status** to mark it
  **Dispatched**, then **Completed (Paid)** once the cash is collected, or
  **Cancelled**. **Download PDF** gives a printable invoice. Cancelling does
  not put the items back in stock; adjust the stock on the product.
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

Code: `app/Models` (FragranceProfile, ComboItem),
`app/Filament` (admin), `app/Support/Catalog.php` (API shapes),
`app/Support/CustomerAccounts.php` and `OneTimeCode.php` (accounts),
`database/seeders`. Tests: `php artisan test` (uses the `yazhara_lunar_test`
database in the Docker MariaDB).

## Requirements

It needs only PHP and MySQL/MariaDB, so it is hosted the same way as the POS:
no Node, Redis, queue worker or build step on the server. The admin panel's
CSS/JS are already published into `public/` and committed.

- PHP 8.3+ with `bcmath`, `exif`, `intl`, `gd`, `zip`, `pdo_mysql`
- Composer 2
- MariaDB 10.11+/11.x or MySQL 8 (hosting runs MariaDB 11.8)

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

## Hosting (Hostinger shared hosting, like the POS)

1. **PHP**: in hPanel, set PHP to 8.3 or newer and make sure `intl`, `bcmath`,
   `exif`, `gd` and `zip` are enabled.

   SSH may still use an older PHP. If `php -v` shows below 8.3 after you log
   back in, point `php` and `composer` at the 8.3 binary (find it with
   `ls -d /opt/alt/php8*/usr/bin/php`) and keep that for future logins:

   ```bash
   echo 'alias php=/opt/alt/php83/usr/bin/php' >> ~/.bashrc
   echo "alias composer=\"/opt/alt/php83/usr/bin/php $(which composer)\"" >> ~/.bashrc
   source ~/.bashrc
   php -v   # should now say 8.3
   ```
2. **Database**: create a MySQL database and user in hPanel.
3. **Files**: point `backend.elvoraperfume.com` at a folder and upload this
   project into it (skip `vendor/`, `node_modules/`, `.env`). The root
   `.htaccess` sends every request into `public/`.
4. **Dependencies** (SSH): `composer install --no-dev --optimize-autoloader`.
   Without SSH, run that locally and upload `vendor/` too.

   If it stops with "The Process class relies on proc_open, which is not
   available on your PHP installation", the packages are installed; only
   Composer's last step failed. That PHP blocks `proc_open`, which only
   Composer needs (the website and SMS don't). Either turn it back on for
   that one command:

   ```bash
   php -d disable_functions= $(which composer) install --no-dev --optimize-autoloader
   ```

   or, if that shows the same error, skip that step and run its parts
   yourself:

   ```bash
   composer install --no-dev --optimize-autoloader --no-scripts
   php artisan optimize:clear
   php artisan package:discover
   ```
5. **`.env`**: copy `.env.example` to `.env` and change:

   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://backend.elvoraperfume.com   # image URLs are built from this
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=<hPanel database>
   DB_USERNAME=<hPanel user>
   DB_PASSWORD=<hPanel password>
   CORS_ALLOWED_ORIGINS=https://elvoraperfume.com,https://www.elvoraperfume.com

   # Customer sign-in cookies, shared with the storefront's domain
   SESSION_DOMAIN=.elvoraperfume.com
   SESSION_SECURE_COOKIE=true
   SANCTUM_STATEFUL_DOMAINS=elvoraperfume.com,www.elvoraperfume.com

   # Admin panel address: pick your own hard-to-guess value
   ADMIN_PATH=<secret-path>

   # Dialog eSMS: the account login and the approved mask
   SMS_DRIVER=esms
   ESMS_USERNAME=<eSMS username>
   ESMS_PASSWORD=<eSMS password>
   ESMS_SOURCE_ADDRESS=<mask>
   ESMS_PAYMENT_METHOD=0
   ```

6. **Setup** (SSH, in the project folder):

   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan lunar:install
   php artisan db:seed --force
   php artisan storage:link
   php artisan optimize
   ```

7. Open `https://backend.elvoraperfume.com/<ADMIN_PATH>` and log in.

After each update: upload the changes, then run `composer install --no-dev`
(or the `proc_open` workaround in step 4), `php artisan migrate --force` and
`php artisan optimize`.
