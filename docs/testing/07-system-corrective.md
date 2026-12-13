# GI05B • Bàn giao sửa lỗi hệ thống • 13/12/2026

Nhóm 05, Team Leader – Integration. Mốc đối chiếu GI05A là da55ca7. Thay đổi cục bộ chờ GI05C, giữ push. Không thay nội dung V2 hay xác nhận hoàn tất phân công. Chưa có bản gốc sổ tay V4 để đối chiếu độc lập. Chỉ 14/56 UC có luồng chi tiết, còn thiếu 42.

## Quyết định và phạm vi

- D01/D09 giữ marker kỹ thuật unique theo user và token, không TTL. D02 dùng mã khi tạo đơn COD hoặc đơn zero. D03/D10 giữ lượt MoMo, dùng đúng một lần khi accepted, không giải phóng do bất thường.
- D04 kiểm tra chủ đơn E12 hoàn tất và E13. D05 thu đủ COD và ghi E18. D06 giữ intent phía server, giới hạn 10 preview và request_hash. D07 ưu tiên floor VND, phần trăm trước số tiền cố định. D08 không bắt buộc API xóa cả giỏ. D11 xem bên dưới.
- D12 dùng E18 ma_giao_dich, E19 nguoiYeuCau, phân biệt số yêu cầu và thực hoàn. Hai trang chỉ đọc.
- D13 lưu ảnh mới đường dẫn ngẫu nhiên, khóa lại sản phẩm, cập nhật pivot trong transaction. Dọn khi rollback hoặc sau commit, kiểm tra cả sản phẩm và ảnh snapshot E13. Nếu bị ngắt giữa hai hệ thống hay không xóa được, có thể còn file rác. Log mã băm đường dẫn. Chưa chứng minh tranh chấp đồng thời trên MariaDB. Không tự động dọn kho.
- D14 FR04 áp dụng Customer và Admin. PG15 vẫn dành cho Customer. Admin có GET riêng, cùng PUT kiểm tra mật khẩu hiện tại, đổi hash và session.
- D15 dùng hoan_tat_at DATETIME theo UTC của ứng dụng, lấy biên Asia/Ho_Chi_Minh và gom ngày theo UTC+7 hiện hành. Tháng chỉ cộng các ngày trong bộ lọc. Giữ scope tinhDoanhThu, không cộng giao dịch nhiều lần hoặc tự trừ E19. API13 giữ chuỗi ngày. Khi chỉ nhập ngày cuối, báo cáo dùng 30 ngày kết thúc vào ngày đó.
- D16 dùng Chart.js qua Vite, dữ liệu JSON escape trong thuộc tính, giữ bảng HTML. D17 xác nhận xóa bằng listener submit. Khi JS tắt, form vẫn hoạt động nhưng không hỏi lại. Nếu bắt buộc xác nhận độc lập JS, cần phê duyệt trang trung gian phía server có nonce một lần gắn user, resource, phiên bản và kiểm quyền lại tại DELETE.
- D18 chỉ đề xuất phục hồi. D19 chỉ format PHP thuộc bản sửa. D20 cập nhật tình trạng và bằng chứng. D21 giữ kiểm thử ngoài môi trường cô lập cho GI06.

## BR66 • F005 • DEFERRED RISK

DonHangService tạo confirmation chứa ID dòng E08, sản phẩm, số lượng, giá và updated_at. Sau commit, cleanupCart khóa giỏ, xóa có điều kiện. GioHangService theo D11 tăng mốc logic ít nhất một giây khi thay số lượng dưới khóa. Đây không phải thời gian thực tuyệt đối. Khóa user, idempotency_key và request_hash cho phép phát lại đúng yêu cầu kèm confirmation gốc dù hết session. Payload khác trả 409. previousOrder ngăn preview cũ vượt qua đơn vừa tạo.

Nếu đã commit nhưng cleanup lỗi và mất confirmation, hash E12 không phục dựng được phiên bản E08. E13 lưu chi tiết hàng, không chứng minh danh tính dòng giỏ. Intent mới có thể thấy đơn vừa tạo là previousOrder hợp lệ và đặt lại dòng sót. Không suy diễn từ lịch sử. Cả hai phương án sau cần duyệt schema và contract riêng.

