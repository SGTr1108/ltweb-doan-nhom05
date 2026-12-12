# Nghiệm thu nội bộ Catalog và MoMo · 12/12/2026

Lũy, nhánh `feature/catalog-payment-luy-v2`. LU19 bắt đầu từ `90afedb`. Các bản sửa và test đã chốt tại `b5b3556b96db087c339640ed4f18eff6eefa1a9d`. LU20 thu lại log trên checkpoint này. Mốc trước đó gồm `8de6203` (LU09–13), `474ccdf` (LU14–16) và `90afedb` (LU17–18, FIX01).

**Kết luận.** LU19 PASS nội bộ. Chưa tích hợp nhóm. LU02 BLOCKED, LU14–18 end-to-end PARTIAL. PASS chỉ áp dụng kịch bản có bằng chứng, PARTIAL còn thiếu một phần, FAIL là kết quả trái kỳ vọng, BLOCKED thiếu điều kiện chạy, PENDING chờ thực hiện hoặc duyệt. Không suy ra tỷ lệ coverage hay đóng góp từ số test.

## Hai lần đo độc lập

Windows/XAMPP, PHP 8.2.12, Laravel 12.74.0, PHPUnit 11.5.58 và MariaDB 10.4.32. Lệnh và opt-in tại [README](../../README.md). LU20 bổ sung `--log-junit`, ghi stdout/stderr và exit riêng. Mỗi ô kết quả là số test đạt / assertions.

| Suite | LU19 đã nghiệm thu | LU20 thực chạy | LU20 giây JUnit | Exit LU20 |
|---|---:|---:|---:|---:|
| SQLite :memory: | 208 / 2821 | 208 / 2821 | 11,473 | 0 |
| mariadb-search | 18 / 175 | 18 / 175 | 1,227 | 0 |
| mariadb-filter | 2 / 20 | 2 / 20 | 0,381 | 0 |
| mariadb-payment | 1 / 35 | 1 / 35 | 2,175 | 0 |
| Tổng từng lượt | **229 / 3051** | **229 / 3051** | | |

Mỗi lượt 0 FAIL, 0 SKIPPED. Không cộng hai lượt, test con hoặc FX vào tổng. LU19 còn có PHP lint 148/148, Blade compile, Vite build và PSR-12 trên tám tệp đã chọn. LU20 chỉ thay tài liệu, không đo lại các chỉ số build.

### Kiểm chứng dữ liệu

- APP_ENV testing, không config cache, DB_URL rỗng. SQLite tắt cả hai opt-in và loại ba group MariaDB. Dùng session và cache array. Test worker chỉ đổi queue sang database trên SQLite trong test.
- Khi chạy MariaDB, kiểm cấu hình mysql, tên kết nối và SELECT DATABASE() đúng `ltw01_bookstore_test`, VERSION() là MariaDB, InnoDB và opt-in. Search/Filter rollback khi hủy ứng dụng test. Payment rollback hai phiên, không gọi gateway thật. Bật fail-on-skipped và fail-on-empty-test-suite.
- `tools/check.php` trong kho riêng kiểm trước và sau từng group. Với mỗi bảng lấy toàn bộ dòng, serialize từng dòng, sort, đánh lại index, SHA-256 chuỗi serialize của danh sách và ghi count. Cả bốn snapshot LU20 khớp từng byte. So sánh dữ liệu dòng, không kiểm bộ đếm AUTO_INCREMENT.
- Số dòng trước và sau của users, danh_muc, san_pham, hoc_phan, san_pham_hoc_phan lần lượt 6, 5, 45, 10, 54. don_hang, chi_tiet_don, danh_gia, giao_dich_thanh_toan, hoan_tien lần lượt 20, 20, 15, 15, 0.

## Truy vết và tiến độ cá nhân

Tên nhiệm vụ theo [phân công V2](../analysis/06-task-assignment.md). Trạng thái dưới đây là đánh giá trên nhánh cá nhân. Không sửa trạng thái gốc. Tên test rút gọn trỏ tới [tests/Feature](../../tests/Feature).

