# LTW01 · Student Bookstore · Nhóm 05

Website bán sách và văn phòng phẩm cho sinh viên. Laravel 12, PHP 8.2+, MariaDB, Blade, Bootstrap 5.3, Vite và Chart.js.

**Địa chỉ triển khai dự kiến** [studentbookstore.alwaysdata.net](https://studentbookstore.alwaysdata.net). Kiểm tra trạng thái nghiệm thu HTTPS trong PR phát hành. Nhận tài khoản khách hàng và quản trị viên từ trưởng nhóm qua kênh riêng.

## Cài đặt local

Cần Composer 2, Node.js phù hợp với Vite, npm, PDO MySQL và SQLite. Từ thư mục dự án mới, chạy bằng PowerShell.

```powershell
composer install
npm.cmd ci
if (!(Test-Path .env)) { Copy-Item .env.example .env }
```

Đặt APP_ENV=local, APP_URL=http://127.0.0.1:8001 và DB_CONNECTION=mysql. Điền DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD của **database local mới, trống**, dùng utf8mb4_unicode_ci. Bỏ DB_URL và DB_SOCKET nếu không dùng. Chỉ chạy `php artisan key:generate` khi APP_KEY còn trống. Kiểm tra đúng database trước khi chạy các lệnh sau.

```powershell
php artisan migrate
php artisan db:seed
php artisan storage:link
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8001
```

Seeder tài khoản mẫu chỉ dùng tại local và testing. Không đưa tài khoản mẫu local lên hosting. Production cần khóa riêng, APP_DEBUG=false, HTTPS và document root trỏ tới `public/`.

## Chức năng

| Chức năng | URL |
|---|---|
| Trang chủ, catalog và chi tiết | `/`, `/san-pham`, `/san-pham/{slug}` |
| Đăng ký, đăng nhập, hồ sơ | `/dang-ky`, `/dang-nhap`, `/tai-khoan` |
| Giỏ hàng, coupon, checkout COD | `/gio-hang`, `/dat-hang` |
| Lịch sử và chi tiết đơn | `/don-hang`, `/don-hang/{ma}` |
| Quản trị, sản phẩm, đơn hàng | `/admin`, `/admin/san-pham`, `/admin/don-hang` |
| Biểu đồ doanh thu | `/admin/thong-ke/doanh-thu` |
| API sản phẩm và giỏ hàng | `/api/v1/san-pham`, `/api/v1/gio-hang` · [api.http](api.http) |

## Kiểm thử

Chạy trong môi trường testing cô lập, SQLite trong bộ nhớ, không cache cấu hình và không bật các cờ MariaDB. Dừng nếu kiểm tra an toàn thất bại.

```powershell
$env:APP_ENV='testing'
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE=':memory:'
$env:DB_URL=''
php vendor/bin/phpunit --filter IntegrationSafetyTest
if ($LASTEXITCODE) { throw 'Kiểm tra cách ly thất bại' }
php vendor/bin/phpunit
node --test tests/admin.test.mjs tests/cart.test.mjs tests/customer.test.mjs
```

Các nhóm MariaDB cần database test riêng và xác minh máy chủ trước khi bật. Xem [hướng dẫn kiểm thử](docs/testing/05-catalog-payment-qa.md).

## Giới hạn

- MoMo Sandbox dùng captureWallet. Mặc định tắt ngoài testing. Chỉ bật MOMO_ENABLED=true sau khi cấu hình merchant Sandbox và callback HTTPS tại `/thanh-toan/momo/return` và `/thanh-toan/momo/ipn`. Chưa nghiệm thu giao dịch Sandbox thực tế. COD hoạt động độc lập.
- Sản phẩm thiếu ảnh dùng placeholder. Các tác vụ nền cần worker và scheduler trên hosting.
- [Phân công và tài liệu trước phát hành](https://github.com/SGTr1108/ltweb-doan-nhom05/blob/93a28ef2bea4fa37e2db32e4a5cf33ef8e8d7917/README.md).
