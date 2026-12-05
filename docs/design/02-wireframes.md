# 02. Wireframes LTW01 V2

Bản tổng hợp thiết kế đã duyệt, chưa phải HTML hoặc kết quả kiểm thử.

## Design System

Primary #5D4037; Secondary #92704F; Accent #D4A373; Background #F7F2E9; Surface #FFFFFF; Text #30251F. Be Vietnam Pro, Bootstrap 5, Bootstrap Icons, body 16px, heading 28–32/20–24px, radius 8–12px, spacing 4/8/16/24/32, button tối thiểu 44px, container max 1320px, ảnh 3:4 contain. Chữ tối trên Accent; đo tương phản thực tế.

| Viewport | Grid | Checkout | Admin |
|---|---|---|---|
| 360 | 2 | 1 | Offcanvas |
| 390 | 2 | 1 | Offcanvas |
| 768 | 3 | 1 | Offcanvas |
| 1024 | 4 | 2 nếu đủ | Sidebar |
| 1440 | 4 | 2 | Sidebar |

Không cuộn ngang toàn trang; table scroll cục bộ; focus visible, keyboard, label, alt, semantic heading, aria-live, lỗi gắn trường, không chỉ dùng màu, contrast 4.5:1 chữ thường/3:1 chữ lớn, skip link, modal focus, reduced motion, zoom, touch target.

## Danh mục component đề xuất tái dựng (30)

- CP01: Header
- CP02: Footer
- CP03: SearchBar
- CP04: Navigation
- CP05: Breadcrumb
- CP06: Flash
- CP07: Button
- CP08: FormField
- CP09: ValidationError
- CP10: ProductCard
- CP11: ProductGrid
- CP12: FilterPanel
- CP13: Pagination
- CP14: QuantityInput
- CP15: CartLine
- CP16: PriceSummary
- CP17: CouponForm
- CP18: DeliveryForm
- CP19: PaymentSelector
- CP20: StatusBadge
- CP21: EmptyState
- CP22: LoadingState
- CP23: ErrorState
- CP24: ConfirmDialog
- CP25: AdminSidebar
- CP26: AdminTopbar
- CP27: DataTable
- CP28: MetricCard
- CP29: Chart
- CP30: OrderTimeline

Tên CP tái dựng, cần đối chiếu danh mục đã duyệt nếu khác.

## WF01 – Layout khách hàng

Trang: PG01, PG02, PG03, PG04, PG05, PG06, PG07, PG08, PG09, PG10, PG11, PG12, PG13, PG14, PG15, PG16, PG17, PG18. Chủ trì: Lũy.

```text
+--------------------------------------+
| Layout khách hàng
+--------------------------------------+
| Header
| search
| nav
| main
| footer
+--------------------------------------+
```

**Dữ liệu và hành động:** Menu theo role; logout POST; mobile menu; flash; skip link.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF02 – Trang chủ

Trang: PG01. Chủ trì: Lũy.

```text
+--------------------------------------+
| Trang chủ
+--------------------------------------+
| Hero
| danh mục
| sản phẩm nổi bật
+--------------------------------------+
```

**Dữ liệu và hành động:** Link danh sách/chi tiết; dữ liệu thật; empty state.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF03 – Danh sách

Trang: PG02. Chủ trì: Lũy.

```text
+--------------------------------------+
| Danh sách
+--------------------------------------+
| Breadcrumb
| search
| filter
| sort
| grid
| pagination
+--------------------------------------+
```

**Dữ liệu và hành động:** q,danh_muc,hoc_phan,gia_min,gia_max,sort,page; 12/trang; giữ query; Fetch + GET fallback; avg/count.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF04 – Chi tiết

Trang: PG03. Chủ trì: Trâm.

```text
+--------------------------------------+
| Chi tiết
+--------------------------------------+
| Ảnh chính
| tên
| giá
| kho
| mô tả
| học phần
| review
| liên quan
+--------------------------------------+
```