| Hạng mục | A • Nhật ký cleanup bền vững | B • Đánh dấu dòng đã đặt |
|---|---|---|
| Schema và migration | Thêm bảng theo order, cart, line, version, product, quantity, trạng thái. Unique line/version và index theo trạng thái. Không suy diễn bản ghi cũ | Thêm revision và consumed_order_id nullable vào E08, index theo giỏ và trạng thái. Khởi tạo revision, để trống liên kết lịch sử |
| Contract | Service nội bộ ghi và phát lại sự kiện theo order. Preview phải giải quyết dòng pending trước khi tạo intent | Mọi reader, merge, writer và checkout chỉ dùng dòng active. Ghi mới sau khi mua phải thay thế dòng consumed dưới khóa, tăng revision để giữ unique giỏ/sản phẩm |
| Transaction | Ghi sự kiện cùng transaction E12. Sau commit khóa giỏ rồi dòng, so khớp version, xóa và đánh dấu kết quả trong một transaction | Đánh dấu đúng revision trong transaction đặt đơn, chỉ xóa vật lý sau commit nếu order và revision còn khớp |
| Crash và retry | Đọc pending khi mở giỏ hoặc worker. Retry có giới hạn, dòng đã mất là hoàn tất, đổi phiên bản thì bỏ qua và ghi nhận | Dòng consumed không xuất hiện sau restart. Dọn lại theo order và revision, không tác động dòng mới. Không cần confirmation cũ |
| Concurrency | Khóa cùng thứ tự user, giỏ, dòng. Ngăn hai consumer nhận cùng việc và xử lý deadlock bằng retry có giới hạn | Mọi writer phải tăng revision. Cần triển khai đồng bộ để client cũ không phục hồi dòng consumed |
| Regression | Mất session, crash trước và sau commit, retry song song, intent mới, đổi số lượng rồi đổi lại, sai chủ | Rollback, thêm lại cùng SKU, merge giỏ, hai checkout, dọn lặp, đọc khi dọn, sai chủ và phiên bản |

Ưu tiên xem xét A vì giữ cấu trúc E08, đổi lại phải vận hành hàng đợi và kiểm soát pending. Không triển khai phương án nào tại GI05B.

## Điều kiện trước nghiệm thu

INFRA-F01 – OPEN – BACKUP AND RECOVERY PLAN REQUIRED. Giữ nguyên MariaDB mysql.db, lỗi 1030, Aria 176 và 1034. Cần backup có kiểm tra khôi phục và phê duyệt môi trường MariaDB riêng trước 21 ca bị bỏ qua, SQL ngày tháng, lock, race ảnh, checkout và thanh toán. GI06 cần browser QA với CSP production, kiểm tra responsive, cancel/confirm, lịch sử trình duyệt, bảng không JS, dashboard và đổi mật khẩu. Cần cấu hình, quyền và bộ dữ liệu riêng cho routing, MoMo Sandbox và email thật. Không dùng kết quả SQLite để ký nghiệm thu hạ tầng.

## Kiểm chứng và truy vết

Bằng chứng lịch sử trước khi resume GI05B-05. PHPUnit 338 lượt, 317 đạt, 21 bỏ qua MariaDB, 4.225 assertion, không lỗi. IntegrationSafetyTest 1/14 trước regression. SQLite :memory:, storage fake, không gọi dịch vụ thật. Admin 31/239, Node 8/8, Vite production thành công tại thư mục tạm. Không đo coverage. Pint 11/11 file PHP sửa đạt, toàn kho còn 81 file lỗi. Cần checkpoint chỉ định dạng riêng.

Quy ước bằng chứng trong tests/Feature gồm P = Admin/ProductImageTest, T = Admin/AdminOrderAndStatsTest, C = Admin/AdminCatalogAndPromoTest, A = Admin/AdminPasswordTest, U = TramFeatureTest và IntegrationTramTest, H = SharedSecurityTest. J là tests/admin.test.mjs. RUNTIME chỉ áp dụng cho ca đã nêu, không xác nhận toàn bộ Definition of Done.