| Task ID | Nội dung | Triển khai | Nội bộ | End-to-end | Bằng chứng | Còn lại |
|---|---|---|---|---|---|---|
| LU01 | Điều phối kỹ thuật và chốt thiết kế V2 | Có V2 | PARTIAL | PENDING | Phân công và IC | Nhóm xác nhận quyết định |
| LU02 | Xác minh MoMo Sandbox | Có config | BLOCKED | BLOCKED | config/momo.php | Credentials và IPN HTTPS |
| LU03 | Migration, Model và Seeder | Có mã | PARTIAL | PENDING | E03–06, E18–19, BR11–18, snapshot | Fresh clone và seed sạch |
| LU04 | Bootstrap, Icons, Font và Vite | Có mã | PASS | PENDING | NFR04,13, Vite build | Asset trên hosting |
| LU05 | Layout khách hàng | Có mã | PASS | PARTIAL | NFR01–08, SharedFrontendTest, Chrome | Auth và PG03 |
| LU06 | Trang chủ | Có mã | PASS | PARTIAL | FR07–08, HomePageTest | Link sau tích hợp |
| LU07 | Danh sách sản phẩm | Có mã | PASS | PARTIAL | FR09,15–16, ProductIndexTest | BR19–20 với giỏ hàng |
| LU08 | Tìm kiếm tiếng Việt | Có mã | PASS | PENDING | FR10, ProductSearchTest, mariadb-search | Đo trên dữ liệu lớn |
| LU09 | Lọc sản phẩm | Có mã | PASS | PENDING | FR11–13, ProductFilterTest, mariadb-filter | Dữ liệu nhóm |
| LU10 | Sắp xếp và phân trang | Có mã | PASS | PENDING | FR14, NFR10, ProductIndexTest | Browser tích hợp |
| LU11 | Service sản phẩm và dữ liệu đánh giá | Có mã | PASS | PARTIAL | IC08–09, related cards và rating | PG03 và review thật |
| LU12 | REST API sản phẩm | Có mã | PASS | PENDING | FR89–90, API01–02, ProductIndexTest | Client nhóm |
| LU13 | Fetch tìm kiếm | Có mã | PASS | PENDING | FR94, catalog.cjs | JS sau merge |
| LU14 | Khởi tạo MoMo | Có mã | PASS | PARTIAL | FR56–57, IC03, API14, MoMoPaymentTest | Checkout và Create thật |
| LU15 | Trang kết quả thanh toán | Có mã | PASS | PARTIAL | FR58,62, API16, PG11 | Return thật |
| LU16 | Xác minh IPN và idempotency | Có mã | PASS | PARTIAL | FR59,61,65, API15, MoMoMariaDbTest | Public IPN và CC |
| LU17 | Đối soát và hết hạn | Có mã | PASS | PARTIAL | FR60,63, IC10, MoMoSettlementTest | Linh và Query thật |
| LU18 | Hoàn tiền | Có mã | PASS | PARTIAL | FR64–65, IC04, API17, FX | Admin, Refund thật |
| LU19 | Kiểm thử, tích hợp và review | Đã chạy | PASS | PARTIAL | NFR59–60, b5b3556 | CC, worker OS, nhóm |
| LU20 | Tài liệu và bàn giao kỹ thuật | Có tài liệu | PASS | PENDING | NFR43,55–56, README, QA và checklist | Bàn giao và đối chiếu với nhóm |

## Kỳ vọng và kết quả nội bộ

