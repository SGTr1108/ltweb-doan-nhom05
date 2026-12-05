# 01. Sitemap LTW01 V2

Thiết kế đã duyệt về phạm vi; chưa phải route:list thực tế. Tên route/controller cụ thể dưới đây cần đối chiếu khi chốt kiến trúc. 48 màn hình logic, không phải 48 route hoặc Blade.

| PG | Trang | URL GET / HTTP | WF | Chủ trì | Quyền | Cha |
|---|---|---|---|---|---|---|
| PG01 | Trang chủ | `/` | WF01, WF02 | Lũy | Public | — |
| PG02 | Danh sách sản phẩm | `/san-pham` | WF03 | Lũy | Public | PG01 |
| PG03 | Chi tiết sản phẩm | `/san-pham/{slug}` | WF04 | Trâm | Public | PG02 |
| PG04 | Giỏ hàng | `/gio-hang` | WF07 | Linh | Guest/Customer | PG01 |
| PG05 | Đăng nhập | `/dang-nhap` | WF05 | Trâm | Guest | PG01 |
| PG06 | Đăng ký | `/dang-ky` | WF06 | Trâm | Guest | PG01 |
| PG07 | Giới thiệu | `/gioi-thieu` | WF15 | Trâm | Public | PG01 |
| PG08 | Liên hệ | `/lien-he` | WF15 | Trâm | Public; POST Guest/Customer | PG01 |
| PG09 | Checkout | `/dat-hang` | WF08 | Linh | Customer | PG04 |
| PG10 | Kết quả đặt hàng | `/dat-hang/ket-qua/{ma}` | WF09 | Linh | Owner | PG09 |
| PG11 | Kết quả thanh toán | `/thanh-toan/ket-qua` | WF10 | Lũy | Owner; Guest chỉ hướng dẫn chung | PG10 |
| PG12 | Lịch sử đơn | `/don-hang` | WF11 | Linh | Customer | PG14 |
| PG13 | Chi tiết đơn | `/don-hang/{ma}` | WF12 | Linh | Owner | PG12 |
| PG14 | Tài khoản | `/tai-khoan` | WF13 | Trâm | Customer | PG01 |
| PG15 | Đổi mật khẩu | `/tai-khoan/doi-mat-khau` | WF13 | Trâm | Customer | PG14 |
| PG16 | Địa chỉ | `/tai-khoan/dia-chi` | WF14 | Trâm | Customer | PG14 |
| PG17 | Thêm địa chỉ | `/tai-khoan/dia-chi/them` | WF14 | Trâm | Customer | PG16 |
| PG18 | Sửa địa chỉ | `/tai-khoan/dia-chi/{id}/sua` | WF14 | Trâm | Owner | PG16 |
| PG19 | Dashboard | `/admin` | WF17 | Sang | Admin | — |
| PG20 | Danh sách Sản phẩm | `/admin/san-pham` | WF18 | Sang | Admin | PG19 |
| PG21 | Thêm Sản phẩm | `/admin/san-pham/them` | WF20 | Sang | Admin | PG20 |
| PG22 | Sửa Sản phẩm | `/admin/san-pham/{id}/sua` | WF20 | Sang | Admin | PG20 |
| PG23 | Danh sách Danh mục | `/admin/danh-muc` | WF18 | Sang | Admin | PG19 |
| PG24 | Thêm Danh mục | `/admin/danh-muc/them` | WF19 | Sang | Admin | PG23 |
| PG25 | Sửa Danh mục | `/admin/danh-muc/{id}/sua` | WF19 | Sang | Admin | PG23 |
| PG26 | Danh sách Học phần | `/admin/hoc-phan` | WF18 | Sang | Admin | PG19 |
| PG27 | Thêm Học phần | `/admin/hoc-phan/them` | WF19 | Sang | Admin | PG26 |
| PG28 | Sửa Học phần | `/admin/hoc-phan/{id}/sua` | WF19 | Sang | Admin | PG26 |
| PG29 | Danh sách Mã giảm giá | `/admin/ma-giam-gia` | WF18 | Sang | Admin | PG19 |
| PG30 | Thêm Mã giảm giá | `/admin/ma-giam-gia/them` | WF19 | Sang | Admin | PG29 |
| PG31 | Sửa Mã giảm giá | `/admin/ma-giam-gia/{id}/sua` | WF19 | Sang | Admin | PG29 |
| PG32 | Danh sách Khu ký túc xá | `/admin/khu-ky-tuc-xa` | WF18 | Sang | Admin | PG19 |
| PG33 | Thêm Khu ký túc xá | `/admin/khu-ky-tuc-xa/them` | WF19 | Sang | Admin | PG32 |
| PG34 | Sửa Khu ký túc xá | `/admin/khu-ky-tuc-xa/{id}/sua` | WF19 | Sang | Admin | PG32 |
| PG35 | Cấu hình giao hàng | `/admin/cau-hinh-giao-hang` | WF23 | Sang | Admin | PG19 |
| PG36 | Đơn hàng | `/admin/don-hang` | WF21 | Sang | Admin | PG19 |
| PG37 | Chi tiết đơn | `/admin/don-hang/{ma}` | WF21 | Sang | Admin | PG36 |
| PG38 | Giao dịch | `/admin/giao-dich` | WF22 | Sang | Admin | PG19 |
| PG39 | Chi tiết giao dịch | `/admin/giao-dich/{id}` | WF22 | Sang | Admin | PG38 |
| PG40 | Doanh thu | `/admin/thong-ke/doanh-thu` | WF24 | Sang | Admin | PG19 |
| PG41 | Bán chạy | `/admin/thong-ke/ban-chay` | WF24 | Sang | Admin | PG19 |
| PG42 | Tồn kho thấp | `/admin/thong-ke/ton-kho-thap` | WF24 | Sang | Admin | PG19 |
| PG43 | Lỗi 403 | `HTTP 403` | WF25 | Cả nhóm | Mọi vai trò | — |
| PG44 | Lỗi 404 | `HTTP 404` | WF25 | Cả nhóm | Mọi vai trò | — |
| PG45 | Lỗi 419 | `HTTP 419` | WF25 | Cả nhóm | Mọi vai trò | — |
| PG46 | Lỗi 429 | `HTTP 429` | WF25 | Cả nhóm | Mọi vai trò | — |
| PG47 | Lỗi 500 | `HTTP 500` | WF25 | Cả nhóm | Mọi vai trò | — |
| PG48 | Lỗi 503 | `HTTP 503` | WF25 | Cả nhóm | Mọi vai trò | — |