| ID | GI05A | Thay đổi | Test | Kết quả thực tế | Còn thiếu | GI05B |
|---|---|---|---|---|---|---|
| FR04 | PARTIAL | Form Admin, PUT chung|A U|Đổi, chặn sai mật khẩu, giữ phân quyền|QA UI|RUNTIME |
| UC04 | PARTIAL | Form Admin, PUT chung|A U|Đổi, chặn sai mật khẩu, giữ phân quyền|QA UI|RUNTIME |
| PG15 | PARTIAL | Form Admin, PUT chung|A U|Đổi, chặn sai mật khẩu, giữ phân quyền|QA UI|RUNTIME |
| FR71 | PARTIAL | Khóa và kiểm tra tham chiếu|P|FK rollback giữ ảnh và pivot|Race thật|RUNTIME |
| FR82 | PARTIAL | Khóa và kiểm tra tham chiếu|P|FK rollback giữ ảnh và pivot|Race thật|RUNTIME |
| FR72 | PARTIAL | Bù trừ upload sau lỗi|P T|Giữ file chung, ảnh lịch sử và ảnh đã commit|Crash, storage outage|PARTIAL |
| UC46 | PARTIAL | Bù trừ upload sau lỗi|P T|Giữ file chung, ảnh lịch sử và ảnh đã commit|Crash, storage outage|PARTIAL |
| NFR32 | PARTIAL | Bù trừ upload sau lỗi|P T|Giữ file chung, ảnh lịch sử và ảnh đã commit|Crash, storage outage|PARTIAL |
| NFR25 | PARTIAL | Giữ validation, sinh tên an toàn|P C|PNG hợp lệ, chặn tệp sai|Ma trận MIME và cấu hình máy chủ|PARTIAL |
| FR81 | FAIL | Đối chiếu trường E18 và E19|T|Tìm mã, xem hai khoản hoàn, dữ liệu giữ nguyên|Đối soát provider và DoD|PARTIAL |
| UC53 | FAIL | Đối chiếu trường E18 và E19|T|Tìm mã, xem hai khoản hoàn, dữ liệu giữ nguyên|Đối soát provider và DoD|PARTIAL |
| SA13 | FAIL | Đối chiếu trường E18 và E19|T|Tìm mã, xem hai khoản hoàn, dữ liệu giữ nguyên|Đối soát provider và DoD|PARTIAL |
| PG38 | FAIL | Mã chính thức và lọc|T|Ký tự đặc biệt, lọc, trang 2|Browser|RUNTIME |
| PG39 | FAIL | Requester và hai số tiền|T|Có và không có hoàn, requester null|Browser|RUNTIME |
| FR86 | PARTIAL | Tổng tháng từ ngày VN|T|Qua năm, 17h UTC, nhiều ngày|SQL MariaDB|RUNTIME |
| BR104 | PARTIAL | Tổng tháng từ ngày VN|T|Qua năm, 17h UTC, nhiều ngày|SQL MariaDB|RUNTIME |
| BR102 | PASS – RUNTIME VERIFIED | Dùng lại scope đủ điều kiện|T|Đơn zero được đếm, bỏ hủy, chưa trả và đã hoàn|Concurrency|RUNTIME |
| FR88 | FAIL | Vite và bảng ngày/tháng|T J build|Hai bộ dữ liệu, khoảng rỗng, bỏ JSON lỗi|Canvas thật|PARTIAL |
| UC55 | FAIL | Vite và bảng ngày/tháng|T J build|Hai bộ dữ liệu, khoảng rỗng, bỏ JSON lỗi|Canvas thật|PARTIAL |
| PG40 | FAIL | Vite và bảng ngày/tháng|T J build|Hai bộ dữ liệu, khoảng rỗng, bỏ JSON lỗi|Canvas thật|PARTIAL |
| SA17 | FAIL | Vite và bảng ngày/tháng|T J build|Hai bộ dữ liệu, khoảng rỗng, bỏ JSON lỗi|Canvas thật|PARTIAL |
| SA16 | PARTIAL | Giữ KPI và chuỗi ngày|T|4 đơn, 40.010 đ, không thêm khóa tháng API|MariaDB, toàn bộ filter|PARTIAL |
| API13 | PARTIAL | Giữ KPI và chuỗi ngày|T|4 đơn, 40.010 đ, không thêm khóa tháng API|MariaDB, toàn bộ filter|PARTIAL |
| NFR22 | PARTIAL | Bỏ CDN và inline JS Admin|H J T C|Header production và markup đạt|Browser CSP|PARTIAL |
| PG20 | PARTIAL | Listener dùng chung|C J|CSRF, DELETE, hủy, chặn gửi đôi|Không xác nhận nếu tắt JS|PARTIAL |
| PG23 | PARTIAL | Listener dùng chung|C J|CSRF, DELETE, hủy, chặn gửi đôi|Không xác nhận nếu tắt JS|PARTIAL |
| PG26 | PARTIAL | Listener dùng chung|C J|CSRF, DELETE, hủy, chặn gửi đôi|Không xác nhận nếu tắt JS|PARTIAL |
| PG29 | PARTIAL | Listener dùng chung|C J|CSRF, DELETE, hủy, chặn gửi đôi|Không xác nhận nếu tắt JS|PARTIAL |
| PG32 | PARTIAL | Listener dùng chung|C J|CSRF, DELETE, hủy, chặn gửi đôi|Không xác nhận nếu tắt JS|PARTIAL |
| NFR07 | PARTIAL | Hỏi trước khi xóa|C J|Hủy, xác nhận và chặn gửi đôi|Chưa bao phủ toàn bộ phản hồi và validation|PARTIAL |
| FR78 | PARTIAL | Eager load lịch sử đơn|T|Một SELECT lịch sử, render trạng thái|Chưa nghiệm thu toàn bộ quản lý đơn|PARTIAL |
| NFR11 | PARTIAL | Eager load lịch sử|T C|Một SELECT mỗi quan hệ, giữ học phần|Chưa benchmark toàn hệ thống|PARTIAL |
| NFR41 | PARTIAL | Eager load lịch sử|T C|Một SELECT mỗi quan hệ, giữ học phần|Chưa benchmark toàn hệ thống|PARTIAL |
| BR66 | PASS – RUNTIME VERIFIED | Chỉ review D11|DonHangService, GioHangService|Replay đúng hash và so phiên bản|Mất confirmation|DEFERRED |
| FR49 | PARTIAL | Rà soát rủi ro đặt lại dòng sót|DonHangService|Intent mới vẫn có thể đặt lại|Chưa nghiệm thu tranh chấp tồn kho|PARTIAL |
| NFR59 | PARTIAL | Thêm regression và ma trận|PHPUnit Node|317 và 8 đạt|21 skip, V4, browser|PARTIAL |
| NFR60 | PARTIAL | Thêm regression và ma trận|PHPUnit Node|317 và 8 đạt|21 skip, V4, browser|PARTIAL |
| NFR42 | FAIL | Pint giới hạn|Pint --test|11 file đạt|81 file còn lỗi|FAIL |

