<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/logo-dark.svg" />
    <source media="(prefers-color-scheme: light)" srcset="docs/logo.svg" />
    <img src="docs/logo.svg" alt="Clothes Shop" width="76" />
  </picture>
</p>

<h3 align="center">Clothes Shop API</h3>

<p align="center">
  Commerce backend for multi-variant apparel, VNPAY checkout, and GHN fulfillment.
  <br />
  <a href="https://github.com/NHTK412/Clothes_Shop_Web_FE">Frontend Repository &raquo;</a>
</p>

<p align="center">
  <a href="#getting-started">Getting Started</a> &middot;
  <a href="#tech-stack">Tech Stack</a> &middot;
  <a href="#domain-rules">Domain Rules</a> &middot;
  <a href="#repository-structure">Structure</a> &middot;
  <a href="#testing">Testing</a> &middot;
  <a href="README-VIE.md">Tiếng Việt</a>
</p>

<p align="center">
  <a href="https://github.com/NHTK412/Clothes_Shop_Web/actions/workflows/ci.yml">
    <img src="https://img.shields.io/github/actions/workflow/status/NHTK412/Clothes_Shop_Web/ci.yml?branch=master&label=CI&style=flat-square" alt="CI" />
  </a>
  <img src="https://img.shields.io/badge/PHP-8.4%2B-4F5D95?style=flat-square" alt="PHP 8.4+" />
  <a href="LICENSE">
    <img src="https://img.shields.io/badge/license-MIT-0F172A?style=flat-square" alt="MIT License" />
  </a>
</p>

## Introduction

REST API powering [Clothes Shop](https://github.com/NHTK412/Clothes_Shop_Web_FE). Handles product variants, attribute filtering, carts, vouchers, scheduled promotions, inventory stock-in/out, COD and VNPAY payments, GHN shipping webhooks, and verified-purchase reviews.

## Tech Stack

- [Laravel 13](https://laravel.com) – HTTP API, validation, queues, and scheduler
- [MySQL 8](https://www.mysql.com) / SQLite – relational storage (SQLite in-memory for tests)
- [jwt-auth](https://github.com/PHP-Open-Source-Saver/jwt-auth) – stateless Bearer authentication + Firebase `id_token` verification for Google OAuth2
- [VNPAY](https://sandbox.vnpayment.vn) – online payment URL signing & return verification
- [GHN](https://api.ghn.vn) – address lookup, shipping fee calculation, and order status webhooks
- [Cloudinary](https://cloudinary.com) – product image storage
- [L5-Swagger](https://github.com/DarkaOnLine/L5-Swagger) – OpenAPI 3 documentation at `/swagger`

## Getting Started

### With Docker

Starts MySQL 8.4, the API server, and the Laravel scheduler:

```bash
MOCK_DATA=true docker compose up --build
```

- API: `http://localhost:8000/api`
- Swagger UI: `http://localhost:8000/swagger`
- Health check: `GET http://localhost:8000/up`

When `MOCK_DATA=true`, `MockDataSeeder` loads 5 categories, 10 products, 36 variants, vouchers, an active promotion, and a demo customer account (`customer@clothesshop.local` / `Customer@123456`). Seeding is idempotent—if the `products` table already has rows, it skips automatically on restart.

Default Docker admin account: `admin@clothesshop.local` / `Admin@123456`.

### Local Development

Requires PHP 8.4+ (`pdo_mysql`, `pdo_sqlite`, `gd`, `mbstring`, `fileinfo`), Composer 2, and Node.js 20+.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
```

Run the app and scheduler:

```bash
composer run dev
php artisan schedule:work
```

### Environment Variables

Core variables live in `.env.example`. Integrations are optional for local browsing but required for their respective endpoints:

- `FRONTEND_URL` – target URL for password reset redirects
- `FIREBASE_API_KEY` – required to verify Firebase `id_token` on `POST /api/auth/oauth2`
- `GHN_TOKEN`, `GHN_SHOP_ID`, `GHN_WEBHOOK_TOKEN` – GHN shipping and `POST /api/ghn/webhook/order-status`
- `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`, `VNPAY_RETURN_URL` – VNPAY checkout signing
- `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET` – `POST /api/upload` (2 MB max, `jpg/jpeg/png/webp`)

## Domain Rules

### Effective Price

`discount_price` stores the **discount amount**, not the discounted price:

```text
final_price = price - COALESCE(discount_price, 0)
```

Price range filters and price sorting evaluate against `final_price` across variants.

### Order & Payment Transitions

```text
COD:    CONFIRMED (UNPAID) ──► SHIPPING ──► COMPLETED (PAID) | RETURNED
VNPAY:  PENDING_PAYMENT (UNPAID) ──► CONFIRMED (PAID) ──► SHIPPING ──► COMPLETED | RETURNED
```

- Customers can cancel only while an order is `PENDING_PAYMENT` or `CONFIRMED`.
- Cancelling a paid VNPAY order creates a `RefundRequest`; payment flips to `REFUNDED` only after settlement.
- Scheduler runs every minute for `promotions:sync` (price/campaign sync) and `app:sync-order` (expires unpaid VNPAY orders).
- Auth endpoints under `/api/auth/*` are rate-limited at `15 req/min`.

## Repository Structure

| Path | Contents |
| --- | --- |
| `app/Console/Commands` | Scheduled commands (`promotions:sync`, `app:sync-order`) |
| `app/Enums` | Order and payment status enums |
| `app/Http/Controllers` | REST controllers with OpenAPI 3 attributes |
| `app/Http/Middleware` | `EnsureUserIsAdmin` role guard (`ROLE_ADMIN`) |
| `app/Http/Requests` | Request validation rules |
| `app/Http/Services` | Business logic for Auth, Cart, Order, Promotion, Voucher, VNPAY |
| `app/Models` | Eloquent models and relationships |
| `database/seeders` | `AdminUserSeeder` and idempotent `MockDataSeeder` |
| `routes/api.php` | Public, customer (`auth:api`), and admin (`auth:api`, `admin`) routes |
| `tests/Feature` | Feature tests covering orders, catalog, promotions, vouchers, and seeders |

## API Documentation

| Swagger UI Overview | Endpoint Schema & Try It Out |
| :---: | :---: |
| <img src="docs/screenshots/swagger-overview.png" alt="Swagger UI Overview" width="100%" /> | <img src="docs/screenshots/swagger-endpoint.png" alt="Swagger Endpoint Schema" width="100%" /> |

## Testing

Tests run against SQLite in-memory (`phpunit.xml`):

```bash
composer test
./vendor/bin/pint --test
```

Regenerate OpenAPI specs after editing controller attributes:

```bash
php artisan l5-swagger:generate
```

## License

[MIT](LICENSE)
