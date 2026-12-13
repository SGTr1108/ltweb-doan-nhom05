# LTW01 — Integration Contracts V2

Ghi chú triển khai GI05B — Đã có PHP trong `app/Contracts` và `app/Services`. Các chữ ký thiết kế dưới đây giữ nguyên để đối chiếu. IC01 hợp nhất giỏ khách. BR66 liên quan dọn dòng sau khi tạo đơn trong `DonHangService`. Hai cơ chế có mục đích khác nhau. [Hai phương án phục hồi BR66](../testing/07-system-corrective.md) đang chờ quyết định, chưa thay đổi IC, DTO hay schema. Nguồn: 04-database-schema.md, phụ lục 5.2.6.11 mục 25, phân công V2. Provider là bên chịu trách nhiệm triển khai; consumer không viết lại nghiệp vụ. Chữ ký dưới đây là đề xuất cần review khi code, không thay đổi schema.

## 1. Quy ước chung
Service nhận model/ID đã xác thực hoặc DTO bất biến; kiểm tra lại quyền và dữ liệu dưới lock khi ghi. Không truyền Request vào service, ngoại trừ adapter session ở IC01; không trả HTTP Response từ service. Controller ánh xạ lỗi validation 422, unauthorized 401, forbidden 403, not found 404, conflict 409, rate limit 429, unexpected 500; log correlation ID không chứa secret/PII. Không retry mù thao tác tài chính. Idempotency key cùng payload trả kết quả cũ, khác payload báo conflict. Service tham gia transaction của caller nếu quy định; không commit độc lập bên trong transaction nghiệp vụ. API bên ngoài chỉ sau commit hoặc trước transaction với dữ liệu được kiểm tra lại.

| IC | Provider | Consumer | Service/method |
|---|---|---|---|
| IC01 | Linh | Trâm | GioHangService::hopNhatGioKhach |
| IC02 | Trâm | Linh | GiaoHangService::tinhPhi |
| IC03 | Lũy | Linh | ThanhToanService::khoiTaoMoMo |
| IC04 | Lũy | Linh | HoanTienService::taoYeuCau |
| IC05 | Linh | Sang | DonHangService::chuyenTrangThai |
| IC06 | Linh | Sang | TonKhoService::dieuChinh |
| IC07 | Linh | Trâm | DonHangService::timChiTietDonDaHoanTat |
| IC08 | Lũy | Trâm | SanPhamService::laySanPhamLienQuan |
| IC09 | Trâm | Lũy | SanPham::danhGias (relation) |
| IC10 | Linh | Lũy | DonHangService::huyDonHetHan |

## IC01 — Hợp nhất giỏ Guest
`hopNhatGioKhach(User $user, Session $session): MergeResult`
- Trigger sau đăng nhập customer; admin không merge. Dữ liệu guest chỉ ID/số lượng, không tin giá client.
- Lock user/cart/product theo thứ tự chung, hợp nhất theo product ID, kiểm tra active/stock, thông báo dòng bị giới hạn hoặc loại bỏ; không giữ tồn kho. Trả cart ID, dòng thay đổi, warnings, trạng thái replay.
- Chỉ xóa guest session sau commit; rollback giữ session. Theo D09, ghi marker bền vững trong cùng transaction với giỏ, xem phụ lục GI04B của [schema](04-database-schema.md). Chặn nghiệm thu nếu replay cộng số lượng lần hai.
- Test guest rỗng, trùng sản phẩm, hết hàng, rollback, replay, hai request đồng thời.

## IC02 — Delivery quote
`tinhPhi(User $user, HinhThucNhanHang $method, ?int $addressId, ?int $dormId): DeliveryQuote`
- Pickup phí 0; KTX dùng phí cấu hình khu active; ngoài KTX kiểm tra địa chỉ thuộc user, tọa độ, cấu hình bật, routing distance <= giới hạn. Công thức mặc định max(10000,5000+3000*d_km), làm tròn VND, dùng config thực tế.
- Quote gồm method, fee, distanceMet, address/dorm snapshot, config version/snapshot, expiry; TTL mặc định 15 phút theo GI03C, cấu hình tại bookstore.delivery.quote_ttl_minutes. Hết hạn khi now >= expiresAt. Không tin fee client; checkout xác minh quote và ownership/version trước commit, quote cũ yêu cầu xác nhận lại. Không gọi routing trong transaction giữ lock.
- Test pickup/KTX/ngoài KTX, sai owner, tọa độ thiếu, timeout, biên 10km, config thay đổi.