### Đối chiếu phạm vi của 38 dòng

Đã so ID và trạng thái GI05A của cả 38 dòng với FR, BR, UC, NFR, PG, API và Tasks trong phụ lục. Người phụ trách bản sửa là Team Leader – Integration. Phân công V2 vẫn giữ nguyên.

- Trâm phụ trách FR04, liên quan E01, UC04 và PG15. Trang Admin riêng không cấp quyền vào hồ sơ Customer.
- Sang phụ trách FR71/72/82 và UC46. E04, E06, E13, E15 liên quan lưu ảnh, pivot và tham chiếu. Kiểm tra cả E08 và E20 trước xóa. PG20/23/26/29/32 ứng với E04/03/05/09/16. FR78 đọc E12/E14, không đổi IC05 chuyển trạng thái hay IC06 tồn kho.
- SA13 của Sang liên quan FR81, UC53, PG38/39, E18/19 và E01. Chỉ đọc kết quả. Không gọi IC03 khởi tạo thanh toán hay IC04 tạo hoàn tiền. SA16 và SA17 của Sang liên quan E12, BR102/104, FR86/88, UC55, PG40 và API13. Không suy rộng tới toàn bộ FR87/93 hoặc DoD.
- Linh phụ trách FR49. BR66 là rủi ro liên quan đặt lại dòng E08 sau commit E12, không chứng minh toàn bộ kiểm soát tồn kho FR49. IC01 hợp nhất giỏ độc lập với cleanup. Không sửa IC01–IC10.
- NFR07/11/22/25/32/41 chỉ có bằng chứng theo thao tác ghi tại từng dòng. NFR59/60 còn thiếu browser và môi trường thật. NFR42 vẫn FAIL. Không suy rộng từ số ID đã đối chiếu sang coverage.