**Dữ liệu và hành động:** Số lượng hợp lệ; thêm giỏ; review 1–5 chỉ đơn hoàn tất; sửa review của mình; hết hàng disable.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF05 – Đăng nhập

Trang: PG05. Chủ trì: Trâm.

```text
+--------------------------------------+
| Đăng nhập
+--------------------------------------+
| Email
| mật khẩu
| lỗi
| link đăng ký
+--------------------------------------+
```

**Dữ liệu và hành động:** CSRF, throttle, regenerate session, merge giỏ; intended nội bộ.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF06 – Đăng ký

Trang: PG06. Chủ trì: Trâm.

```text
+--------------------------------------+
| Đăng ký
+--------------------------------------+
| Tên
| email
| mật khẩu
| xác nhận
+--------------------------------------+
```

**Dữ liệu và hành động:** Customer mặc định; min 8; email unique; redirect login.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF07 – Giỏ hàng

Trang: PG04. Chủ trì: Linh.

```text
+--------------------------------------+
| Giỏ hàng
+--------------------------------------+
| Dòng sản phẩm
| số lượng
| xóa
| mã %
| mã cố định
| tổng
+--------------------------------------+
```

**Dữ liệu và hành động:** Guest session, Customer DB; Guest chưa áp mã chính thức; Fetch + form fallback; empty CTA.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF08 – Checkout

Trang: PG09. Chủ trì: Linh.

```text
+--------------------------------------+
| Checkout
+--------------------------------------+
| Người nhận
| phương thức nhận
| địa chỉ
| quote
| phương thức trả
| tổng
+--------------------------------------+
```

**Dữ liệu và hành động:** Pickup/KTX/ngoài; địa chỉ thêm/sửa quay lại; quote hết hạn tính lại; kiểm tra kho/mã/giá server; 0 đồng không MoMo.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF09 – Kết quả đặt hàng

Trang: PG10. Chủ trì: Linh.

```text
+--------------------------------------+
| Kết quả đặt hàng
+--------------------------------------+
| Mã đơn
| trạng thái
| tổng
| nhận hàng
+--------------------------------------+
```

**Dữ liệu và hành động:** Owner; link PG13; reload không tạo đơn.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF10 – Kết quả thanh toán

Trang: PG11. Chủ trì: Lũy.

```text
+--------------------------------------+
| Kết quả thanh toán
+--------------------------------------+
| Mã đơn nếu owner
| trạng thái
| hướng dẫn
+--------------------------------------+
```

**Dữ liệu và hành động:** Processing/paid/failed/refund pending/refunded; không tin redirect; Guest chỉ hướng dẫn chung; đối soát.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF11 – Lịch sử đơn

Trang: PG12. Chủ trì: Linh.

```text
+--------------------------------------+
| Lịch sử đơn
+--------------------------------------+
| Danh sách
| trạng thái
| ngày
| tổng
| phân trang
+--------------------------------------+
```

**Dữ liệu và hành động:** Owner scope; empty CTA; link chi tiết.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF12 – Chi tiết đơn

Trang: PG13. Chủ trì: Linh.

```text
+--------------------------------------+
| Chi tiết đơn
+--------------------------------------+
| Snapshot hàng
| phí
| giảm
| thanh toán
| timeline
+--------------------------------------+
```

**Dữ liệu và hành động:** Customer hủy chờ xác nhận của mình; review link; trạng thái hoàn tiền.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF13 – Tài khoản

Trang: PG14, PG15. Chủ trì: Trâm.

```text
+--------------------------------------+
| Tài khoản
+--------------------------------------+
| Thông tin cá nhân hoặc form đổi mật khẩu
+--------------------------------------+
```

**Dữ liệu và hành động:** Tên/email theo quy tắc; mật khẩu hiện tại/mới/xác nhận; không echo password.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF14 – Địa chỉ

Trang: PG16, PG17, PG18. Chủ trì: Trâm.

```text
+--------------------------------------+
| Địa chỉ
+--------------------------------------+
| Danh sách hoặc form thêm/sửa
+--------------------------------------+
```