## IC03 — Khởi tạo MoMo
`khoiTaoMoMo(DonHang $order): PaymentInitResult`
- Chỉ order đã commit, owner hợp lệ, phương thức momo, tổng >0, chưa có accepted transaction. Ghi E18 attempt và request ID duy nhất bền vững trước gọi gateway; retry dùng cùng key khi trạng thái chưa rõ.
- Trả transaction ID, trạng thái, URL thanh toán nếu hợp lệ, lỗi có thể retry. Không giữ DB lock khi gọi create/query. Return chỉ hiển thị trạng thái server; IPN xác minh chữ ký, merchant/order/request/amount, chống replay. Lock order rồi transaction; E12 pointer là nguồn accepted duy nhất; duplicate/late/wrong amount đưa đối soát/hoàn tiền, không ghi nhận hai lần.
- Test chữ ký sai, sai số tiền, replay, timeout, double capture, late success, zero order. Sandbox thật là gate LU02.

## IC04 — Yêu cầu hoàn tiền
`taoYeuCau(GiaoDichThanhToan $transaction, RefundReason $reason, int $amount, string $businessKey, ?User $actor): HoanTien`
- RefundReason là DTO/enum mapping đề xuất theo LoaiLyDoHoanTien và lý do văn bản. Ghi E19 pending trong cùng transaction hủy đơn hoặc xử lý bất thường, khóa E18 và các refund liên quan; unique business key/request key.
- Tổng refund thành công và khoản đang giữ/chưa rõ không vượt thực thu. Không gọi gateway trong transaction caller. Worker sau commit gửi/query, xác minh kết quả; timeout chuyển đối soát, không tạo yêu cầu mới mù. COD xử lý thực tế có chứng cứ admin, không giả MoMo.
- Trả bản ghi E19; không đồng nghĩa đã hoàn tiền. Test replay, vượt cap, hai refund cạnh tranh, timeout, rollback, hoàn một phần.

**F01 (điều chỉnh V2 đã duyệt, giữ chữ ký IC04).** Linh truyền khóa ổn định từ sự kiện hủy, ví dụ `cancel:{receiptId}:{eventId}`, dùng lại khi retry. IPN, Query và job dùng chung `momo-auto:{receiptId}` cho một khoản thực thu bất thường (trùng, đến muộn hoặc sai tiền). Dành riêng `admin-refund:` cho API17. Sau khi xác thực mã theo mục đích, admin và E18, server lưu `admin-refund:v1:{uuid}` (52 ký tự) vào khóa unique E19. Dưới khóa E12/E18, kiểm tra E19 cũ và payload trước khi xét hết hạn và hạn mức cho yêu cầu mới. Replay giữ nguyên mã yêu cầu gateway.

## IC05 — Chuyển trạng thái đơn
`chuyenTrangThai(DonHang $order, TrangThaiDonHang $new, User $actor, ?string $reason, string $eventKey): DonHang`
- Admin có quyền; kiểm tra state machine và điều kiện nhận hàng/thanh toán; lock order, cập nhật timestamp và E14 cùng transaction; eventKey unique. Hủy đơn gọi nghiệp vụ coupon/stock/refund phù hợp, không cập nhật trực tiếp từ controller.
- Đơn đã vận chuyển chỉ hoàn tồn khi xác nhận trả hàng thực tế; hành động xác nhận trả hàng riêng dù đơn đã hủy, idempotent. Không đổi terminal state tùy ý. Test transition sai, replay, concurrent update, COD completion, cancel trước/sau giao.

## IC06 — Điều chỉnh tồn kho
`dieuChinh(SanPham $product, int $delta, string $reason, User $actor, string $businessKey): BienDongTonKho`
- Admin có quyền; delta khác 0, kiểm tra giới hạn số nguyên, lock product; E04 tồn và E15 log trước/sau cùng transaction, businessKey unique. Không ghi trực tiếp stock qua CRUD. Khởi tạo tồn dương cũng log; zero không cần log. Bán/hoàn tồn nội bộ dùng cùng nguyên tắc và liên kết E13.
- Test delta âm vượt tồn, zero, overflow, replay, rollback, cạnh tranh với checkout.

## IC07 — Bằng chứng mua hàng
`timChiTietDonDaHoanTat(User $user, SanPham $product): ?ChiTietDon`
- Chỉ dòng E13 thuộc E12 của user, đúng sản phẩm, đơn hoàn tất; chọn dòng chưa có review theo thứ tự xác định (đề xuất ID tăng dần). Null nếu không đủ điều kiện. Khi tạo review, kiểm tra lại trong transaction; unique chi_tiet_don_id và FK ghép product. Không tin ID client; sửa review chỉ owner, không đổi evidence.
- Test đơn chưa hoàn tất, sai user/product, duplicate concurrent, edit owner.

