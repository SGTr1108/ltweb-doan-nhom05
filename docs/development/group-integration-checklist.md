# Tích hợp nhóm 05 · Kế hoạch 13/12/2026

Chưa merge hay kiểm tra nhánh khác. Mỗi người xác nhận commit nguồn, ghi mã commit tích hợp, môi trường, expected/actual, người review và bằng chứng đã che thông tin riêng. Giữ lịch sử cá nhân, review PR theo từng bước và không chọn hàng loạt ours/theirs. Đối chiếu [IC V2](../design/06-integration-contracts.md), [hành vi hiện tại](catalog-payment-handoff.md) và [báo cáo gốc](../testing/05-catalog-payment-qa.md).

## 1. Khóa nền tảng và đối chiếu tệp chung

Đây là nguy cơ cần kiểm tra, chưa xác nhận conflict.

| Tệp hoặc nhóm | Cách kiểm tra trước khi nhận thay đổi |
|---|---|
| `app/Providers/AppServiceProvider.php`, `app/Contracts/`, `app/DTOs/` | So chữ ký, kiểu trả về, binding IC03/04/08/10, không mất throttle. Chạy SharedIntegrationTest. |
| `routes/web.php`, `routes/modules/`, `bootstrap/app.php` | Kiểm route name, thứ tự, web middleware và CSRF. Chỉ IPN được miễn. Chạy route:list và SharedSecurityTest. |
| `resources/views/layouts/partials/header.blade.php` | Giữ search GET, liên kết đúng quyền và form logout POST có _token hợp lệ. Kiểm trạng thái guest, customer, admin. |
| `resources/js/app.js`, `resources/css/app.css`, `api.http` | So import Bootstrap, Fetch, CSS và 17 heading kể cả prerequisite API17. Build Vite và test không JS. |
| `composer.lock`, `package-lock.json` | Đối chiếu manifest, giải quyết từng thay đổi có chủ đích rồi kiểm cài sạch. |
| `database/seeders/DatabaseSeeder.php`, `database/migrations/` | Kiểm thứ tự FK, khóa unique, enum, seed chỉ local/testing. Thử trên DB mới được duyệt. Không sửa lịch sử DB đang dùng. |

## 2. Trâm · Auth, PG03 và đánh giá

- [ ] Tích hợp auth/session trước checkout. Kiểm active, owner, chuyển phiên, logout và header cùng Sang. Chạy SharedSecurityTest và HomePageTest.
- [ ] IC08 `SanPhamServiceInterface::laySanPhamLienQuan(SanPham $product, int $limit = 4): Collection` dùng Eloquent Collection. PG03 dùng slug, API02 dùng ID. Ẩn sản phẩm và danh mục không hoạt động, kiểm thứ tự còn hàng, loại chính nó và giới hạn bốn.
- [ ] IC09 `SanPham::danhGias(): HasMany`. Sau khi có đơn đủ điều kiện, kiểm điểm trung bình và số lượt sau thêm, sửa, xóa nếu được phép. Chạy ProductIndexTest và API01–02. Không truy vấn trong vòng lặp Blade.
- [ ] Đo Lighthouse PG03 ≥90 và Nu Checker 0 lỗi, lưu report riêng trước khi kết luận NFR03.

## 3. Linh · Checkout và hủy đơn

- [ ] IC03 `ThanhToanServiceInterface::khoiTaoMoMo(DonHang $order): PaymentInitResult`. Commit đơn, kho và coupon trước, xác minh chủ đơn và tổng server. Bỏ qua COD, đơn 0đ, hết hạn hoặc không hợp lệ. Kiểm timeout, IPN đến trước Create response và browser return bằng MoMoPaymentTest.
- [ ] IC04 `HoanTienServiceInterface::taoYeuCau(GiaoDichThanhToan $transaction, RefundReason $reason, int $amount, string $businessKey, ?User $actor): HoanTien`. Ghi E19 cùng transaction hủy. Dùng lại `cancel:{receiptId}:{eventId}` từ sự kiện bền vững khi retry. Rollback không dispatch. Kiểm cùng khóa chỉ một E19, cap không vượt thực thu.
- [ ] IC10 `DonHangServiceInterface::huyDonHetHan(DonHang $order, VerifiedGatewayResult $result): ExpiryResult`. Đối chiếu transactionId, requestId, gatewayOrderId, số tiền, status, verifiedAt và nguồn. Khóa lại theo thứ tự chung, kiểm hạn, E12 accepted pointer, E18 và bằng chứng mới nhất. Không hủy khi đã trả hoặc chưa rõ. Hoàn kho và coupon đúng một lần, ghi lịch sử. Kiểm cancelled, reconciliationRequired và replayed.
- [ ] Chạy MoMoSettlementTest rồi kiểm IPN cạnh tranh hủy thật trong môi trường tích hợp. Hoàn tất kiểm tra quyền review cùng Trâm.

