# LTW01 — Kiến trúc Laravel V2

Trạng thái: quy chuẩn triển khai đề xuất từ thiết kế đã thống nhất; chưa phải mã nguồn đã chạy. Nguồn: 01-sitemap.md, 02-wireframes.md, 03-erd.md, 04-database-schema.md, 06-task-assignment.md. Phần thân schema ưu tiên hơn phụ lục lịch sử; không dùng cờ E18 duoc_chap_nhan.

## 1. Stack và nguyên tắc
Laravel 12, PHP 8.2, MariaDB 10.4.32/InnoDB, Blade, Bootstrap 5.3, Bootstrap Icons, Be Vietnam Pro, Vite, Fetch JSON, Chart.js. UTC lưu trữ, Asia/Ho_Chi_Minh hiển thị, VND nguyên. Không thêm framework SPA. Guest dùng session, Customer và Admin dùng session auth. Không tạo tài khoản admin qua đăng ký công khai.

```mermaid
flowchart TD
 A[Browser Blade / Fetch] --> B[Routes + Middleware]
 B --> C[Controller + FormRequest + Policy]
 C --> D[Service]
 D --> E[Eloquent Model]
 E --> F[(MariaDB)]
 D --> G[Gateway adapter]
 G --> H[MoMo / Routing API]
 D --> I[Jobs / Scheduler]
 C --> J[Blade / JSON Resource]
```
Controller mỏng, không SQL trong Blade; Service chịu nghiệp vụ và transaction, Model khai báo bảng/quan hệ/cast; FormRequest xác thực đầu vào, Policy kiểm tra sở hữu, Resource chỉ trả trường công khai. Không gọi HTTP bên ngoài trong transaction giữ khóa. Không dùng float tính tiền; kiểm tra tràn số trước phép nhân.

## 2. Cấu trúc thư mục dự kiến
```text
app/
  Enums/
  Exceptions/
  Http/Controllers/{Auth,Admin,Api}/
  Http/Middleware/
  Http/Requests/
  Http/Resources/
  Models/
  Policies/
  Services/
  Jobs/
  Console/Commands/
  Providers/
config/bookstore.php
config/services.php
routes/web.php
routes/api.php
routes/console.php
routes/modules/{auth,account,catalog,cart,orders,payment,reviews,delivery,admin}.php
resources/views/{layouts,components,auth,catalog,cart,checkout,orders,account,payment,admin,errors}/
resources/css/app.css
resources/js/app.js
storage/app/public/products/
database/{migrations,seeders,factories}/
tests/{Unit,Feature,Integration}/
```
Tên class PascalCase tiếng Việt không dấu (User giữ Laravel), method camelCase, bảng/cột snake_case, URL kebab-case, route name dot notation. PSR-12/Pint. Khai báo $table rõ ràng, không mass assign role/status/giá/tổng tiền/stock. E06 pivot khóa ghép, không giả định id; E17 singleton id=1; E14/E15 append-only. Không tự tạo bảng nghiệp vụ thứ 22.

## 3. Phân quyền và sở hữu mã
| Thành viên | Module chính | Entity chủ trì |
|---|---|---|
| Lũy | Catalog, tìm kiếm, MoMo/refund, tích hợp | E03–06,E18–19 |
| Linh | Cart, coupon, order, stock | E07–15 |
| Trâm | Auth, address, delivery, review, contact | E01–02,E16–17,E20–21 |
| Sang | Admin CRUD, thống kê, seed, hosting | Điều phối seed và quản trị dữ liệu qua service chủ sở hữu |

Phân công trên là phạm vi module; quyền sở hữu từng entity theo bảng schema/phân công chính thức nếu khác. Linh điều phối migration; Lũy điều phối composer/package lock, routes tổng, config, layout, README, api.http; Sang điều phối DatabaseSeeder. Thay đổi schema/enum/contract phải có review bên cung cấp và bên gọi. Không ghi đè nhánh cũ của thành viên. Mỗi feature/fix branch có commit cá nhân và PR; main chỉ nhận sau review/test.