| Phạm vi | Kỳ vọng | Thực tế và bằng chứng |
|---|---|---|
| UC08–12, FR07–16 | Chỉ dữ liệu public, tiếng Việt, khoảng giá gồm biên, ổn định 12/trang | PASS HomePage, ProductIndex, ProductSearch, ProductFilter. MariaDB dùng expected độc lập, kiểm rating và số truy vấn không tăng theo số thẻ. |
| API01–02, FR94 | JSON đúng scope, giới hạn đọc, GET dự phòng | PASS ProductIndex và log catalog. Fetch một lần load so với hai khi tắt JS, kiểm trang kế, 422, empty, lỗi mạng, stale response. |
| NFR12,14–16 | Không N+1, bind SQL, escape HTML, CSRF đúng phạm vi | PASS test catalog và SharedSecurityTest. Có Unicode, % _ !, NUL, UTF-8 lỗi, array, overflow, sort ngoài danh sách, XSS, role và headers. |
| BR73–80, API14–16 | Lấy tổng server, đúng owner, từ chối IPN sai, return không xác nhận | PASS MoMoPaymentTest với chữ ký fixture và HTTP giả. Kiểm replay, late failure, double capture, rollback. |
| BR81–86, IC03/04/10 | Không hủy khi chưa rõ, E19 bền vững và không vượt thực thu | PASS phần dịch vụ qua MoMoSettlementTest. PARTIAL cho chuyển trạng thái đơn, kho, coupon và hủy thật. |
| IC08/09 | Tối đa 4, ưu tiên còn hàng, avg/count hiện hành | PASS ProductIndexTest và SharedIntegrationTest. Chờ Trâm kiểm cập nhật thật. |

### FIX01 · FX01–FX30

Các mã dưới là tình huống kiểm thử trong MoMoSettlementTest và MoMoMariaDbTest, không phải 30 test PHPUnit độc lập. Các kỳ vọng đều đạt ở phạm vi ghi trong bảng.

| Ca | Kỳ vọng đã kiểm | Kết quả |
|---|---|---|
| FX01–03 | Cùng token giữ 1 E19 dù đổi client key, hai token độc lập giữ 2 khoản 30.000đ | PASS |
| FX04–06 | Đổi amount, reason hoặc vượt cap trả 409 | PASS |
| FX07–09 | Replay pending, completed và timeout giữ ID gốc | PASS |
| FX10–12 | Trùng, đến muộn chỉ giữ một nghĩa vụ mỗi khoản thu, rollback không dispatch | PASS |
| FX13–15 | Chặn sai quyền, unique 1062 và lock 1205, hồi quy IC04/API17/IPN/Query | PASS tầng DB và service |
| FX16–19 | Thiếu mã, sửa MAC/nội dung, sai giao dịch hoặc admin bị từ chối | PASS |
| FX20–21 | Chặn hết hạn chưa dùng, replay E19 đã có sau xác thực | PASS |
| FX22–24 | Double-click và mất phản hồi không nhân đôi, hai mã độc lập cùng payload được phép | PASS tuần tự |
| FX25 | Hai khoản 80.000đ trên thực thu 125.000đ chỉ giữ một, tranh khóa và kiểm lại cap | PASS tầng DB |
| FX26–28 | Cấp mã không tạo E19 hay HTTP, kiểm active/admin/CSRF/throttle, không fallback key cũ | PASS |
| FX29–30 | Tách namespace admin, IPN và Query phát hiện cùng khoản bất thường không nhân đôi | PASS mô phỏng |

### Lỗi và recovery

Xem [nguyên nhân LU19-F01–F03](../development/catalog-payment-handoff.md). Sau sửa, ba lớp job giữ ID qua serialize/unserialize, form logout giữ CSRF và API17 có đúng một heading chính. Trong PHPUnit, `queue:work --once` dùng database queue SQLite, thử trùng job, release/expiry unique lock, lỗi trước HTTP, retry 60/180 giây, failed_jobs sau ba lần thử và recovery từ E19. Lỗi ghi sau HTTP được mô phỏng, chỉ Query Refund đến khi xác nhận. Chưa kill/restart tiến trình OS. CC01–10 BLOCKED theo [điều kiện và expected](../development/group-integration-checklist.md). Không suy diễn từ row lock hoặc mô phỏng sang concurrent HTTP.

## Giao diện và minh chứng riêng tư

LU19 chạy Chrome trên fixture local 15 sản phẩm. PG01, PG02 và PG11 ở pending, paid, failed, cancelled, refunding, refunded. 8 trang/trạng thái × 5 chiều rộng (360, 390, 768, 1024, 1440, cao 800) × JS bật/tắt = 80/80 không tràn ngang. Có kiểm Tab, focus và tên control cơ bản. Chưa kiểm đầy đủ bằng screen reader. Nu HTML Checker kiểm 10 mẫu gồm thêm PG02 lọc và lỗi 422, 0 lỗi, 0 cảnh báo, 30 info dấu slash của Vite.

