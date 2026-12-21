<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/logo-dark.svg" />
    <source media="(prefers-color-scheme: light)" srcset="docs/logo.svg" />
    <img src="docs/logo.svg" alt="Clothes Shop" width="76" />
  </picture>
</p>

<h3 align="center">Clothes Shop API</h3>

<p align="center">
  Backend API cho hệ thống bán quần áo đa biến thể, thanh toán VNPAY và giao vận GHN.
  <br />
  <a href="https://github.com/NHTK412/Clothes_Shop_Web_FE">Frontend Repository &raquo;</a>
</p>

<p align="center">
  <a href="#cai-dat-nhanh">Cài đặt</a> &middot;
  <a href="#cong-nghe">Công nghệ</a> &middot;
  <a href="#quy-uoc-nghiep-vu">Nghiệp vụ</a> &middot;
  <a href="#cau-truc-ma-nguon">Cấu trúc</a> &middot;
  <a href="#kiem-thu">Kiểm thử</a> &middot;
  <a href="README.md">English</a>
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

## Giới thiệu

REST API phục vụ cho [Clothes Shop](https://github.com/NHTK412/Clothes_Shop_Web_FE). Xử lý sản phẩm đa biến thể, lọc theo thuộc tính, giỏ hàng, voucher, khuyến mãi theo lịch, xuất/nhập kho, thanh toán COD/VNPAY, webhook trạng thái giao hàng GHN và đánh giá sau khi hoàn thành đơn.

## Công nghệ

- [Laravel 13](https://laravel.com) – HTTP API, validation, queue và scheduler
- [MySQL 8](https://www.mysql.com) / SQLite – cơ sở dữ liệu quan hệ (SQLite in-memory cho test)
- [jwt-auth](https://github.com/PHP-Open-Source-Saver/jwt-auth) – xác thực Bearer JWT + kiểm tra Firebase `id_token` cho Google OAuth2
- [VNPAY](https://sandbox.vnpayment.vn) – ký URL thanh toán và xác thực callback
- [GHN](https://api.ghn.vn) – tra cứu địa chỉ, tính phí vận chuyển và nhận webhook cập nhật đơn
- [Cloudinary](https://cloudinary.com) – lưu trữ ảnh sản phẩm
- [L5-Swagger](https://github.com/DarkaOnLine/L5-Swagger) – tài liệu OpenAPI 3 tại `/swagger`

## Cài đặt nhanh

### Chạy bằng Docker

Khởi chạy đồng thời MySQL 8.4, API server và Laravel scheduler:

```bash
MOCK_DATA=true docker compose up --build
```

- API: `http://localhost:8000/api`
- Swagger UI: `http://localhost:8000/swagger`
- Health check: `GET http://localhost:8000/up`

Khi `MOCK_DATA=true`, `MockDataSeeder` tự nạp 5 danh mục, 10 sản phẩm, 36 biến thể, 2 voucher, 1 khuyến mãi và tài khoản khách mẫu (`customer@clothesshop.local` / `Customer@123456`). Seeder có cơ chế chống nạp trùng — nếu bảng `products` đã có dữ liệu thì tự động bỏ qua khi restart container.

Tài khoản Admin mặc định trên Docker: `admin@clothesshop.local` / `Admin@123456`.

### Chạy trực tiếp trên máy

Yêu cầu PHP 8.4+ (`pdo_mysql`, `pdo_sqlite`, `gd`, `mbstring`, `fileinfo`), Composer 2 và Node.js 20+.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
```

Khởi động server và scheduler:

```bash
composer run dev
php artisan schedule:work
```

### Biến môi trường đáng chú ý

Xem đầy đủ tại `.env.example`. Các dịch vụ ngoài không bắt buộc khi chạy duyệt sản phẩm local nhưng cần có nếu gọi đúng endpoint liên quan:

- `FRONTEND_URL` – URL điều hướng cho luồng đặt lại mật khẩu
- `FIREBASE_API_KEY` – bắt buộc để xác thực `id_token` ở `POST /api/auth/oauth2`
- `GHN_TOKEN`, `GHN_SHOP_ID`, `GHN_WEBHOOK_TOKEN` – tích hợp GHN và `POST /api/ghn/webhook/order-status`
- `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`, `VNPAY_RETURN_URL` – ký và xác thực giao dịch VNPAY
- `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET` – `POST /api/upload` (tối đa 2 MB, hỗ trợ `jpg/jpeg/png/webp`)

## Quy ước nghiệp vụ

### Cách tính giá sau giảm

`discount_price` lưu **số tiền được giảm**, không phải giá bán cuối cùng:

```text
final_price = price - COALESCE(discount_price, 0)
```

Mọi API lọc khoảng giá và sắp xếp theo giá đều tính trên `final_price` của từng biến thể.

### Luồng trạng thái đơn hàng & thanh toán

```text
COD:    CONFIRMED (UNPAID) ──► SHIPPING ──► COMPLETED (PAID) | RETURNED
VNPAY:  PENDING_PAYMENT (UNPAID) ──► CONFIRMED (PAID) ──► SHIPPING ──► COMPLETED | RETURNED
```

- Khách hàng chỉ được hủy đơn khi trạng thái là `PENDING_PAYMENT` hoặc `CONFIRMED`.
- Hủy đơn VNPAY đã thanh toán sẽ tạo `RefundRequest`; trạng thái payment chỉ chuyển `REFUNDED` sau khi hoàn tiền xong.
- Scheduler chạy mỗi phút cho `promotions:sync` (đồng bộ giá/chương trình khuyến mãi) và `app:sync-order` (tự hủy đơn VNPAY quá hạn thanh toán).
- Nhóm route `/api/auth/*` giới hạn tốc độ ở mức `15 req/phút`.

## Cấu trúc mã nguồn

| Đường dẫn | Nội dung |
| --- | --- |
| `app/Console/Commands` | Các lệnh chạy định kỳ (`promotions:sync`, `app:sync-order`) |
| `app/Enums` | Enum trạng thái đơn hàng và thanh toán |
| `app/Http/Controllers` | REST controller kèm OpenAPI 3 attributes |
| `app/Http/Middleware` | Middleware phân quyền quản trị (`EnsureUserIsAdmin`) |
| `app/Http/Requests` | FormRequest kiểm tra dữ liệu đầu vào |
| `app/Http/Services` | Nghiệp vụ Auth, Cart, Order, Promotion, Voucher, VNPAY |
| `app/Models` | Eloquent models và quan hệ bảng |
| `database/seeders` | `AdminUserSeeder` và `MockDataSeeder` chống nạp trùng |
| `routes/api.php` | Phân nhóm route công khai, khách hàng (`auth:api`) và admin (`auth:api`, `admin`) |
| `tests/Feature` | Feature tests cho đơn hàng, sản phẩm, khuyến mãi, voucher và seeder |

## Tài liệu API (Swagger)

| Tổng quan Swagger UI | Chi tiết Endpoint & Schema |
| :---: | :---: |
| <img src="docs/screenshots/swagger-overview.png" alt="Tổng quan Swagger UI" width="100%" /> | <img src="docs/screenshots/swagger-endpoint.png" alt="Chi tiết Endpoint Swagger" width="100%" /> |

## Kiểm thử

Test chạy trên SQLite in-memory theo cấu hình trong `phpunit.xml`:

```bash
composer test
./vendor/bin/pint --test
```

Cập nhật lại file OpenAPI sau khi sửa annotation trong controller:

```bash
php artisan l5-swagger:generate
```

## Giấy phép

[MIT](LICENSE)
