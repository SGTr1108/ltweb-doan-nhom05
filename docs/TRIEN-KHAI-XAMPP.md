# Hướng dẫn chạy & triển khai dự án bằng XAMPP (Nhóm 05 – LTW01)

Tài liệu này phục vụ phần **điều phối triển khai website** cho nhóm trên môi trường **XAMPP (Apache + MySQL/MariaDB + PHP 8.2+)**.

## 1. Chuẩn bị mã nguồn trong XAMPP

1. Đặt thư mục dự án tại `htdocs` của XAMPP (ví dụ `D:\xampp\htdocs\ltweb-doan-nhom05` hoặc `C:\xampp\htdocs\ltweb-doan-nhom05`).
2. Mở terminal tại thư mục dự án và chạy:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

## 2. Cấu hình kết nối MySQL (XAMPP)

1. Mở **XAMPP Control Panel**, khởi động **Apache** và **MySQL**.
2. Mở **phpMyAdmin** (`http://localhost/phpmyadmin`) và tạo CSDL trống tên `ltweb_nhom05` với collation `utf8mb4_unicode_ci` (hoặc chạy SQL: `CREATE DATABASE ltweb_nhom05 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`).
3. Cập nhật khối `DB_*` trong tệp `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ltweb_nhom05
DB_USERNAME=root
DB_PASSWORD=
```

4. Tạo bảng và dữ liệu mẫu:

```powershell
php artisan migrate --seed
```

## 3. Cấu hình Apache Document Root trỏ vào `public/` (Khuyến nghị)

Không nên truy cập trực tiếp thư mục gốc dự án qua web để tránh lộ tệp `.env` hoặc `storage/`.

Mở `xampp\apache\conf\extra\httpd-vhosts.conf` và thêm (đổi ổ đĩa `D:` nếu XAMPP nằm ở `C:`):

```apache
<VirtualHost *:80>
    ServerName ltw01.local
    DocumentRoot "D:/xampp/htdocs/ltweb-doan-nhom05/public"
    <Directory "D:/xampp/htdocs/ltweb-doan-nhom05/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Thêm dòng sau vào `C:\Windows\System32\drivers\etc\hosts`:

```text
127.0.0.1 ltw01.local
```

Khởi động lại Apache và truy cập: `http://ltw01.local/`

> Nếu chạy nhanh không cấu hình VirtualHost, có thể dùng `php artisan serve --host=127.0.0.1 --port=8000` và truy cập `http://127.0.0.1:8000/`.

## 4. Tài khoản thử nghiệm (sau `migrate --seed`)

| Vai trò | Email | Mật khẩu | Ghi chú |
|---|---|---|---|
| Quản trị (`admin`) | `admin@ltw01.vn` | `matkhau123` | Truy cập `/admin` |
| Sinh viên (`customer`) | `sinhvien@ltw01.vn` | `matkhau123` | Bị chặn 403 nếu vào `/admin` |

## 5. Checklist trước khi hợp nhất nhánh (`main`)

- Chạy kiểm thử tự động: `php artisan test`
- Kiểm tra không commit `.env`, `vendor/`, `database/*.sqlite`
- Kiểm tra đường dẫn ảnh sản phẩm lưu trong `public/uploads/products/` (không phụ thuộc symlink Windows)
