# Catalog và MoMo · Bàn giao kỹ thuật của Lũy

Mốc mã [b5b3556](https://github.com/SGTr1108/ltweb-doan-nhom05/commit/b5b3556b96db087c339640ed4f18eff6eefa1a9d) ngày 12/12/2026. Trước khi push, tra bằng `git show b5b3556` tại máy có checkpoint. Đọc cùng [API V2](../api/api-specification.md), [IC V2](../design/06-integration-contracts.md), [QA](../testing/05-catalog-payment-qa.md) và [checklist nhóm](group-integration-checklist.md).

### Đọc các mốc tài liệu V2

- [Phân công](../analysis/06-task-assignment.md) và [bàn giao foundation](shared-foundation-handoff.md) là mốc kế hoạch và nền tảng. Các nhãn TODO hoặc danh sách API còn chờ ở mốc đó không thay thế kết quả QA của nhánh. Không thay đổi yêu cầu hay phần việc gốc.
- Phần cuối hợp đồng V2 vẫn mô tả DTO là đề xuất. Nhánh này đã có [DTO](../../app/DTOs/) và [interface](../../app/Contracts/). Khi tích hợp, Linh và Lũy cần đối chiếu kiểu và thời điểm xác minh IC10, cùng khóa sự kiện và loại lý do IC04.
- [Hướng dẫn integration ban đầu](../testing/04-integration-testing.md) còn liệt kê trường API17 trong quyết định mở. Dùng bản F01 đã duyệt trong API V2 và nhờ Sang xác nhận client hai bước. Các URL trong sitemap ngoài danh sách route README cần kiểm tra trên nhánh tích hợp.

## LU06–LU13 · Từ tìm kiếm đến thẻ sản phẩm

`HomeController` gọi `HomeCatalogService`. PG01 hiển thị danh mục hoạt động và tối đa tám sản phẩm mới đủ điều kiện. Từ ô tìm kiếm, GET `/san-pham` mở PG02. `PreserveProductSearchKeyword` giữ giá trị query trước khi middleware chuẩn hóa làm mất ký tự cần kiểm tra. `ProductSearchRequest` dùng dữ liệu này cho HTML và API01. `ProductIndexController` render Blade, `ProductApiController` trả JSON. Cả hai dùng `ProductCatalogService::paginate`.

| Query | Quy tắc |
|---|---|
| `q` | Chuỗi UTF-8, gộp khoảng trắng, bỏ hai đầu, tối đa 100 ký tự sau chuẩn hóa. Rỗng thì bỏ tìm kiếm. Không nhận chuỗi chỉ có dấu tổ hợp. |
| `danh_muc` | ID dương đang hoạt động. |
| `hoc_phan` | Mã UTF-8 tối đa 30 ký tự, phải tồn tại và hoạt động. Đối chiếu không phân biệt hoa thường, trả mã chuẩn trong URL và dùng ID nội bộ. |
| `gia_min`, `gia_max` | VND nguyên không âm, gồm cả hai biên, min ≤ max. Giá và ID danh mục chỉ nhận chữ số ASCII đến 9223372036854775807. |
| `sort` | Bỏ trống để lấy mới nhất theo created_at rồi id giảm dần. Chỉ `old` đảo cả hai sang tăng dần. |
| `page` | Mặc định trang 1, nếu gửi phải nguyên dương không có số 0 đầu, tối đa `intdiv(PHP_INT_MAX, 12)`. |

Các bộ lọc lấy giao. Mỗi trang 12 sản phẩm. Chỉ sản phẩm và danh mục hoạt động mới công khai. Hết tồn vẫn có thể xem. `withAvg('danhGias', 'so_sao')` và `withCount('danhGias')` lấy điểm hiện hành trong truy vấn, tránh truy vấn riêng cho từng thẻ. IC08 loại chính sản phẩm đang xem, cùng danh mục, ưu tiên còn tồn rồi ID tăng, tối đa bốn.

MariaDB tìm chuỗi con trong `san_pham.ten`, loại dấu tổ hợp bằng `REGEXP_REPLACE`, quy đổi Đ/đ thành D/d, dùng `utf8mb4_unicode_ci`. SQLite dùng hàm `catalog_fold` đăng ký trên kết nối. `searchPattern` escape `!`, `%`, `_` và bind tham số cho `LIKE ? ESCAPE '!'`. Biểu thức trên cột và wildcard đầu có thể khiến truy vấn quét nhiều dòng. Cần đo EXPLAIN, độ trễ và truy vấn đếm trên tập dữ liệu đại diện trước khi kết luận về hiệu năng lớn.

### JSON và Fetch

- API01 GET `/api/v1/san-pham?q=do+hoa&gia_min=0&sort=old` trả `success, message, data` kèm `links.first/last/prev/next` và `meta.current_page/last_page/per_page/total`.
- Mỗi `ProductResource` có `id, ten, slug, gia_ban, hinh_anh, con_hang, rating, count`. Ảnh có thể null. Chưa có đánh giá trả rating null và count 0.
- API02 GET `/api/v1/san-pham/{id}` dùng ID, khác slug của PG03. `detail` nạp học phần hoạt động. Có thêm `mo_ta, tac_gia, nha_xuat_ban, ma_san_pham, danh_muc_id, hoc_phan` (mã và tên), `lien_quan`. Trả 404 nếu không công khai. Hai API dùng chung `api-read` 120 lần/phút.
- `resources/js/catalog-search.js` dùng Fetch, AbortController và textContent. Kiểm tra trạng thái đang tải, danh sách rỗng, lỗi validation 422 và thông báo thử lại khi mạng lỗi. Kết quả cũ không được ghi đè tìm kiếm mới. Form GET hoạt động khi tắt JS. Tìm lại bỏ page, xóa bộ lọc giữ q và sort. JSON lỗi có `success, message, error, errors`.

## LU14–LU17 · Ai được ghi nhận tiền

1. **API14 và IC03.** POST `/thanh-toan/momo/khoi-tao` với `ma_don_hang` (chuỗi bắt buộc tối đa 32 ký tự). JSON trả DTO trong data. Trình duyệt nhận 303 đến URL hợp lệ hoặc trang kết quả. Customer đang hoạt động, đúng chủ đơn. Sau commit checkout, `ThanhToanService::khoiTaoMoMo` khóa E12, kiểm tra đơn MoMo chờ xác nhận, chưa hết hạn, chưa có giao dịch được chấp nhận, tổng từ CSDL 1.000–50.000.000 VND. Bỏ qua amount của client. Tái sử dụng lần thanh toán đang mở nếu hợp lệ. Lưu E18 với mã riêng và hạn đơn (mặc định 15 phút khi chưa có), commit rồi mới gọi Create. Khóa lại để áp kết quả nếu E18 còn `khoi_tao`. Không ghi đè IPN đến trước. `PaymentInitResult` có transactionId, status, paymentUrl, retryable, errorCode. Chỉ chuyển hướng URL Sandbox qua `safeUrl`. Kết quả không rõ cần đối soát.
2. **API15.** POST `/thanh-toan/momo/ipn` là ngoại lệ CSRF cụ thể. `MoMoGateway::verifyNotification` kiểm trường, partner và chữ ký HMAC. `notify` và `applyVerified` đối chiếu orderId, requestId, transId, phương thức và amount. Khóa E12 rồi E18. Chỉ E12.`giao_dich_duoc_chap_nhan_id` chỉ ra khoản được nhận. IPN hợp lệ hoặc replay khớp trả 204. Không dùng phản hồi JSON thông thường cho IPN.
3. **Bất thường.** Khoản thực thu thứ hai là `thanh_toan_trung`. Sau hủy hoặc quá hạn là `thanh_cong_muon`. IPN thành công sai tiền ghi thực thu `sai_so_tien`, giữ `can_doi_soat` và trả 409. Ghi E19 tự động cùng transaction cho khoản bất thường, không mở lại đơn. Query có kiểm tra amount riêng, phản hồi không khớp không phải bằng chứng để hủy.
4. **API16 và PG11.** GET `/thanh-toan/momo/return` chỉ tra mã cổng theo chủ đơn rồi chuyển tới `/thanh-toan/ket-qua`. Bỏ qua tuyên bố thành công từ trình duyệt. Guest chỉ nhận hướng dẫn chung. Chủ đơn xem trạng thái từ CSDL, kể cả chờ xác nhận, thất bại, đã hủy, chờ hoàn và đã hoàn.
5. **Đối soát.** `reconcile` gọi Query bên ngoài transaction rồi kiểm tra lại dữ liệu dưới khóa. `checkExpiry` chỉ query một attempt mỗi lượt. Nếu đã thu, kết quả chưa rõ, thiếu bằng chứng hoặc thiếu binding IC10 thì không gọi hủy. Chỉ chuyển `VerifiedGatewayResult` khi mọi attempt phù hợp đều thất bại được Query xác minh từ hạn đơn trở đi, không có thực thu và bằng chứng lượt vừa kiểm tra còn phù hợp. Linh kiểm tra lại dưới khóa tại IC10.

## LU18 · IC04, API17 và FIX01

`HoanTienService::taoYeuCau` nhận khóa ổn định từ sự kiện nội bộ. Khi hủy, ghi E19 trong transaction của caller. IPN và Query dùng chung `momo-auto:{receiptId}`. Namespace `admin-refund:` dành riêng cho API17.

1. Admin đang hoạt động dùng session, CSRF và `Accept: application/json`. POST `/admin/giao-dich/{id}/hoan-tien/operation` cấp `data.refund_operation_id` và `expires_at`, không ghi E19. Laravel Crypt bảo vệ UUID, mục đích, E18, admin và hạn sử dụng lần đầu 15 phút.
2. POST `/admin/giao-dich/{id}/hoan-tien` với body `refund_operation_id`, `so_tien` nguyên 1.000–50.000.000, `ly_do` bắt buộc tối đa 500 ký tự. Bỏ qua khóa client. Token trên query không thay thế body. Cả hai bước dùng chung giới hạn payment 10 lần/phút.
3. `confirm` xác thực mã. `reserve` khóa E12 → E18 → E19, tra khóa unique `admin-refund:v1:{uuid}` dài 52/100 ký tự. Nếu đã ghi nhận, kiểm lại actor, giao dịch, số tiền, loại và mô tả lý do trước khi trả 200, kể cả sau hết hạn. Xung đột trả 409. Mã sai trả 422. Hết hạn chưa dùng trả 422 `REFUND_OPERATION_EXPIRED`. Khi va chạm unique phải tìm đúng khóa và kiểm lại payload.
4. Hạn mức bằng thực thu trừ tổng đã giữ. Bản ghi thất bại chỉ trừ phần thực hoàn. Các trạng thái còn lại trừ toàn bộ số yêu cầu. Vượt hạn mức hoặc không đủ điều kiện trả 409. **201 chỉ xác nhận đã ghi yêu cầu.** Đọc `data.id, ma_hoan_tien, so_tien_yeu_cau, trang_thai`. Hai mã độc lập có thể hoàn cùng số tiền và lý do. Không tự phát hiện được hai lần mở thao tác riêng do bấm nhầm.
5. Mất response phải gửi lại cùng token và payload. Worker `process` lưu ý định gửi, nhả khóa rồi gọi Refund. Nếu đã có `gui_doi_tac_luc` thì chỉ Query Refund theo mã cũ. Lượt query có mã truy vấn riêng, không phát sinh Refund mới. Kiểm tra lại định danh, số tiền, tham chiếu và phiên đối soát dưới khóa. Chỉ kết quả hợp lệ mã 0 chuyển `thanh_cong`. Mã 1080/1088 chuyển `that_bai`, chưa rõ giữ `can_doi_soat`. Khoản bất thường ngoài giới hạn gateway phải review thủ công.

### Vận hành và hồi quy LU19

`routes/console.php` đăng ký `momo:dispatch` mỗi phút, chống chồng lịch 5 phút, lấy tối đa 25 dòng mỗi nhóm. `DoiSoatGiaoDich`, `KiemTraDonHetHan`, `XuLyHoanTien` dùng ShouldBeUnique. Queue bất đồng bộ dispatch sau commit. Scheduler quét lại E19 nếu dispatch gián đoạn. Không giữ row lock khi gọi HTTP. Xem [cấu hình và hướng dẫn chạy](../../README.md).

| Lỗi ở LU19 đã sửa tại b5b3556 | Regression |
|---|---|
| LU19-F01 · PHP 8.2 không khôi phục được ID readonly kế thừa khi deserialize job con. Giữ int và uniqueId. | `MoMoSettlementTest` kiểm serialize cả ba job, queue database, failed_jobs, retry và chỉ query khi mất kết quả. |
| LU19-F02 · Hidden input logout có autocomplete không hợp lệ. Vẫn POST với token Blade escape. | `MoMoPaymentTest::test_return_and_result_ignore_browser_claims_and_require_ownership` và Nu Checker. |
| LU19-F03 · API17 có hai heading chính. Tách nhãn prerequisite, giữ hai request mẫu tắt. | `SharedIntegrationTest::test_api_http_contains_all_17_templates`. |