Lighthouse 13.8.0 mobile 412 × 823, DPR 1,75 trên localhost. PG01 `/`, PG02 `/san-pham` và PG11 `/thanh-toan/ket-qua` trạng thái pending đều 100/100 Accessibility, không có failed audit. NFR03 toàn dự án PARTIAL vì thiếu PG03. LU20 đọc lại JSON, không chạy lại Lighthouse hoặc Nu.

LU20 chạy lại ui.cjs và catalog.cjs. Lần đầu Chrome bị EPERM trước khi mở trang. Lần sau cả hai exit 0. Log ui có 16 dòng xác nhận mỗi dòng đã kiểm đủ 5 chiều rộng và bàn phím, cùng kết quả lọc, sort, pagination, clear cho hai chế độ JS. Không dựng lại log lịch sử LU19.

### Chỉ mục an toàn · LTW01-LU19-Evidence-20261212

**LONG-TERM EVIDENCE STORAGE VERIFIED – PASS**

Bản lưu lâu dài nằm trong kho cục bộ ngoài repository, ngoài Temp. Bản gốc trong Temp vẫn còn. Đã đối chiếu `manifest/sha256.csv` và SHA-256 của 55/55 tệp được lập chỉ mục ở cả hai bản. Mỗi bản có 56 tệp tính cả manifest. Cả 24/24 minh chứng gốc LU19 khớp với bảng kiểm kê ban đầu, gồm 3/3 report JSON Lighthouse. Bản lưu còn có 4/4 log PHPUnit, 4/4 JUnit XML, mã thoát và đầy đủ log responsive của LU20.

Giữ raw nội bộ vì HTML có CSRF fixture, công cụ/log có đường dẫn và định danh môi trường. Không chia sẻ raw. Nếu xuất bản đã che dữ liệu, ghi nhãn sanitized và tính hash mới.

| Thư mục | Minh chứng |
|---|---|
| lighthouse, html-validation | PG01.json, PG02.json, PG11.json và 10 HTML gốc |
| logs | nu.log, server.log LU19, lu20-server.log |
| database | Snapshot LU19 và snapshot lu20-* kèm exit |
| browser, tools | ui.cjs, catalog.cjs, log/exit LU20, router.php và check.php |
| phpunit | sqlite, mariadb-search, mariadb-filter, mariadb-payment, mỗi nhóm có .log, .xml JUnit và .exit LU20 |
| manifest | lu19-checkpoint-sha256.csv gốc và sha256.csv theo đường dẫn tương đối cho 55 tệp, không tự băm chính nó |

SHA-256 của `manifest/sha256.csv` là `a6d27c382d6fe09991b9011d8f82e9f7399b5533fa87aeb6c7b698733ec90ceb`. Đối chiếu bằng `Get-FileHash` rồi kiểm từng File, Bytes và SHA256 từ gốc kho. Bản gốc LU19 có 24 tệp khớp manifest trước và sau sao chép. SHA-256 tệp snapshot khác nhau giữa hai lượt do encoding và xuống dòng. Sau khi giải mã và chuẩn hóa xuống dòng LF, cả chín bản có cùng SHA-256 `8090bd906ebf91156eca9954acd7ab3284d68bd56cd38522e2c7e73d72ed8dcd`.

Kiểm tra từ thư mục gốc bản lưu riêng, không cần chạy lại test. Chỉ dùng manifest sau khi đã so hash với giá trị trên.

```powershell
$index = 'manifest/sha256.csv'
if ((Get-FileHash $index).Hash -ne 'a6d27c382d6fe09991b9011d8f82e9f7399b5533fa87aeb6c7b698733ec90ceb') { throw 'Manifest' }
foreach ($item in (Import-Csv $index)) {
    $file = Get-Item -LiteralPath $item.File -ErrorAction Stop
    if ($file.Length -ne [long]$item.Bytes -or (Get-FileHash -LiteralPath $file.FullName).Hash -ne $item.SHA256) { throw $item.File }
}
```