**Dữ liệu và hành động:** Tên người nhận, điện thoại, địa chỉ, mặc định; owner; xóa có xác nhận; return checkout nội bộ.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF15 – Giới thiệu / liên hệ

Trang: PG07, PG08. Chủ trì: Trâm.

```text
+--------------------------------------+
| Giới thiệu / liên hệ
+--------------------------------------+
| Nội dung cửa hàng
| giao hàng/thanh toán; form liên hệ
+--------------------------------------+
```

**Dữ liệu và hành động:** Guest/Customer gửi; Admin chỉ đọc; validate và flash.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF16 – Layout Admin

Trang: PG19, PG20, PG21, PG22, PG23, PG24, PG25, PG26, PG27, PG28, PG29, PG30, PG31, PG32, PG33, PG34, PG35, PG36, PG37, PG38, PG39, PG40, PG41, PG42. Chủ trì: Sang.

```text
+--------------------------------------+
| Layout Admin
+--------------------------------------+
| Sidebar
| topbar
| breadcrumb
| main
| footer
+--------------------------------------+
```

**Dữ liệu và hành động:** 12 menu; link public; logout POST; offcanvas mobile; auth admin.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF17 – Dashboard

Trang: PG19. Chủ trì: Sang.

```text
+--------------------------------------+
| Dashboard
+--------------------------------------+
| 4 KPI
| chart
| liên kết nghiệp vụ
+--------------------------------------+
```

**Dữ liệu và hành động:** Doanh thu, hoàn tất, chờ xác nhận, tồn thấp; ngày VN; empty state.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF18 – CRUD list

Trang: PG20, PG23, PG26, PG29, PG32. Chủ trì: Sang.

```text
+--------------------------------------+
| CRUD list
+--------------------------------------+
| Search/filter
| table
| pagination
| thêm/sửa/xóa
+--------------------------------------+
```

**Dữ liệu và hành động:** Giữ filter; xác nhận; 1062/1451; không cuộn ngang toàn trang.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF19 – CRUD form

Trang: PG24, PG25, PG27, PG28, PG30, PG31, PG33, PG34. Chủ trì: Sang.

```text
+--------------------------------------+
| CRUD form
+--------------------------------------+
| Label
| input
| lỗi
| lưu/hủy
+--------------------------------------+
```

**Dữ liệu và hành động:** Danh mục/học phần/mã/KTX; unique/FK; mã loại, giá trị, hạn, min, cap; KTX phí/địa chỉ theo schema.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF20 – Sản phẩm

Trang: PG21, PG22. Chủ trì: Sang.

```text
+--------------------------------------+
| Sản phẩm
+--------------------------------------+
| Mã
| tên
| slug
| danh mục
| học phần
| giá
| ảnh
| mô tả
| trạng thái
| kho
+--------------------------------------+
```

**Dữ liệu và hành động:** Một ảnh JPEG PNG WebP ≤2MB; học phần N-N; kho sửa qua IC06 lý do/audit; không sửa kho trực tiếp.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF21 – Đơn hàng

Trang: PG36, PG37. Chủ trì: Sang.

```text
+--------------------------------------+
| Đơn hàng
+--------------------------------------+
| List filter hoặc detail snapshot/timeline/action
+--------------------------------------+
```

**Dữ liệu và hành động:** Chuyển trạng thái theo matrix; COD thu trước/cùng hoàn tất; hủy có lý do; hàng đã giao chỉ hoàn kho khi trả về; ghi nhận trả hàng sau hủy không mở lại.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF22 – Giao dịch

Trang: PG38, PG39. Chủ trì: Sang.

```text
+--------------------------------------+
| Giao dịch
+--------------------------------------+
| List filter hoặc detail khoản yêu cầu/thực thu/được chấp nhận/refund
+--------------------------------------+
```

**Dữ liệu và hành động:** Đối soát qua service; không manual MoMo paid; refund pending bền vững trước API; pending+verified ≤ thực thu; late success không mở đơn.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF23 – Cấu hình giao hàng