## 4. Shared Foundation
| Bước | Đầu ra / gate |
|---|---|
| 5.3 | Branch foundation, kiểm tra Laravel hiện có, không tạo lại project |
| 5.4 | DB riêng local/test, .env không commit, xác minh kết nối và collation tiếng Việt |
| 5.5 | PHP backed enums và config; đối chiếu CHECK, default, giới hạn tiền |
| 5.6 | Migration 21 bảng theo dependency, FK vòng thêm sau; rollback/remigrate trên DB test |
| 5.7 | Model, relation, cast, policy skeleton; kiểm tra FK và pivot |
| 5.8 | Seed nhất quán 45 sản phẩm, 5 danh mục, 10 học phần, 30 liên kết, 1 admin, 5 customer, 10 địa chỉ, 3 KTX, 1 config, 6 coupon, 20 đơn, 15 review, 5 liên hệ; không giả chứng cứ MoMo |
| 5.9 | Vite build, Bootstrap, layout, component, error pages |
| 5.10 | Auth, active/role middleware, ownership, CSRF, merge cart |
| 5.11 | Route registry, contract, test nền tảng, api.http |
| 5.12 | PR merge, fresh clone, README setup, hash bàn giao, phân công song song |

## 5. Frame và Design System
WF01 customer: skip link, header/logo/search/account/cart, nav, flash, breadcrumb tùy trang, main, footer. WF16 admin: topbar, sidebar/offcanvas, breadcrumb, flash, main. Layout dự kiến layouts/customer.blade.php và layouts/admin.blade.php, @yield('content'), @stack('scripts'), @vite tại layout. Không lặp header/sidebar trong view riêng. Logout POST + CSRF. Error pages độc lập, không phụ thuộc truy vấn DB.

Primary #5D4037; Secondary #92704F; Accent #D4A373; Background #F7F2E9; Surface #FFFFFF; Text #30251F. Chữ tối trên accent; font 16px, heading 28–32/20–24px, radius 8–12px, spacing 4/8/16/24/32px, touch target 44px, container max 1320px, ảnh 3:4 contain. Grid 2 cột ở 360/390, 3 ở 768, 4 ở 1024/1440; checkout 1 cột mobile, 2 khi đủ; sidebar offcanvas dưới 992px. Không cuộn ngang toàn trang; table scroll cục bộ. Label, alt, focus visible, keyboard, aria-live, lỗi gắn field, contrast 4.5:1/3:1, reduced motion.

### Component registry (tên đề xuất, đối chiếu khi triển khai)

| ID | Component | Blade path dự kiến |
|---|---|---|
| CP01 | Header | components/header.blade.php |
| CP02 | Footer | components/footer.blade.php |
| CP03 | SearchBar | components/search-bar.blade.php |
| CP04 | Navigation | components/navigation.blade.php |
| CP05 | Breadcrumb | components/breadcrumb.blade.php |
| CP06 | Flash | components/flash.blade.php |
| CP07 | Button | components/button.blade.php |
| CP08 | FormField | components/form-field.blade.php |
| CP09 | ValidationError | components/validation-error.blade.php |
| CP10 | ProductCard | components/product-card.blade.php |
| CP11 | ProductGrid | components/product-grid.blade.php |
| CP12 | FilterPanel | components/filter-panel.blade.php |
| CP13 | Pagination | components/pagination.blade.php |
| CP14 | QuantityInput | components/quantity-input.blade.php |
| CP15 | CartLine | components/cart-line.blade.php |
| CP16 | PriceSummary | components/price-summary.blade.php |
| CP17 | CouponForm | components/coupon-form.blade.php |
| CP18 | DeliveryForm | components/delivery-form.blade.php |
| CP19 | PaymentSelector | components/payment-selector.blade.php |
| CP20 | StatusBadge | components/status-badge.blade.php |
| CP21 | EmptyState | components/empty-state.blade.php |
| CP22 | LoadingState | components/loading-state.blade.php |
| CP23 | ErrorState | components/error-state.blade.php |
| CP24 | ConfirmDialog | components/confirm-dialog.blade.php |
| CP25 | AdminSidebar | components/admin-sidebar.blade.php |
| CP26 | AdminTopbar | components/admin-topbar.blade.php |
| CP27 | DataTable | components/data-table.blade.php |
| CP28 | MetricCard | components/metric-card.blade.php |
| CP29 | Chart | components/chart.blade.php |
| CP30 | OrderTimeline | components/order-timeline.blade.php |

