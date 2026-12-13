# GI04B – Bàn giao tích hợp Cart và Order

Ngày 13/12/2026. Owner là Team Leader – Integration. Git HEAD `301eba0` là merge lịch sử. GI04C review các thay đổi sau merge để tạo checkpoint local.

## Vận hành và khôi phục

- IC01 phụ thuộc migration D09 trước khi bật tính năng. Không triển khai trong checkpoint này. Không dọn marker theo TTL. Xem [schema](../design/04-database-schema.md) và [IC01–IC10](../design/06-integration-contracts.md).
- GET /dat-hang tạo UUID. POST /dat-hang/xac-nhan tạo báo phí và bản xác nhận. Session giữ tối đa 10 preview của Customer, loại preview hết hạn khi tạo preview mới. Phải xác nhận lại nếu mất session khi chưa tạo đơn.
- POST /dat-hang yêu cầu chủ tài khoản đăng nhập. Server đối chiếu intent, phiên bản dòng giỏ, giá, mã, cấu hình và thời hạn. Không dùng số tiền từ trình duyệt. Mỗi lần tạo đơn mới khiến những preview cũ của tài khoản phải xác nhận lại.
- Sau commit, có thể gửi lại yêu cầu gốc gồm UUID, dữ liệu và trường confirmation kể cả khi mất session, sau khi xác thực lại và có CSRF hợp lệ. E12.request_hash ràng buộc nội dung với Customer. Không cần báo phí mới để trả đơn đã tạo. Nếu mất cả bản xác nhận, tra cứu PG12/PG13 theo tài khoản. Không tạo lại đơn chỉ để thanh toán.
- BR66 ghi “Chỉ xóa dòng giỏ đã đặt sau commit”. UC32 đặt commit ở bước 8, xóa dòng ở bước 9. Callback sau commit chỉ xóa E08 khớp giỏ, ID dòng, sản phẩm, số lượng và updated_at. Nếu gặp lỗi DB, giữ đơn, thông báo và cho phép replay bản xác nhận. Kiểm tra lại giỏ trước khi đặt tiếp. Không có worker dọn tự động.
- COD yêu cầu Admin xác nhận đủ tiền, E18 và E14 ghi trong cùng transaction hoàn tất. Đơn 0 đồng bỏ qua gateway. Với MoMo dùng lại API14 trên đơn đủ điều kiện. Không khởi tạo gateway trong transaction. Không tự giải phóng coupon khi nhận khoản thu bất thường.
- D10 hoàn lượt cùng hoàn tồn khi hủy trước xuất giao hoặc khi Admin xác nhận hàng thực tế đã trả. Đơn đã thu MoMo hủy hợp lệ lưu E19 trong transaction hủy. Luồng xử lý refund sử dụng cơ chế sau commit và đối soát hiện có.
- API03–08 giữ định dạng JSON. Các form HTML dùng route cart.* và CSRF. Module cart.js dùng fetchJson, giữ form fallback khi JavaScript không có. Không hạ CSP.

## Đối chiếu regression

Tại GI04B trước khi thêm test GI04C, các số trong cột cuối là dòng bắt đầu test của `tests/Feature/CartAndCheckoutTest.php` tại checkpoint này, trừ khi ghi rõ file khác. Không cộng các lần chạy targeted thành số liệu full suite.

| Phạm vi | Kịch bản đã kiểm tra | Evidence |
|---|---|---|
| IC01 | Login, Admin, disabled, rollback, cache trống, khác payload, khác Customer, guest cart mới, giới hạn tồn, restart container và lỗi dọn session | 126, 558, 629, 661, 825, 863, CartMergeRestartTest, IntegrationTramTest |
| Cart | Guest, Customer, ownership, số lượng, dòng lỗi, danh mục, form HTML, mã | 70, 172, 436, 527, 543, 770, 825 |
| IC02 | Pickup, KTX, ngoài KTX, ownership, thiếu tọa độ, 9999/10000/10001 mét, timeout, no-route, TTL, thay đổi cấu hình, giỏ và coupon | 214, 445, 476, 587, 742, 770, 863, IntegrationTramTest |
| BR66, FR48–49 | Rollback, đổi dòng, hai tab, mất session, replay trên giỏ mới, lỗi cleanup | 214, 702, 719, 842, 881 |
| IC03/04/10 | Payment init, retry, sai owner, hủy, hết hạn, sai amount, IPN lặp, đối soát, rollback, receipt bất thường | 379, 396, 409, 461, 510, 791, 904, MoMoPaymentTest, MoMoSettlementTest |
| IC05/06 | COD, zero, xuất giao, nhận tại quầy, return replay, stock adjustment, thiếu sản phẩm | 302, 416, 454, 489, 527, 611, 682, 742, 804, 904, tests/Feature/Admin |
| Coupon | Floor, cap, thứ tự, giới hạn, không âm, D02/D03/D10 | 172, 214, 302, 476, 682, 770, 791, CouponCalculatorTest, MoMoSettlementTest |
| IC07 | Đúng E13, sai chủ, sai sản phẩm, đã hủy, duplicate, sửa review | 416, 600, IntegrationTramTest |
| Frontend | 204, lỗi mạng, textContent, tránh gửi lặp, refresh lỗi, delivery, review | tests/cart.test.mjs và tests/customer.test.mjs |
| Foundation | Bảy binding, routes, isolation, CSRF, headers | 543, 923, IntegrationSafetyTest, SharedSecurityTest |

