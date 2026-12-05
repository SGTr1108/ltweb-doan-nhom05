# LTW01 — Test Plan V2

Trạng thái: kế hoạch, chưa chạy nghiệp vụ. 326 ca thiết kế theo nhóm (26 auth/address, 40 catalog, 48 cart/coupon, 60 order/stock, 40 delivery, 64 payment/refund, 48 review/contact); DBX01–30 là kiểm tra chéo, không cộng thành số ca đã chạy. Danh mục chi tiết lấy từ schema/phụ lục nguồn; không tuyên bố coverage 100%.

## Quy trình
Unit test AAA, cô lập logic tiền/phí/state; Feature test HTTP + policy/validation/DB; Integration test MariaDB thật riêng, hai connection/process cho race; sandbox thật cho payment; browser test responsive/no-JS. Test đúng, sai, biên; mỗi test tên rõ; ghi expected/actual/pass/fail, commit, môi trường; sửa và chạy hồi quy. Không dùng SQLite thay bằng chứng CHECK/lock MariaDB. Không chạy destructive test trên production.

| Nhóm | Chủ trì | Gate |
|---|---|---|
| Auth/address | Trâm | role, active, IDOR, default address race, hash |
| Catalog | Lũy/Sang | search dấu/hoa, filters, sort/page, upload, inactive, FK |
| Cart/coupon | Linh | merge replay, min/cap, 2 loại, reservation race |
| Order/stock | Linh | multi-line rollback, oversell, idempotency, state, physical return |
| Delivery | Trâm | pickup/KTX/outside, 10km, quote expiry, timeout, ownership |
| Payment/refund | Lũy | sandbox signature, amount, replay, late/double success, cap, timeout |
| Review/contact | Trâm | completed evidence, owner/product, duplicate race, AVG/COUNT, guest contact |
| Admin/deploy | Sang | CRUD, 1062/1451, PRG, stats, HTTPS, production smoke |

## Kiểm tra chéo DBX (từ 5.2.6.11)
- Đề xuất bổ sung danh mục kiểm tra chéo DBX01–DBX30.
- DBX01 – Tạo Database trống và chạy toàn bộ Migration
- DBX02 – Rollback toàn bộ Migration nghiệp vụ
- DBX03 – Migrate lại sau rollback
- DBX04 – Chạy Seeder tích hợp
- DBX05 – Kiểm tra CHECK trên MariaDB
- DBX06 – Kiểm tra Generated Column
- DBX07 – Xóa địa chỉ đã dùng trong đơn
- DBX08 – Xóa sản phẩm có lịch sử đơn
- DBX09 – Xóa giỏ hàng
- DBX10 – Đánh giá bằng chứng khác sản phẩm
- DBX11 – Đánh giá bằng chứng khác Customer
- DBX12 – Hai địa chỉ mặc định cùng Customer
- DBX13 – Tạo đơn lỗi khi trừ kho
- DBX14 – Tạo đơn lỗi khi sử dụng mã
- DBX15 – Hai Customer tranh tồn kho
- DBX16 – Hai Customer tranh lượt mã cuối
- DBX17 – Hai request cùng Idempotency Key
- DBX18 – Replay hợp nhất giỏ Guest
- DBX19 – Đơn hàng 0 đồng
- DBX20 – IPN lặp
- DBX21 – Hai giao dịch thực thu cùng đơn
- DBX22 – Thành công muộn sau hủy
- DBX23 – Hai yêu cầu hoàn tiền đồng thời
- DBX24 – Hoàn tiền timeout
- DBX25 – Hủy đơn trước xuất hàng
- DBX26 – Hủy đơn đã xuất giao
- DBX27 – Replay xác nhận trả hàng
- DBX28 – Đổi giá sản phẩm hoặc cấu hình giao hàng
- DBX29 – Sửa đánh giá
- DBX30 – Thống kê doanh thu theo ngày

## Gate chất lượng và bảo mật
360/390/768/1024/1440, không cuộn ngang trang; W3C 0 lỗi HTML; Lighthouse Accessibility >=90 ở ba trang chính (đề xuất home/catalog/checkout); lưu report thực. Keyboard/focus/label/contrast/alt, no-JS core, >=2 Fetch JSON. CSRF, XSS escape, SQL binding, IDOR, session fixation, role/status, rate limit, safe upload, headers/CSP, debug false, không secrets. Dashboard 4 chỉ số và chart theo ngày VN. Kiểm tra 17 API đúng status và JSON; test gateway riêng. Seed >=30 sản phẩm thực tế (kế hoạch 45), không tạo bằng chứng thanh toán giả.

## Lệnh dự kiến
```powershell
php artisan test
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
vendor\bin\pint --test
npm run build
php artisan route:list
```
Chỉ chạy migration rollback/fresh trên DB test xác nhận tên trước. Test concurrency không bọc toàn bộ trong một transaction test chung. Lưu log đã che secrets. Mẫu: ID | FR/BR/IC | setup | action | expected | actual | status | commit | evidence | owner. Exit gate: mọi yêu cầu bắt buộc pass, lỗi nghiêm trọng =0, PR review, regression pass; blocker ghi rõ và không đánh dấu nghiệm thu.