Component nhận props rõ ràng, không query DB; dùng slot cho nội dung; escape mặc định. Form có label/error/old input; nút loading không thay thế idempotency. Lũy điều phối registry, từng module cung cấp component chuyên biệt; không coi danh sách CP tái dựng là phân công mới.

## 6. Route và bảo mật
Sitemap là nguồn URL: PG09 GET /dat-hang; PG11 GET /thanh-toan/ket-qua, không tự thêm mã vào path. 17 endpoint theo sitemap. Session same-origin, CSRF cho mutation, ngoại lệ chính xác POST /thanh-toan/momo/ipn với xác minh chữ ký; không miễn api/*. Cách đăng ký route API session trong Laravel 12 phải kiểm thử middleware thực tế. API token cho api.http chưa chốt; không tự thêm Sanctum. Guest chỉ public/cart session/contact; customer chỉ dữ liệu mình; admin quản trị, không mua hàng bằng vai trò admin. Return URL không xác nhận thanh toán. Rate limit login/contact/review/payment; PRG + flash cho form; no-JS cho chức năng chính. HTTP 401/403/404/409/422/429 đúng ngữ nghĩa, không lộ SQL/secrets. Upload JPEG/PNG/WebP tối đa 2MB, tên ngẫu nhiên, kiểm tra MIME, không SVG/PHP, xóa ảnh cũ sau commit.

## 7. Nghiệp vụ xuyên module
Xem 06-integration-contracts.md. Lock theo thứ tự thống nhất: user, địa chỉ/config/giao hàng, cart, order hiện có, product ID tăng dần, coupon ID tăng dần, reservation, transaction, refund, child/log; nếu luồng cần khóa khác phải review call graph trước khi code. Stock giảm và log cùng transaction; coupon giữ chỗ và chuyển trạng thái nguyên tử; hoàn tồn đúng một lần, đơn đã giao vận chuyển phải xác nhận trả hàng thực tế. E12 giữ pointer giao dịch được chấp nhận; E18 không có cờ trùng. Refund cap tính cả yêu cầu đang xử lý/chưa rõ. Đơn tổng 0 không gọi MoMo. Revenue chỉ đơn hoàn tất + đã thanh toán hoặc zero, theo ngày hoàn tất giờ VN, gồm phí giao; dashboard 4 chỉ số doanh thu, đơn hoàn tất, đơn chờ, tồn thấp; tồn thấp <=5.

## 8. Kiểm thử và vận hành
Unit AAA cho tính tiền/state/validation; Feature cho auth, ownership, API, PRG; Integration MariaDB thật cho FK/CHECK/generated/lock/rollback/concurrency. Không tuyên bố pass khi chưa chạy. Scheduler kiểm tra hết hạn, đối soát, xử lý hoàn tiền; queue DB, cron mỗi phút và worker cần xác minh hosting. HTTPS công khai, APP_DEBUG=false, cookie secure/HttpOnly/SameSite, CSP/headers, least privilege DB, backup trước migration, không migrate:fresh production. W3C 0 lỗi, Lighthouse Accessibility >=90 trên 3 trang chính, responsive 360px, ít nhất 2 Fetch JSON, no-JS fallback. Mỗi PR kèm mã task, FR/BR, test thực tế, ảnh nếu UI, migration/rollback nếu DB.

## 9. Điểm chưa khóa
Schema CHECK/enum/default và nguồn E01–06 cần đối chiếu trước migration; collation đ/d, MoMo create/query/refund, routing, hosting worker, merge replay bền vững, API auth test, route/controller/component trace còn mở. Không coi phụ lục schema lịch sử là quyết định mới. Tên path/class và cách chia module ở đây là đề xuất triển khai, không xác nhận tồn tại trong repository.