## Bàn giao kiểm chứng GI05B-05

Bằng chứng cũ nằm trong thư mục tạm LTW01-GI05B-1797135204219. tests.txt ghi 338 lượt, 4.225 assertion, 21 skip. active.json và full.json ghi 30 và 81 file lỗi. Active quét trực tiếp cả hai file bootstrap/cache sinh tự động. pint-debt.txt liệt kê 81 file gồm legacy 33, database 16, app 14, tests 12, thanhvien 4, bootstrap 1 và routes 1. So với 82 file ban đầu, DonHangController đã đạt. dist có bundle app và auto. Admin 31/239, Node 8/8 và build exit 0 theo nhật ký trước. Không cộng các nhóm giao nhau.

Kiểm tra mới khi resume gồm IntegrationSafetyTest 1 test/14 assertion rồi hai test khai báo và đăng ký route trong CartAndCheckoutTest 2/611, exit 0. Collector thu các khai báo từ routes/web.php và chín module trước khi router ghi đè, đối chiếu tên, method/domain/URI và action. Test thứ hai kiểm tra collection đăng ký. Admin dùng auth, active, admin. API13 thêm throttle:api-read. PUT mật khẩu dùng auth và active. CSRF chỉ miễn IPN trong cấu hình ứng dụng.

Guard trước RefreshDatabase, APP_ENV testing, GI03B_ISOLATE=1, SQLite :memory:, DB_URL rỗng, kiểm PDO và PRAGMA, loại kết nối phụ, không config cache, cache/session/mail array, queue sync và chặn HTTP ngoài fake. Không upload trong hai test route. Kiểm tra tĩnh đạt trên 11 file PHP sửa, 144 khai báo và 113 tham chiếu Blade literal. Không suy rộng sang tên view động. Hash xxh128 của 11 file PHP khớp scope.cache của Pint. Không có manifest nội dung gắn với lần chạy PHPUnit, JS hoặc Vite cũ. Timestamp và cache Pint không chứng minh toàn bộ source trùng bản từng chạy. GI05C phải chạy mới.

## Danh mục file và nhóm commit đề xuất

Đường dẫn tương đối từ thư mục nêu ở mỗi nhóm. Dấu + là file mới. Không stage hay commit trong GI05B.