## Giới hạn nghiệm thu

F28 và F29 còn chờ InnoDB cô lập. Cần hai kết nối độc lập để kiểm tra merge đồng thời, tranh lượt cuối, tranh tồn cuối, IPN và expiry, điều chỉnh tồn và checkout, deadlock và retry. SQLite không chứng minh các thuộc tính này. Browser QA, provider định tuyến production và gateway thật nằm ngoài lần kiểm thử này. INFRA-F01 vẫn mở, cần kế hoạch sao lưu và khôi phục riêng.

## Kết quả chạy ngày 13/12/2026

Chỉ sử dụng SQLite :memory: theo guard GI03B_ISOLATE=1 với APP_ENV=testing, DB_URL rỗng, cache/session/mail array và queue sync. Kiểm tra IntegrationSafetyTest trước khi chạy các nhóm còn lại.

- `php vendor/bin/phpunit --no-progress --display-skipped` trả exit 0, 311 test, 290 đạt, 3687 assertion, 0 lỗi, 0 thất bại, 21 bỏ qua gồm 20 ProductSearchTest và 1 MoMoMariaDbTest.
- `node --test --test-isolation=none tests/cart.test.mjs tests/customer.test.mjs` trả exit 0, 6 đạt, 0 bỏ qua.
- `npm.cmd run build` gặp spawn EPERM trong sandbox, chạy lại theo cơ chế phê duyệt trả exit 0, 123 module.

## GI04C – Kiểm tra bổ sung

- BR66 và UC32 vẫn yêu cầu xóa sau commit. Khi sửa số lượng E08, service khóa giỏ và dòng. Nếu đồng hồ chưa sang giây mới, updated_at tiến thêm một giây so với phiên bản trước. Đây là phiên bản logic có thể đi trước đồng hồ khi sửa nhanh. Mọi luồng sửa số lượng phải dùng cơ chế này. Không dùng updated_at để tính thời hạn báo phí. Xóa là một câu DELETE có điều kiện, dòng xóa rồi thêm lại có ID mới.
- Test test_cleanup_preserves_same_second_quantity_round_trip_and_allows_new_order đã tái hiện mất dòng khi số lượng đổi 1 → 2 → 1 trong cùng giây. Sau sửa, replay giữ dòng đã đổi, lần xác nhận mới đặt được đơn kế tiếp. Nếu tiến trình dừng ngay sau commit, cần gửi lại yêu cầu gốc hoặc kiểm tra lịch sử và giỏ trước khi tạo intent mới. Một xác nhận hoàn toàn mới sau lỗi cleanup có thể mua lại các dòng còn sót.
- Test test_disabled_admin_snapshot_cannot_adjust_stock_or_receive_returns đã tái hiện điều chỉnh kho bằng model Admin cũ. IC06 và xác nhận nhận hàng trả đọc lại quyền dưới khóa User trước khi ghi.
- test_cart_warning_is_rendered_as_escaped_text kiểm tra HTML thực tế của Blade. test_web_route_declarations_are_unique_before_router_overwrites ghi nhận từng khai báo trước khi Laravel thay thế route trùng và kiểm tra action. IC10 kiểm tra cả cancelled và reconciliationRequired theo BR83.
- D09 giữ restrictOnDelete để bảo toàn bằng chứng. Chưa có quy trình xóa cứng Customer được duyệt. Migration MariaDB, tìm kiếm và thanh toán trên MariaDB, tranh chấp cùng session và InnoDB vẫn chờ môi trường riêng. Không suy ra khả năng chạy production từ SQLite hoặc DOM giả lập.

Trước commit GI04C, cùng các lệnh PHPUnit và Node ở trên trả exit 0. PHPUnit có 315 test, 294 đạt, 4047 assertion, 0 lỗi, 0 thất bại, 21 bỏ qua với cùng lý do MariaDB. Node đạt 6/6. Vite build 123 module trong thư mục tạm bên dưới storage/framework/testing, không ghi đè public/build.