## IC08 — Sản phẩm liên quan
`laySanPhamLienQuan(SanPham $product, int $limit = 4): Collection`
- Cùng danh mục active, product active, loại chính nó, ưu tiên còn tồn, tie-break ID ổn định; tối đa 4. Không thêm sản phẩm giả nếu thiếu. Trả collection đã eager load dữ liệu card cần thiết. Test category inactive, hết tồn, loại chính nó, giới hạn, N+1.

## IC09 — Thống kê đánh giá
`SanPham::danhGias(): HasMany`
- Trâm cung cấp relation E04→E20; Lũy dùng withAvg('danhGias','so_sao') và withCount('danhGias') khi query catalog. Không lưu aggregate dư thừa, không giả rating; count=0 thì hiển thị chưa có đánh giá. Không query trong Blade. Test 0/1/n review, edit rating, N+1.

## IC10 — Hủy đơn hết hạn
`huyDonHetHan(DonHang $order, VerifiedGatewayResult $result): ExpiryResult`
- Lũy query gateway ngoài transaction, chuyển bằng chứng xác minh; Linh lock order, product/coupon/reservation/transaction theo thứ tự chung, kiểm tra lại hạn và accepted pointer. Không hủy nếu đã thanh toán hoặc gateway chưa rõ; đưa đối soát. Hủy hợp lệ cập nhật E12/E14, giải phóng coupon, hoàn tồn đúng một lần; late success xử lý IC03/04.
- Test chưa hết hạn, đã trả tiền, timeout, IPN cạnh tranh scheduler, replay, late success.

## 2. Gate tích hợp
| Gate | Bên phối hợp | Bằng chứng |
|---|---|---|
| Auth/cart | Trâm–Linh | Login merge, replay, rollback |
| Checkout | Linh–Trâm–Lũy | Quote, coupon, stock, idempotency, zero/COD/MoMo |
| Admin | Sang–Linh | State, stock, cancel/return |
| Review/catalog | Trâm–Linh–Lũy | Ownership, evidence, aggregate |
| Payment/refund/expiry | Lũy–Linh | Sandbox, IPN, timeout, refund cap, concurrency |

Lock order và call graph phải được kiểm tra khi code; không giữ khóa qua HTTP. Các DTO MergeResult, DeliveryQuote, PaymentInitResult, RefundReason, VerifiedGatewayResult, ExpiryResult là tên đề xuất, chưa tồn tại; định nghĩa field/type cụ thể và exception chung tại 5.11, review hai bên trước merge. Chưa có kết quả test. Không tự thay đổi FR/BR hoặc cấu trúc 21 bảng để làm contract chạy.

## Bổ sung GI04B ngày 13/12/2026

Ghi chú về DTO chưa tồn tại và tình trạng kiểm thử ở trên thuộc bản thiết kế ban đầu. Giữ nguyên chữ ký thực tế trong app/Contracts và app/DTOs.

- IC01 dùng UUID cho mỗi phiên bản giỏ Guest. Cùng Customer và token nhưng khác payload trả lỗi 409. Sau commit, chỉ dọn session khi cả token và nội dung vẫn trùng. Có thể trả lại cùng kết quả sau khi khởi tạo lại Laravel.
- IC02 tính phí lúc POST /dat-hang/xac-nhan, trước transaction ghi đơn. POST /dat-hang xác minh lại chủ sở hữu, snapshot và thời hạn. Cần xác nhận lại nếu có thay đổi.
- IC03 ghi nhận thanh toán hợp lệ và chuyển E10 từ giu_cho sang da_su_dung cùng transaction. COD và đơn 0 đồng sử dụng lượt khi tạo đơn. IC04 không tự hoàn lượt cho giao dịch bất thường.
- IC05 và IC06 áp dụng D10. Chưa xuất giao thì hoàn tồn và lượt mã khi hủy hợp lệ. Đã xuất giao thì chờ Admin nhận lại hàng và chỉ xử lý một lần. E14 giữ actor hủy, E12 giữ actor và thời điểm nhận lại. Hủy đơn đã thu MoMo đăng ký E19 sau khi lưu E12 hủy, trong cùng transaction. Customer dùng lời gọi hệ thống với actor null tại IC04.
- IC07 lấy E13 chưa đánh giá của đơn hoàn tất đúng Customer và sản phẩm. IC10 khóa đơn và đọc lại các lần thanh toán, không dùng riêng DTO để quyết định hủy.

Xem [handoff và kiểm thử GI04B](../testing/06-linh-integration.md).