## 4. Sang · API17 và giao diện quản trị

- [ ] POST `/admin/giao-dich/{id}/hoan-tien/operation` một lần khi mở thao tác. Chặn double-click. Không ghi log token, cookie, chữ ký hoặc payload nhạy cảm.
- [ ] POST `/admin/giao-dich/{id}/hoan-tien` với refund_operation_id, so_tien, ly_do. Mất response hoặc timeout phải dùng lại đúng mã và dữ liệu. Không tự xin mã mới.
- [ ] 200 replay, 201 mới ghi nhận. Hiển thị trạng thái E19 thực tế. Không chuyển thành đã hoàn chỉ vì 201. 409 dừng và kiểm tra xung đột. Với 422 REFUND_OPERATION_EXPIRED chưa dùng, chỉ bắt đầu lại khi admin xác nhận. Nếu mất mã, đối soát trước.
- [ ] Chạy lại FX01–FX30, kiểm 401/403/419/429 và hiển thị trạng thái sau đối soát. Cùng Lũy kiểm [deployment](../deployment/deployment-plan.md).

## 5. HTTP đồng thời · CC01–CC10 đều BLOCKED

Server PHP local xử lý tuần tự. Hai worker độc lập không thể dùng rollback của tiến trình cha để dọn fixture đã commit. Tài khoản test chưa có DELETE trên E18/E19. Không tăng quyền hoặc dùng development. Chỉ chạy khi có nhiều HTTP worker thật, DB test cô lập, fixture được phép commit, phương án cleanup đã thử và gateway giả không dùng credentials thật.

Dùng hai client độc lập, đồng bộ thời điểm bắt đầu, giữ một request tại điểm chờ có kiểm soát. Ghi thời điểm vào/ra, mã tương quan và worker ID để chứng minh chồng lấn. Sau mỗi lượt đối chiếu số E18, accepted pointer, trạng thái đơn, số E19, tổng đã hoàn và giữ chỗ, business key, request ID và số POST gateway. Dọn đúng fixture và so lại snapshot.

| Ca | Tác nhân | Kết quả cần thấy |
|---|---|---|
| CC01 | Hai IPN giống nhau | Một khoản thu, một lần chấp nhận |
| CC02 | Hai E18 thành công cùng đơn | Một accepted, một nghĩa vụ hoàn trùng |
| CC03 | IPN và Query | Không ghi đè thành công bằng kết quả cũ |
| CC04 | IPN thất bại và thành công | Giữ khoản thu đã xác minh |
| CC05 | Cùng token, cùng payload | Một E19, cùng ID, chỉ một Refund |
| CC06 | Cùng token khác payload | Một yêu cầu được ghi, bên kia 409 |
| CC07 | Hai token tổng vượt cap | Không vượt thực thu, bên vượt cap 409 |
| CC08 | Hai token cùng tiền còn đủ cap | Hai E19 và hai ID khác nhau |
| CC09 | IPN/Query cùng khoản bất thường | Một khóa tự động, một E19 |
| CC10 | IPN và expiry/hủy IC10 | Không hủy đơn đã nhận thanh toán hợp lệ. Nếu hủy trước, xử lý late capture một lần |

## 6. Worker thực và nghiệm thu sau tích hợp · PENDING

- [ ] Dùng process OS riêng và gateway giả, kill/restart trước khi lưu ý định gửi, sau khi lưu nhưng chưa gọi HTTP và sau HTTP trước ghi kết quả. Khôi phục từ E19. Nếu đã ghi ý định, chỉ Query Refund, giữ chỗ khi chưa rõ, không gửi mù lần hai.
- [ ] Thử hàng đợi chậm vượt unique TTL, retry_after, timeout và failed_jobs. Theo dõi log đã che dữ liệu, số POST, ID gốc, trạng thái cuối và khả năng restart của trình giám sát.
- [ ] Fresh clone commit tích hợp, cài từ lock, migrate và seed trên DB mới được phê duyệt, build, chạy toàn bộ SQLite và các nhóm MariaDB đúng guard trong [README](../../README.md).
- [ ] Browser end-to-end có/không JS, API integration, security, responsive, W3C, Lighthouse gồm PG03. Chạy CC và recovery riêng với gateway giả. Sau đó mới nghiệm thu Sandbox thật trên HTTPS đã duyệt. Lưu kết quả riêng từng môi trường.
