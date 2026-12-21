<div align="center">
  <img src="docs/logo-banner.svg" alt="Clothes Shop API" width="560" />

  <p><strong>Production-style RESTful E-Commerce Backend built with Laravel 13, JWT Auth, VNPAY, GHN Logistics, and Cloudinary.</strong></p>

  <p>
    <a href="https://github.com/NHTK412/Clothes_Shop_Web/actions/workflows/ci.yml">
      <img src="https://img.shields.io/github/actions/workflow/status/NHTK412/Clothes_Shop_Web/ci.yml?branch=master&label=CI&style=flat-square" alt="CI Status" />
    </a>
    <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+" />
    <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13" />
    <img src="https://img.shields.io/badge/Auth-JWT%20%2B%20OAuth2-000000?style=flat-square&logo=jsonwebtokens&logoColor=white" alt="JWT Auth" />
    <img src="https://img.shields.io/badge/Docs-Swagger%20%2F%20OpenAPI-85EA2D?style=flat-square&logo=swagger&logoColor=black" alt="Swagger" />
    <a href="LICENSE">
      <img src="https://img.shields.io/badge/License-MIT-003EC7?style=flat-square" alt="MIT License" />
    </a>
  </p>

  <p>
    <a href="#-quick-start">Quick Start</a> •
    <a href="#-architecture">Architecture</a> •
    <a href="#-api-overview">API Overview</a> •
    <a href="#-order--payment-workflow">Order Workflow</a> •
    <a href="https://github.com/NHTK412/Clothes_Shop_Web_FE">Frontend Repository →</a>
  </p>
</div>

---

## Overview