## Điều hướng và quyền

Public: Guest, Customer, Admin chỉ đọc. Header: logo, tìm kiếm, sản phẩm, giới thiệu, liên hệ, giỏ hàng (không Admin), đăng nhập/đăng ký hoặc tài khoản/đơn/địa chỉ/đổi mật khẩu. Logout POST auth. Footer liên kết PG07 (anchor giao hàng/thanh toán). Sidebar Admin: PG19,20,23,26,29,32,35,36,38,40,41,42. Breadcrumb theo cột Cha. Route tĩnh trước route động, ID số, slug/mã hợp lệ; Policy kiểm tra owner; tài khoản khóa bị từ chối. Guest middleware cho auth form; auth + role Customer/Admin cho nhóm riêng. Session regenerate sau login, CSRF cho ghi; chỉ ngoại lệ chính xác IPN. API JSON 401/403/404/409/419/422/429/500/503, không redirect HTML. Error page do exception handler, không tạo route công khai riêng.

## Endpoint V2

| API | Method | URL | Chủ trì | Quyền |
|---|---|---|---|---|
| API01 | GET | `/api/v1/san-pham` | Lũy | Public |
| API02 | GET | `/api/v1/san-pham/{id}` | Lũy | Public |
| API03 | GET | `/api/v1/gio-hang` | Linh | Guest/Customer |
| API04 | POST | `/api/v1/gio-hang` | Linh | Guest/Customer |
| API05 | PATCH | `/api/v1/gio-hang/{id}` | Linh | Guest/Customer owner |
| API06 | DELETE | `/api/v1/gio-hang/{id}` | Linh | Guest/Customer owner |
| API07 | POST | `/api/v1/ma-giam-gia/ap-dung` | Linh | Customer |
| API08 | DELETE | `/api/v1/ma-giam-gia/{id}` | Linh | Customer |
| API09 | GET | `/api/v1/san-pham/{id}/danh-gia` | Trâm | Public |
| API10 | POST | `/api/v1/san-pham/{id}/danh-gia` | Trâm | Customer đủ điều kiện |
| API11 | PATCH | `/api/v1/danh-gia/{id}` | Trâm | Owner đủ điều kiện |
| API12 | POST | `/api/v1/giao-hang/tinh-phi` | Trâm | Customer |
| API13 | GET | `/api/v1/admin/thong-ke` | Sang | Admin |
| API14 | POST | `/thanh-toan/momo/khoi-tao` | Lũy | Owner |
| API15 | POST | `/thanh-toan/momo/ipn` | Lũy | Gateway chữ ký |
| API16 | GET | `/thanh-toan/momo/return` | Lũy | Không tin query; owner để xem đơn |
| API17 | POST | `/admin/giao-dich/{id}/hoan-tien` | Lũy/Sang | Admin |