Trang: PG35. Chủ trì: Sang.

```text
+--------------------------------------+
| Cấu hình giao hàng
+--------------------------------------+
| Thông số phí
| phạm vi
| tọa độ theo schema
+--------------------------------------+
```

**Dữ liệu và hành động:** Chỉ trường cho phép; kiểm tra tọa độ/giá trị; chưa xác minh địa điểm.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF24 – Thống kê

Trang: PG40, PG41, PG42. Chủ trì: Sang.

```text
+--------------------------------------+
| Thống kê
+--------------------------------------+
| Date filter
| KPI
| chart
| bảng dữ liệu
+--------------------------------------+
```

**Dữ liệu và hành động:** Doanh thu hoàn tất paid/0 gồm phí; ngày hoàn tất VN; bán chạy theo qty hoàn tất; kho ≤5 gồm 0, link PG22; GET fallback.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## WF25 – Error layout

Trang: PG43, PG44, PG45, PG46, PG47, PG48. Chủ trì: Cả nhóm.

```text
+--------------------------------------+
| Error layout
+--------------------------------------+
| Mã lỗi
| thông báo an toàn
| hành động phục hồi
+--------------------------------------+
```

**Dữ liệu và hành động:** 403 về trang phù hợp; 404 tìm lại; 419 tải form mới; 429 chờ Retry-After nếu có; 500/503 thử lại GET an toàn; không stack trace; API JSON.

**Responsive:** desktop theo grid/layout chung; mobile xếp dọc, nút đủ rộng, bảng cuộn cục bộ; không mất hành động.

**Nghiệm thu:** kiểm tra luồng đúng, rỗng, lỗi validation, quyền, keyboard, 360/390/768/1024/1440; form ghi có CSRF, server validation và fallback khi phù hợp.

## Quy tắc tích hợp

S=tiền hàng; D1=round(S*r/100); D2=min(F,S-D1); T=S-D1-D2+H. Không giảm phí; mã phải hợp lệ, có cap/min/hạn/lượt. Pickup H=0; phí ngoài dự kiến max(10000,5000+3000*d km), tối đa 10km; KTX theo cấu hình. Không fake quote. Đơn 0 đồng không gọi gateway. Tạo đơn transaction trước gọi MoMo; idempotency. Chờ xác nhận → chuẩn bị → sẵn sàng/đang giao → hoàn tất; hủy có điều kiện, terminal không mở lại. MoMo paid trước chuẩn bị; COD thu trước/cùng hoàn tất. Hủy đang giao chỉ hoàn kho sau trả hàng, một lần. Giao dịch unknown tiếp tục đối soát; late success ghi nhận và hoàn khoản dư.

## Nghiệm thu

- W3C zero lỗi; Lighthouse Accessibility ≥90 PG01–03; chưa đo.
- 6 Fetch dự kiến: search/cart/coupon/quote/review/stats; ít nhất 2 thực tế; core no-JS.
- Kiểm tra role, owner, IDOR, CSRF, XSS, SQLi, throttle, lỗi JSON/Web, PRG, duplicate submit, reload, network unknown.
- Kiểm tra CRUD, upload, 1062/1451, kho đồng thời, trạng thái, hoàn kho/mã/tiền, thống kê, filter, ngày VN.
- MoMo, Routing, tọa độ, HTTPS, scheduler, queue, frontend build chưa xác minh.
- HC01–16 và SD114–129: giữ phạm vi, layout chung, phân biệt page/route, FR90 Lũy, HT07 chia CH15/16, bảo mật session, 0 đồng, trả hàng, khoản thực thu, không retry ghi tự động, contrast, no overflow, phân biệt empty/error, không coi wireframe là test, ghi rõ phụ thuộc.

Các quyết định SD01–113 được tổng hợp theo nội dung, không tái tạo nguyên văn từng mã khi chưa có toàn bộ bản duyệt.