**Clothes Shop API** is the backend service powering the [Clothes Shop](https://github.com/NHTK412/Clothes_Shop_Web_FE) fashion e-commerce platform. It provides a complete RESTful API covering multi-variant product catalogs, dynamic promotions, vouchers, shopping cart, COD & VNPAY payments, GHN shipping & webhook synchronization, inventory stock movements, product reviews, and role-based admin analytics.

## Key Features

### Customer APIs
- **Authentication & Accounts**: Email/password registration & login (JWT), OAuth2 login, password reset flow, user profile & multiple shipping addresses.
- **Catalog & Discovery**: Product search, category browsing, multi-criteria filtering (price range, stock availability, variant attributes such as size/color), and sorting by effective discounted price.
- **Shopping & Checkout**: Persistent cart, wishlist/favorites, voucher validation (order discount & shipping discount), COD and VNPAY online payment URL generation.
- **Order Lifecycle**: Real-time GHN shipping fee calculation & tracking, order cancellation with automatic VNPAY refund request handling, and verified-purchase product reviews.

### Admin APIs
- **Catalog & Inventory**: Full CRUD for products, variants, categories, and attribute types/values; stock-in / stock-out inventory management; Cloudinary image upload.
- **Growth & Promotions**: Voucher management (auto-generated codes, deactivation) and scheduled promotion campaigns with conflict detection.
- **Operations & Reporting**: Customer management, order inspection, and revenue/order summary analytics.
- **Automated Background Tasks**: Laravel Scheduler syncs active/upcoming promotions (`promotions:sync`) and cancels expired unpaid VNPAY orders (`app:sync-order`) every minute.

## Architecture

```mermaid
flowchart LR
    FE[React 19 SPA<br/>Clothes Shop FE] -->|HTTPS / JSON + JWT| API[Laravel 13 REST API]
    API --> DB[(MySQL 8 / SQLite)]
    API --> VNPAY[VNPAY Payment Gateway]
    VNPAY -->|Return Callback| API
    API --> GHN[GHN Logistics API]
    GHN -->|Order Status Webhook| API
    API --> CLD[Cloudinary CDN]
    CRON[Laravel Scheduler<br/>promotions:sync · app:sync-order] --> API
```

## Tech Stack

| Layer | Technology |
| --- | --- |
| **Runtime & Framework** | PHP 8.3+, Laravel 13 |
| **Database** | MySQL 8+ (Production) / SQLite (Local & In-Memory Tests) |
| **Authentication** | `php-open-source-saver/jwt-auth`, OAuth2 |
| **Payments & Logistics** | VNPAY Payment Gateway, Giao Hàng Nhanh (GHN) API + Webhooks |
| **Media Storage** | Cloudinary PHP SDK |
| **API Documentation** | OpenAPI 3 / Swagger (`darkaonline/l5-swagger`) |
| **Testing & Quality** | PHPUnit 12, Laravel Pint, GitHub Actions CI |

## Domain Rules

### Pricing Convention
`discount_price` stores the **discount amount**, not the final price:

```text
final_price = price - COALESCE(discount_price, 0)
```

All price filtering and sorting endpoints compute against the effective `final_price` of product variants.

### Order & Payment Workflow

| Order Status | Description |
| --- | --- |
| `PENDING_PAYMENT` | VNPAY order created and awaiting payment confirmation |
| `CONFIRMED` | COD order created, or VNPAY payment succeeded |
| `SHIPPING` | Handed over to GHN and in transit |
| `COMPLETED` | Delivered successfully by GHN |
| `CANCELLED` | Cancelled by customer while eligible (`PENDING_PAYMENT` or `CONFIRMED`) |
| `RETURNED` | Return in progress or completed by GHN |

- **COD**: Starts as `CONFIRMED` / `UNPAID`; transitions to `COMPLETED` / `PAID` upon GHN delivery webhook.
- **VNPAY**: Starts as `PENDING_PAYMENT` / `UNPAID`; transitions to `CONFIRMED` / `PAID` on verified callback. Cancelling a paid VNPAY order creates a refund request and marks payment `REFUNDED` once processed.

## API Overview

Protected routes require a JWT Bearer token:

```http
Authorization: Bearer <access_token>
Accept: application/json
```

| Prefix | Access | Responsibility |
| --- | --- | --- |
| `/api/auth/*` | Public | Login, register, OAuth2, password reset |
| `/api/products`, `/api/categories`, `/api/attributes` | Public / Admin | Product catalog, variants, categories, attributes |
| `/api/profile`, `/api/addresses` | Customer | User profile & shipping address book |
| `/api/cart/items` | Customer | Shopping cart CRUD & item counter |
| `/api/order` | Customer | Place orders, track status, cancel, submit reviews |
| `/api/vnpay/*` | Customer / Callback | Create VNPAY payment URL & handle return callback |
| `/api/ghn/*` | Public / Customer / Webhook | Address lookup, shipping fee, order status webhook |
| `/api/voucher`, `/api/promotion` | Customer / Admin | Voucher validation & promotion campaigns |
| `/api/admin/*`, `/api/customers`, `/api/upload` | Admin (`ROLE_ADMIN`) | Orders, revenue summary, inventory, customers, uploads |

### Swagger / OpenAPI Documentation
Start the server and open:
- **Swagger UI**: `http://localhost:8000/swagger`
- **OpenAPI YAML**: `http://localhost:8000/api-docs.yaml`

Regenerate docs after updating OpenAPI attributes:
```bash
php artisan l5-swagger:generate
```

## Quick Start

### Prerequisites
- PHP 8.3+ (with `openssl`, `pdo`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `curl`, `fileinfo`, `gd`)
- Composer 2+
- MySQL 8+ or SQLite
- Node.js 20+ & npm

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/NHTK412/Clothes_Shop_Web.git
cd Clothes_Shop_Web

# 2. Install dependencies
composer install
npm install

# 3. Configure environment
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Configure database & admin credentials in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=clothes_shop
DB_USERNAME=root
DB_PASSWORD=

FRONTEND_URL=http://localhost:5173

ADMIN_NAME=Administrator
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=change-this-password
ADMIN_PHONE=0900000000
```

Run migrations and seeders:

```bash
php artisan migrate --seed
```

### Running Locally

```bash
# Start Laravel server, queue listener, log viewer, and Vite
composer run dev

# In a separate terminal, run the task scheduler
php artisan schedule:work
```

- **Base API URL**: `http://localhost:8000/api`
- **Health Check**: `GET http://localhost:8000/up`

### Running with Docker (Recommended)

Spin up MySQL 8.4, the Laravel API, and the Scheduler in one command:

```bash
# Start with sample catalog data enabled (idempotent — never duplicates on restart)
MOCK_DATA=true docker compose up --build
```

- Set `MOCK_DATA=false` to boot with an empty catalog (admin account only).
- Even when `MOCK_DATA=true`, `MockDataSeeder` checks if products already exist in the database and skips re-seeding to prevent duplicate records.
- Default Docker demo accounts:
  - **Admin**: `admin@clothesshop.local` / `Admin@123456`
  - **Customer** (when `MOCK_DATA=true`): `customer@clothesshop.local` / `Customer@123456`

## Third-Party Configuration

<details>
<summary><strong>GHN Logistics, VNPAY, Cloudinary & Mail environment variables</strong></summary>

```env
# GHN Logistics
GHN_BASE_URL=https://dev-online-gateway.ghn.vn
GHN_TOKEN=
GHN_SHOP_ID=
GHN_WEBHOOK_TOKEN=replace-with-a-random-secret
GHN_VERIFY_SSL=true

# VNPAY Payment Gateway
VNPAY_PAYMENT_URL=https://sandbox.vnpayment.vn/paymentv2/vpcpay.html
VNPAY_TMN_CODE=
VNPAY_HASH_SECRET=
VNPAY_RETURN_URL=http://localhost:8000/api/vnpay/return

# Cloudinary
CLOUDINARY_CLOUD_NAME=
CLOUDINARY_API_KEY=
CLOUDINARY_API_SECRET=
CLOUDINARY_SECURE=true
```

GHN webhook endpoint: `POST /api/ghn/webhook/order-status` (accepts webhook token via `X-GHN-Webhook-Token`, `X-Webhook-Token`, `Authorization: Bearer`, or body `token`).

</details>

## Testing & Code Quality

Tests run against SQLite in-memory as configured in `phpunit.xml`:

```bash
# Run full test suite
composer test

# Run specific feature tests
php artisan test tests/Feature/OrderStatusWorkflowTest.php
php artisan test tests/Feature/ProductControllerTest.php

# Format code with Laravel Pint
./vendor/bin/pint
```

## Project Structure

```text
app/
├── Console/Commands/       # Scheduled Artisan commands (promotions:sync, app:sync-order)
├── Enums/                  # Domain enums (OrderStatus, PaymentStatus, etc.)
├── Http/
│   ├── Controllers/        # REST controllers with OpenAPI 3 attributes
│   ├── Middleware/         # Role-based access control (EnsureUserIsAdmin)
│   ├── Requests/           # FormRequest validation classes
│   └── Services/           # Business logic (Order, Auth, GHN, VNPAY)
└── Models/                 # Eloquent models & relationships
database/                   # Factories, migrations, and seeders
routes/                     # api.php, console.php, web.php
storage/api-docs/           # Generated OpenAPI JSON/YAML specs
tests/                      # Feature and unit test suites
```

## Security Notes

- Server-side Firebase ID token verification for OAuth2 login (`FIREBASE_API_KEY`) prevents client email/UID spoofing.
- Rate limiting (`throttle:15,1`) is enforced on `/api/auth/*` endpoints to mitigate brute-force attacks.
- Upload validation enforces image MIME types (`jpg`, `jpeg`, `png`, `webp`) and a 2 MB size cap (`max:2048`).
- Production error handling suppresses internal 500 exception messages when `APP_DEBUG=false`.
- Never commit `.env` or expose JWT, VNPAY, GHN, or Cloudinary secrets; always use HTTPS for webhooks and callbacks in production.

## License

Distributed under the [MIT License](LICENSE).