## Web actions (không tính vào 17 endpoint)

POST login/register/logout/contact; PATCH profile/password; POST/PATCH/DELETE địa chỉ và giỏ hàng; POST áp dụng và DELETE bỏ mã; POST checkout; POST hủy đơn của mình; POST/PATCH đánh giá; Admin POST thêm, PATCH sửa, DELETE hoặc vô hiệu hóa theo ràng buộc; POST điều chỉnh kho, chuyển trạng thái, hủy, xác nhận hàng trả về, đối soát; PATCH cấu hình giao hàng. PRG sau form thành công. Route name dạng dot tiếng Anh, module auth/account/catalog/cart/orders/payment/reviews/delivery/admin; controller theo phân hệ, FormRequest + Policy + Service. Không gọi API ngoài trong transaction khóa kho. Tên route và action cụ thể là phần cần xác minh lại, không tự coi là bản nguyên văn SD23–38.

## User Flow
- UF01: PG01 → PG02 → PG03; tìm kiếm/lọc/sort giữ query.
- UF02: PG04 → PG05 → hợp nhất giỏ → PG04/PG09; lỗi giữ giỏ Guest.
- UF03: PG09 → PG17/18 nếu cần → PG09; xác minh phí, địa chỉ, kho, mã.
- UF04: PG09 → tạo đơn → PG10 (COD/0 đồng) hoặc MoMo → PG11; PG13 theo owner.
- UF05: PG12 → PG13 → hủy nếu chờ xác nhận và đúng owner.
- UF06: PG03 → đánh giá nếu có đơn hoàn tất; lỗi giữ nội dung.
- UF07: PG14 → PG16 → PG17/18 → danh sách hoặc checkout hợp lệ.
- AF01: PG05 → PG19 nếu Admin; từ chối role khác.
- AF02: danh sách → thêm/sửa → PRG; 1062/1451 thông báo an toàn.
- AF03: PG20 → PG22 → điều chỉnh kho có lý do, khóa và audit.
- AF04: PG36 → PG37 → chuyển trạng thái hợp lệ.
- AF05: PG37 → hủy → xác nhận trả hàng nếu đã giao đi; hoàn kho một lần.
- AF06: PG38 → PG39 → đối soát; không đánh dấu MoMo paid thủ công.
- AF07: PG39 → yêu cầu hoàn tiền bền vững → theo dõi kết quả.
- AF08: PG19 → PG40/41/42 → lọc, bảng, biểu đồ.

## Truy vết cấp nhóm

| FR | UC | PG |
|---|---|---|
| 01–06 | 01–06 | 05–06,14–15 |
| 07–16,89,94 | 07–12 | 01–02 |
| 17–18,90 | 13–14 | 03 |
| 24–41,91,95 | 15–23 | 04,09 |
| 42–46 | 24–27 | 09,16–18 |
| 47–55 | 28–34 | 09–10,12–13,36–37 |
| 56–65 | 35–39 | 09,11,13,38–39 |
| 19–23,92,96 | 40–44 | 03,07–08 |
| 66–88,93 | 45–56 | 19–42 |

FR90 do Lũy; PG03 do Trâm. UC29/34 có phụ thuộc liên phân hệ FR56/79. 5 actor Guest, Customer, Admin, MoMo, Routing; scheduler nội bộ. BR01–10 auth; 11–20 catalog; 21–30 cart; 31–46 coupon; 47–58 delivery; 59–72 order; 73–86 payment; 87–94 review; 95–106 admin. NFR01–08 UI; 09–13 performance; 14–26 security; 27–32 transaction; 33–38 DB; 39–43 architecture; 44–46 API; 47–50 MoMo; 51–54 delivery; 55–56 Git; 57–58 HTTPS; 59–60 tests. Truy vết cấp nhóm, chưa chứng nhận từng dòng.

## IC01–IC10

- IC01 Linh → Trâm: merge giỏ
- IC02 Trâm → Linh: quote giao hàng
- IC03 Lũy → Linh: khởi tạo MoMo sau commit
- IC04 Lũy → Linh: hoàn tiền bền vững
- IC05 Linh → Sang: trạng thái đơn
- IC06 Linh → Sang: điều chỉnh kho
- IC07 Linh → Trâm: điều kiện review
- IC08 Lũy → Trâm: sản phẩm liên quan
- IC09 Trâm → Lũy: relation đánh giá
- IC10 Linh → Lũy: hủy hết hạn đã xác minh
