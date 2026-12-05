# LTW01 — Biên bản kiểm tra môi trường

Nguồn: Terminal 05/12/2026 (092745, 094126, 095205) và kết quả bước 5.1. Đây là ghi nhận lịch sử, không phải lần chạy mới.

| Hạng mục | Kết quả ghi nhận | Trạng thái |
|---|---|---|
| Repository | D:\xampp\htdocs\ltweb-doan-nhom05; SGTr1108/ltweb-doan-nhom05 | Đã kiểm tra |
| Baseline | b6f9e34, Laravel PR2 merged | Đã kiểm tra |
| Git | 2.55 | Đã kiểm tra |
| PHP | 8.2.12 | Đã kiểm tra |
| Composer | 2.11.2 | Đã kiểm tra |
| Laravel | 12.74.0 | Đã kiểm tra |
| MariaDB | 10.4.32 | Đã kiểm tra phiên bản/kết nối sau restart |
| Node/npm | 26.13.1 / 11.20.0 | Đã kiểm tra phiên bản |
| SQLite | migration mặc định Ran; 2 tests pass, 2 assertions | Chỉ smoke test framework |
| HTTP | / và /up trả 200 | Smoke test lịch sử |
| Vite | scaffold mặc định Tailwind; chưa npm install/build Bootstrap | Chưa kiểm chứng |
| Storage | chưa storage:link | Chờ 5.9 |
| DB nghiệp vụ | chưa tạo/kết nối Laravel MariaDB | Chờ 5.4 |

## Sự cố XAMPP
MySQL lỗi 2002/10061; log InnoDB OS error 5, không xóa được ibtmp1. Khởi động lại XAMPP quyền admin đã khôi phục kết nối TCP 3306 và truy vấn phiên bản. Chưa xác định triệt để nguyên nhân quyền/khóa file. Không xóa data directory hoặc ibtmp1 khi server đang chạy. Nếu tái phát: kiểm tra service/process, quyền thư mục, log và backup trước sửa.

## Gate kiểm tra lại 5.3–5.4
```powershell
git status --short
php -v
composer --version
php artisan --version
php artisan about
php -m
node -v
npm -v
Test-NetConnection localhost -Port 3306
php artisan migrate:status
php artisan test
```
Không chia sẻ .env hoặc APP_KEY. Kiểm tra pdo_mysql, mbstring, openssl, fileinfo, curl, intl nếu cần; kiểm tra collation tiếng Việt, CHECK/generated column, timezone, SQL mode trên DB test. Cấu hình DB riêng, user quyền tối thiểu; không migrate:fresh DB thật. Chỉ ghi PASS khi có output. npm ci/build sau khi lockfile được thống nhất. Lưu phiên bản, commit, ngày, output đã che secrets.