1. **fix(admin): protect product images across transactions** — app/Services/Admin/ProductImages.php (+) lưu và dọn ảnh, app/Http/Controllers/Admin/SanPhamController.php khóa, pivot và xóa, tests/Feature/Admin/ProductImageTest.php (+) rollback, FK và lỗi storage. Lấy riêng hunk kiểm tra E13 của AdminOrderAndStatsTest.
2. **fix(admin): align transaction and refund views with E18 and E19** — app/Http/Controllers/Admin/GiaoDichController.php lọc và load requester, resources/views/admin/giao-dich/index.blade.php mã chính thức, show.blade.php phân biệt hai khoản hoàn, hunk giao dịch trong tests/Feature/Admin/AdminOrderAndStatsTest.php.
3. **feat(admin): reuse the authenticated password flow** — routes/modules/admin.php GET, resources/views/layouts/partials/admin-sidebar.blade.php liên kết, resources/views/admin/password.blade.php (+) trang quản trị, resources/views/account/profile.blade.php include, password-form.blade.php (+) form chung, tests/Feature/Admin/AdminPasswordTest.php (+) quyền và session.
4. **fix(stats): aggregate Vietnam revenue and load charts via Vite** — app/Services/Admin/ThongKeService.php gom ngày/tháng, app/Http/Controllers/Admin/ThongKeController.php kiểm khoảng và truyền dữ liệu, resources/views/admin/thong-ke/doanh-thu.blade.php bảng và canvas, resources/js/app.js khởi tạo, resources/js/admin.js (+) đọc JSON và tạo biểu đồ, tests/admin.test.mjs (+) kiểm dữ liệu, hunk thống kê trong AdminOrderAndStatsTest.php.
5. **fix(admin): confirm deletes under CSP and eager load histories** — trong resources/views/admin, san-pham/index.blade.php xác nhận sản phẩm, danh-muc/index.blade.php danh mục, hoc-phan/index.blade.php học phần, ma-giam-gia/index.blade.php mã giảm giá, khu-ky-tuc-xa/index.blade.php KTX. don-hang/show.blade.php dùng lịch sử từ app/Http/Controllers/Admin/DonHangController.php, san-pham/edit.blade.php dùng năm biến động từ SanPhamController. tests/Feature/Admin/AdminCatalogAndPromoTest.php kiểm form và học phần. Kèm hunk lịch sử trong AdminOrderAndStatsTest và listener trong app.js, admin.js, admin.test.mjs. Tách hunk theo phụ thuộc, kiểm tra từng nhóm build được trước commit.
6. **docs(integration): record GI05B acceptance evidence and open risks** — README.md trạng thái, docs/design/06-integration-contracts.md ghi chú IC, docs/testing/07-system-corrective.md (+) truy vết, quyết định, ma trận và bàn giao.

## Ma trận kết luận

Mã F thuộc GI05A, N thuộc GI05B. Cột nhóm dẫn đến danh mục file trên. S là Laravel feature test trên SQLite cô lập, P dùng thêm storage fake, J là Node với đối tượng mô phỏng, V là build tạm, R là review tĩnh. RED/GREEN là lịch sử trừ khi ghi rõ. Không dựng RED cho mục chỉ review.

| ID và mức gốc | Vấn đề và nguyên nhân | Xử lý và file | Yêu cầu | RED | GREEN và môi trường | Trạng thái | Rủi ro, kiểm tra hoãn và khuyến nghị |
|---|---|---|---|---|---|---|---|
| F001 HIGH | Chi tiết 500, mã sai do dùng thuộc tính và quan hệ ngoài schema | Nhóm 2 dùng mã E18, requester nullable, yêu cầu và thực hoàn E19 | FR81 UC53 PG38/39 SA13 | RelationNotFoundException, thiếu mã chi tiết | S/T tìm kiếm, trang 2, hai refund, snapshot E12/18/19 không đổi, chặn sai quyền | FIXED – RUNTIME VERIFIED | GI06 kiểm dữ liệu MariaDB và đối soát thật |
| F002 MEDIUM | CDN và script inline không phù hợp CSP | Nhóm 4 import tự động, JSON escape, bảng HTML | FR88 UC55 PG40 NFR22 SA17 | R thấy CDN và script, J thiếu module, chưa tái hiện CSP thật | S/T H, J và V đạt | FIXED – STATIC VERIFIED | GI06 đo render canvas và CSP trên browser |
| F003 MEDIUM | Chỉ có chuỗi ngày, ngày bắt đầu mặc định lệch khi chỉ có ngày cuối | Nhóm 4 GROUP BY ngày VN, tổng tháng trong khoảng | FR86 BR102/104 SA16/17 API13 | monthly null, sai from | S/T qua năm, zero, đã hoàn, KPI và JSON ngày | FIXED – RUNTIME VERIFIED | GI06 kiểm UTC lưu thực, DATE_ADD và dữ liệu biên |
| F004 HIGH | File có thể mất trước khi DB thành công do thiếu bù trừ | Nhóm 1 đường dẫn riêng, khóa, rollback, afterCommit và kiểm tham chiếu | FR71/72/82 UC46 NFR25/32 | P 12 failure và 1 risky trên 13 ca đầu | P và C 17/96 gồm FK, stale model, file chung và lỗi dọn | FIXED – RUNTIME VERIFIED | Crash có thể để file rác, kiểm nhiều tiến trình tại GI06 |
| F005 DEFERRED RISK | Mất confirmation sau lỗi cleanup vì không lưu phiên bản theo đơn | Nhóm 6 chỉ đề xuất A/B, DonHangService và GioHangService giữ nguyên | BR66 FR49 NFR30 | R phân tích crash window | Chưa có GREEN durable recovery | DEFERRED BY APPROVAL | Trưởng nhóm chọn phương án trước migration và test crash |
| F006 DEFERRED RISK | Hạ tầng lỗi và thiếu môi trường thật được phê duyệt | Nhóm 6 giữ hold, không đổi hạ tầng | NFR26/28/29/35/47 IC01–04 IC10 | Lịch sử 1030, Aria 176, 1034 | 21 skip, dịch vụ thật NOT VERIFIED | BLOCKED | GI06 sau backup và thử khôi phục |
| F007 MEDIUM | Admin thiếu lối vào do PG15 dành Customer | Nhóm 3 GET riêng và PUT chung | FR04 PG15 UC04 | GET 404 và thiếu liên kết | S/A U hash, session, sai mật khẩu, vai trò, tài khoản khóa | FIXED – RUNTIME VERIFIED | GI06 kiểm điều hướng và phiên thật |
| F008 LOW | Blade gọi lại quan hệ đã load | Nhóm 5 load có thứ tự và giới hạn, dùng property | NFR41/11 FR78 | S hai SELECT mỗi quan hệ | S/T C một SELECT mỗi quan hệ, giữ học phần | FIXED – RUNTIME VERIFIED | Không suy luận tốc độ, benchmark riêng nếu cần |
| F009 MEDIUM | onsubmit inline trên năm form | Nhóm 5 listener submit theo từng form | NFR07/22 PG20/23/26/29/32 | R thấy inline, C fail markup, J thiếu export | S/C CSRF và DELETE, J hủy, gửi một lần và pageshow | FIXED – STATIC VERIFIED | Không JS không hỏi lại, GI06 kiểm browser và quyết định fallback |
| F010 TEST GAP | Thiếu kiểm tra side effect và biên | Nhóm 1–5 thêm assertions | NFR59/60 FR81/88 | Các lỗi F001–004,007–009 | S/P J, thêm 23 lượt PHPUnit và 178 assertion | PARTIAL | GI05C chạy mới, GI06 bổ sung acceptance thật |
| F011 DOCUMENTATION GAP | Trạng thái cũ và thiếu tài liệu gốc | Nhóm 6 cập nhật status và bàn giao | FR37 BR42 UC32 NFR60 CH15 | R README chờ tích hợp, ghi chú chưa có PHP | R đối chiếu 38 ID, không xác nhận FR37/BR42/UC32 toàn phần | PARTIAL | Xin V4 gốc và duyệt bổ sung 42 luồng riêng |
| F012 LOW | Nợ định dạng ngoài bản sửa | Nhóm 1–5 chỉ Pint PHP được sửa | NFR42 | Pint 82 file | Scoped 11/11, active 30 lỗi, full 81 lỗi | PARTIAL | Full FAIL, cần checkpoint formatting riêng |
| N01 MEDIUM | Update không file có thể ghi null do trường nullable | Nhóm 1 bỏ hinh_anh khỏi dữ liệu chung | FR72 NFR32 | P mất đường dẫn | P giữ nguyên file và path | FIXED – RUNTIME VERIFIED | GI06 kiểm multipart thật |
| N02 MEDIUM | Dọn ảnh chỉ xét E04 nên xóa file snapshot E13 | Nhóm 1 ProductImages và T kiểm ChiTietDon trước xóa | FR71/72/82 NFR32 | P/T thiếu file snapshot | S/T với fake disk, Admin 31/239 | FIXED – RUNTIME VERIFIED | GI06 kiểm race và chi phí tra snapshot |

## Gates và điều kiện bàn giao

Trích nguyên văn mục 22 của prompt GI05B. Tiêu chí áp dụng chung, không có rubric riêng từng gate. Tiêu chí chi tiết riêng ngoài tên gate là UNKNOWN. Bảng sau là đánh giá cho bước review.

> ## 22. Mandatory Acceptance Gates
> Gate A – Git Integrity.
> Gate B – Corrective Scope Integrity.
> Gate C – HIGH Findings Resolution.
> Gate D – Functional Correctness.
> Gate E – Security and Data Integrity.
> Gate F – Automated Regression.
> Gate G – Requirement Traceability.
> Gate H – Documentation and Deferred Risk Register.
> Ghi PASS, PARTIAL, FAIL hoặc BLOCKED cho từng gate.
> Điều kiện sẵn sàng GI05C:
> - F001 và F004 có corrective evidence phù hợp.
> - Không có CRITICAL/HIGH mới chưa xử lý trong corrective scope.
> - Không regression failures/errors.
> - Không security regression.
> - Không development database side effects.
> - Không unauthorized schema/contract changes.
> - Không làm mất lịch sử Git.
> - Deferred risks được ghi nhận đầy đủ.
> GI05C readiness không đồng nghĩa release readiness.

| Gate gốc | Đánh giá | Căn cứ | Giới hạn và việc GI05C |
|---|---|---|---|
| A – Git Integrity | PASS | da55ca7, parent 301eba0, ancestry 11/11, index trống | Giữ 23 M và 8 file mới, kiểm lại trước stage |
| B – Corrective Scope Integrity | PASS | 31 file trong phạm vi, resume chỉ sửa 3 tài liệu | Kiểm cả untracked, không thay schema, dependency, contract |
| C – HIGH Findings Resolution | PASS | F001 và F004 có RED/GREEN, không thấy HIGH/CRITICAL mới còn mở trong phạm vi | Chạy lại T và P trên bản review, chưa chứng minh concurrency |
| D – Functional Correctness | PARTIAL | Trang giao dịch, password, chuỗi ngày/tháng và bảng đã có ca tự động | GI05C chạy lại Admin, GI06 kiểm MariaDB và UI thật |
| E – Security and Data Integrity | PARTIAL | Guard, phân quyền, CSRF, hash, snapshot và rollback có evidence, chưa thấy regression | GI05C kiểm quyền và side effect, GI06 kiểm CSP, race và crash window |
| F – Automated Regression | PASS | Lượt cũ không failure/error, 21 skip tách riêng, route mới 2/611 | Chỉ xét lượt đã thực thi. GI05C chạy mới với manifest, Pint toàn kho vẫn FAIL ở NFR42 |
| G – Requirement Traceability | PASS | 38/38 ID và trạng thái gốc khớp phụ lục | Kiểm mapping khi chia commit, không nâng toàn bộ FR |
| H – Documentation and Deferred Risk Register | PASS | Có D12–21, N01–02, hai đề xuất BR66 và danh mục hoãn | GI05C bảo toàn open items, V4 và 42 UC chưa khép |

GI05C chờ phê duyệt. Chụp manifest nội dung cả file mới, xác minh Git và guard, chạy mới Admin, PHPUnit đầy đủ, Node, Vite vào thư mục tạm, lint, Pint ba phạm vi, route và scan. Dừng nếu guard sai, regression mới hoặc scope lệch. Kiểm diff từng nhóm và chỉ commit theo phê duyệt riêng. Giữ push và merge. GI06 tiếp tục giữ các điều kiện hạ tầng ở trên, kiểm nhiều tiến trình độc lập, W3C, Lighthouse, JavaScript tắt, browser CSP và dịch vụ thật theo phê duyệt. Triển khai production chưa được phép.
