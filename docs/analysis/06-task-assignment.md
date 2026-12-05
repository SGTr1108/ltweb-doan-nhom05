# LTW01 — Phân công công việc V2

**Trạng thái: BẢN RÀ SOÁT NGHIỆM THU — chờ nhóm xác nhận và kiểm tra repository.**

Phạm vi: Website bán sách và văn phòng phẩm cho sinh viên. 96 nhiệm vụ, 7 ngày tương đối N1–N7. Không có ngày nộp chính thức. Các tên nhiệm vụ được tổng hợp từ bảng timeline; FR, hỗ trợ, đầu ra và DoD dưới đây là ánh xạ đề xuất cần đối chiếu bản chi tiết đã duyệt. Không truy xuất được nguyên văn 167 quan hệ FS; bản này tái dựng quan hệ theo mốc bàn giao, không khẳng định trùng bản cũ. Không xác nhận nghiệm thu cuối.

## 1. Quy ước

P0 nền tảng; P1 chức năng chính; P2 tích hợp; P3 nghiệm thu. P1/P2 của FR đều thuộc phạm vi. Trạng thái: TODO, READY, IN_PROGRESS, BLOCKED, IN_REVIEW, TESTING, DONE. Trạng thái dưới đây là trạng thái kế hoạch, không phải kết quả kiểm tra repository hiện tại. CH chỉ tính giờ điều phối bổ sung.

DoD chung: đáp ứng FR/BR, MVC + Service, FormRequest/Policy khi phù hợp; kiểm thử đúng/lỗi/biên và hồi quy; không lộ bí mật; commit cá nhân, PR review, minh chứng và tài liệu. Không đánh dấu DONE nếu thiếu tiêu chí.

## CH — Công việc chung

| Mã | Nhiệm vụ | Chủ trì | Hỗ trợ | Ưu tiên | Yêu cầu liên quan (đề xuất) | FS (tái dựng) | Giờ | Hạn | Đầu ra dự kiến | DoD cụ thể dự kiến | Trạng thái |
|---|---|---|---|---|---|---|---:|---|---|---|---|
| CH01 | Phân tích yêu cầu | Lũy | Cả nhóm | P0 | Phạm vi V2 / DoD chung | — | 0.5 | N1 | Checklist/biên bản: Phân tích yêu cầu | Ma trận FR/NFR/BR/UC; đối chiếu yêu cầu giảng viên; đạt DoD chung khi áp dụng. | IN_REVIEW |
| CH02 | Thiết kế hệ thống | Lũy | Cả nhóm | P0 | Phạm vi V2 / DoD chung | CH01 | 0.5 | N1 | Checklist/biên bản: Thiết kế hệ thống | Sitemap, WF, ERD, schema và IC nhất quán; đạt DoD chung khi áp dụng. | IN_PROGRESS |
| CH03 | Điều phối Migration | Linh | Cả nhóm | P0 | Phạm vi V2 / DoD chung | LI02, LU03, TR03 | 1 | N2 | Checklist/biên bản: Điều phối Migration | 21 bảng, FK/UK/CHECK; migrate trên DB thử; đạt DoD chung khi áp dụng. | TODO |
| CH04 | Điều phối Seeder | Sang | Cả nhóm | P0 | Phạm vi V2 / DoD chung | CH03, CH05 | 1 | N2 | Checklist/biên bản: Điều phối Seeder | 45 sản phẩm mục tiêu, tối thiểu 30; tài khoản theo vai trò; đạt DoD chung khi áp dụng. | TODO |
| CH05 | Model, Enum, Service | Lũy | Cả nhóm | P0 | Phạm vi V2 / DoD chung | LI03, LI04, LU03, TR03 | 0.5 | N2 | Checklist/biên bản: Model, Enum, Service | 20 model và pivot, Enum, chữ ký Service thống nhất; đạt DoD chung khi áp dụng. | TODO |
| CH06 | Giao diện chung | Lũy | Cả nhóm | P0 | Phạm vi V2 / DoD chung | LU05, SA04 | 0.5 | N2 | Checklist/biên bản: Giao diện chung | Layout khách và admin; không tràn ngang 360px; đạt DoD chung khi áp dụng. | TODO |
| CH07 | Bảo mật | Trâm | Cả nhóm | P0 | Phạm vi V2 / DoD chung | LI19, LU19, SA19, TR19 | 1.5 | N6 | Checklist/biên bản: Bảo mật | Checklist CSRF, XSS, IDOR, upload, secrets và headers; đạt DoD chung khi áp dụng. | TODO |
| CH08 | Kiểm thử | Linh | Cả nhóm | P3 | Phạm vi V2 / DoD chung | LI19, LU19, SA19, TR19 | 2 | N7 | Checklist/biên bản: Kiểm thử | Bảng test có expected/actual, Pass/Fail và hồi quy; đạt DoD chung khi áp dụng. | TODO |
| CH09 | Tích hợp | Lũy | Cả nhóm | P2 | Phạm vi V2 / DoD chung | LI17, LI18, LU13, LU16, LU17, LU18, SA12, SA13, SA17, TR18 | 1.5 | N5 | Checklist/biên bản: Tích hợp | 10 IC có test tích hợp thật và minh chứng; đạt DoD chung khi áp dụng. | TODO |
| CH10 | Git và review | Lũy | Sang (HT06) | P0 | Phạm vi V2 / DoD chung | — | 1.5 | N7 | Checklist/biên bản: Git và review | PR có review, commit cá nhân, không ghi đè lịch sử; đạt DoD chung khi áp dụng. | IN_PROGRESS |
| CH11 | Báo cáo | Trâm | Cả nhóm | P3 | Phạm vi V2 / DoD chung | LI20, LU20, SA20, TR20 | 1.5 | N7 | Checklist/biên bản: Báo cáo | Báo cáo đủ mục, đóng góp thực tế và chữ ký; đạt DoD chung khi áp dụng. | TODO |
| CH12 | Video | Trâm | Cả nhóm | P3 | Phạm vi V2 / DoD chung | TR20 | 1 | N7 | Checklist/biên bản: Video | Video demo có link xem được, không giả lập minh chứng; đạt DoD chung khi áp dụng. | TODO |
| CH13 | HTTPS | Sang | Cả nhóm | P3 | Phạm vi V2 / DoD chung | SA18, SA19 | 3 | N6 | Checklist/biên bản: HTTPS | HTTPS công khai, debug false, cron/worker kiểm chứng; đạt DoD chung khi áp dụng. | TODO |
| CH14 | Vấn đáp | Lũy | Cả nhóm | P3 | Phạm vi V2 / DoD chung | CH09 | 0.5 | N7 | Checklist/biên bản: Vấn đáp | Mỗi người giải thích nghiệp vụ và test của mình; đạt DoD chung khi áp dụng. | TODO |
| CH15 | Nghiệm thu yêu cầu | Lũy | Trâm (HT07) | P3 | Phạm vi V2 / DoD chung | CH07, CH08, CH09, CH10, CH11, CH12, CH13, CH14 | 0.5 | N7 | Checklist/biên bản: Nghiệm thu yêu cầu | Đối chiếu toàn bộ yêu cầu bắt buộc và lỗi còn mở; đạt DoD chung khi áp dụng. | TODO |
| CH16 | Bàn giao | Lũy | Cả nhóm; Trâm (HT07) | P3 | Phạm vi V2 / DoD chung | CH15 | 1 | N7 | Checklist/biên bản: Bàn giao | Hash cuối, URL, README, báo cáo và video khớp; đạt DoD chung khi áp dụng. | TODO |

## LU — Lũy

| Mã | Nhiệm vụ | Chủ trì | Hỗ trợ | Ưu tiên | Yêu cầu liên quan (đề xuất) | FS (tái dựng) | Giờ | Hạn | Đầu ra dự kiến | DoD cụ thể dự kiến | Trạng thái |
|---|---|---|---|---|---|---|---:|---|---|---|---|
| LU01 | Điều phối kỹ thuật và chốt thiết kế V2 | Lũy | Linh (review) | P0 | Thiết kế V2 | CH01 | 3 | N1 | Mã nguồn hoặc tài liệu và minh chứng: Điều phối kỹ thuật và chốt thiết kế V2 | Thiết kế V2 và danh sách quyết định được nhóm xác nhận; đạt DoD chung khi áp dụng. | IN_PROGRESS |
| LU02 | Xác minh MoMo Sandbox | Lũy | Linh (review) | P0 | FR56–65 | — | 2 | N1 | Mã nguồn hoặc tài liệu và minh chứng: Xác minh MoMo Sandbox | Sandbox có thông tin cấu hình hợp lệ; xác minh khả năng create/query/refund, không lộ secret; đạt DoD chung khi áp dụng. | TODO |
| LU03 | Migration, Model và Seeder | Lũy | Linh, Trâm | P0 | E03–06,E18–19 | CH02, LI01 | 4 | N2 | Mã nguồn hoặc tài liệu và minh chứng: Migration, Model và Seeder | E03–06,E18–19 có migration/model/seed và ràng buộc; đạt DoD chung khi áp dụng. | TODO |
| LU04 | Bootstrap, Icons, Font và Vite | Lũy | Linh (review) | P0 | NFR04,13 | CH02 | 1.5 | N2 | Mã nguồn hoặc tài liệu và minh chứng: Bootstrap, Icons, Font và Vite | Build Vite thành công; Bootstrap, Icons, font tải đúng; đạt DoD chung khi áp dụng. | TODO |
| LU05 | Layout khách hàng | Lũy | Linh (review) | P0 | NFR01–08 | LU04 | 2.5 | N2 | Mã nguồn hoặc tài liệu và minh chứng: Layout khách hàng | Header/footer, navigation và responsive 360px; đạt DoD chung khi áp dụng. | TODO |
| LU06 | Trang chủ | Lũy | Linh (review) | P1 | FR07–08 | CH04, CH06 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Trang chủ | Trang chủ hiển thị dữ liệu thật, liên kết hợp lệ; đạt DoD chung khi áp dụng. | TODO |
| LU07 | Danh sách sản phẩm | Lũy | Linh (review) | P1 | FR09,15–16 | CH04, CH06 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Danh sách sản phẩm | Danh sách chỉ sản phẩm hoạt động, điểm đánh giá đúng; đạt DoD chung khi áp dụng. | TODO |
| LU08 | Tìm kiếm tiếng Việt | Lũy | Linh (review) | P1 | FR10 | LU07 | 2 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Tìm kiếm tiếng Việt | Tìm kiếm có dấu/không dấu và hoa/thường; kiểm tra đ/d; đạt DoD chung khi áp dụng. | TODO |
| LU09 | Lọc sản phẩm | Lũy | Linh (review) | P1 | FR11–13 | LU07 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Lọc sản phẩm | Ít nhất hai bộ lọc kết hợp, giữ query; đạt DoD chung khi áp dụng. | TODO |
| LU10 | Sắp xếp và phân trang | Lũy | Linh (review) | P1 | FR14 | LU07 | 1 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Sắp xếp và phân trang | Sắp xếp ổn định, phân trang 12 và giữ bộ lọc; đạt DoD chung khi áp dụng. | TODO |
| LU11 | Service sản phẩm và dữ liệu đánh giá | Lũy | Trâm (IC08–09) | P1 | IC08–09 | LU07, TR12 | 1.5 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Service sản phẩm và dữ liệu đánh giá | IC08 trả sản phẩm cùng danh mục; IC09 avg/count đúng; đạt DoD chung khi áp dụng. | TODO |
| LU12 | REST API sản phẩm | Lũy | Linh (review) | P1 | FR89,90 | LU08, LU09, LU10, LU11, TR10 | 1.5 | N4 | Mã nguồn hoặc tài liệu và minh chứng: REST API sản phẩm | API danh sách và chi tiết JSON, lọc/phân trang và HTTP status đúng; đạt DoD chung khi áp dụng. | TODO |
| LU13 | Fetch tìm kiếm | Lũy | Linh (review) | P2 | FR94 | LU12 | 1.5 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Fetch tìm kiếm | Fetch tìm kiếm không reload, có fallback không JS; đạt DoD chung khi áp dụng. | TODO |
| LU14 | Khởi tạo MoMo | Lũy | Linh (IC03) | P2 | FR56–57,IC03 | LI12, LU02 | 2.5 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Khởi tạo MoMo | Đơn đã commit; số tiền đúng; đơn 0đ không gọi gateway; đạt DoD chung khi áp dụng. | TODO |
| LU15 | Trang kết quả thanh toán | Lũy | Linh (review) | P2 | FR58,62 | LU14 | 1 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Trang kết quả thanh toán | Return không tự xác nhận đã thanh toán; kiểm tra quyền; đạt DoD chung khi áp dụng. | TODO |
| LU16 | Xác minh IPN và idempotency | Lũy | Linh, Sang | P2 | FR59,61,65 | LU14 | 2 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Xác minh IPN và idempotency | IPN kiểm chữ ký/số tiền/mã đơn; lặp không cập nhật hai lần; đạt DoD chung khi áp dụng. | TODO |
| LU17 | Đối soát và hết hạn | Lũy | Linh (IC10) | P2 | FR60,63,IC10 | LI16, LU16 | 1.5 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Đối soát và hết hạn | Query xác minh trước hủy; unknown giữ đối soát; đạt DoD chung khi áp dụng. | TODO |
| LU18 | Hoàn tiền | Lũy | Linh (IC04), Sang | P2 | FR64–65,IC04 | LU16 | 2 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Hoàn tiền | Refund bền vững, không vượt tiền thu; xử lý late success; đạt DoD chung khi áp dụng. | TODO |
| LU19 | Kiểm thử, tích hợp và review | Lũy | Linh (review) | P3 | NFR59–60 | CH09, LU13, LU15, LU17, LU18, SA18 | 5 | N6 | Mã nguồn hoặc tài liệu và minh chứng: Kiểm thử, tích hợp và review | Test IPN sai chữ ký, trùng, late success, refund và hồi quy; đạt DoD chung khi áp dụng. | TODO |
| LU20 | Tài liệu và bàn giao kỹ thuật | Lũy | Linh (review) | P3 | NFR43,55–56 | LU19 | 4 | N7 | Mã nguồn hoặc tài liệu và minh chứng: Tài liệu và bàn giao kỹ thuật | README cấu hình, API và minh chứng thanh toán đã che secret; đạt DoD chung khi áp dụng. | TODO |

## LI — Linh

| Mã | Nhiệm vụ | Chủ trì | Hỗ trợ | Ưu tiên | Yêu cầu liên quan (đề xuất) | FS (tái dựng) | Giờ | Hạn | Đầu ra dự kiến | DoD cụ thể dự kiến | Trạng thái |
|---|---|---|---|---|---|---|---:|---|---|---|---|
| LI01 | Thiết kế CSDL và transaction | Linh | Lũy (review) | P0 | BR21–46,59–72 | CH01 | 3 | N1 | Mã nguồn hoặc tài liệu và minh chứng: Thiết kế CSDL và transaction | Schema đơn/giỏ/mã và transaction được review; đạt DoD chung khi áp dụng. | TODO |
| LI02 | Điều phối Migration và ràng buộc | Linh | Sang (HT01) | P0 | E07–15 | CH02, LI01 | 4 | N2 | Mã nguồn hoặc tài liệu và minh chứng: Điều phối Migration và ràng buộc | E07–15 có FK/UK/CHECK; migration chạy đúng thứ tự; đạt DoD chung khi áp dụng. | TODO |
| LI03 | Model, Enum và Seeder | Linh | Lũy (review) | P0 | E07–15 | LI02 | 3 | N2 | Mã nguồn hoặc tài liệu và minh chứng: Model, Enum và Seeder | Model/Enum/seed đúng quan hệ và trạng thái; đạt DoD chung khi áp dụng. | TODO |
| LI04 | Service và Contracts | Linh | Lũy (review) | P0 | IC01–07,10 (cung cấp 01,05,06,07,10; sử dụng 02,03,04) | LI01 | 2 | N2 | Mã nguồn hoặc tài liệu và minh chứng: Service và Contracts | Chữ ký 8 IC, lỗi và ranh giới transaction thống nhất; đạt DoD chung khi áp dụng. | TODO |
| LI05 | Giỏ Guest và Customer | Linh | Lũy (review) | P1 | FR24–25 | CH04, TR04 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Giỏ Guest và Customer | Giỏ Guest session và Customer DB tách biệt; đạt DoD chung khi áp dụng. | TODO |
| LI06 | Thêm, cập nhật, xóa giỏ | Linh | Lũy (review) | P1 | FR26–28 | LI05 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Thêm, cập nhật, xóa giỏ | Thêm/sửa/xóa kiểm tra số lượng và sản phẩm hoạt động; đạt DoD chung khi áp dụng. | TODO |
| LI07 | Hợp nhất giỏ sau đăng nhập | Linh | Trâm (IC01) | P1 | FR30,IC01 | LI06, TR04 | 1 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Hợp nhất giỏ sau đăng nhập | IC01 hợp nhất không mất giỏ khi lỗi, không nhân đôi; đạt DoD chung khi áp dụng. | TODO |
| LI08 | Kiểm tra điều kiện mã | Linh | Lũy (review) | P1 | FR31–36 | LI05 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Kiểm tra điều kiện mã | Mã đúng thời hạn, min, cap, lượt và tài khoản; đạt DoD chung khi áp dụng. | TODO |
| LI09 | Tính giảm giá hai mã | Linh | Lũy (review) | P1 | FR37–39 | LI08 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Tính giảm giá hai mã | Hai mã khác loại; giảm phần trăm trước cố định; không giảm phí giao; đạt DoD chung khi áp dụng. | TODO |
| LI10 | Giao diện giỏ hàng | Linh | Trâm (HT02) | P1 | FR29 | LI06, LI09, LU05 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Giao diện giỏ hàng | Giỏ hiển thị tổng đúng, validation và fallback; đạt DoD chung khi áp dụng. | TODO |
| LI11 | Checkout và tổng tiền | Linh | Trâm (HT03) | P1 | FR40–41,47 | LI09, TR06, TR15 | 2 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Checkout và tổng tiền | Quote server xác minh, tổng VND nguyên, quyền địa chỉ; đạt DoD chung khi áp dụng. | TODO |
| LI12 | Tạo đơn bằng transaction | Linh | Lũy (review) | P1 | FR48–49 | LI11, LI13 | 3 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Tạo đơn bằng transaction | Transaction rollback toàn bộ khi lỗi; snapshot và mã đơn duy nhất; đạt DoD chung khi áp dụng. | TODO |
| LI13 | Tồn kho và chống đặt hàng trùng | Linh | Sang (IC06) | P1 | FR49,IC06 | CH05, LI04 | 2 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Tồn kho và chống đặt hàng trùng | Trừ kho có điều kiện, chống đặt trùng; nhật ký kho idempotent; đạt DoD chung khi áp dụng. | TODO |
| LI14 | Lịch sử và chi tiết đơn | Linh | Lũy (HT04) | P1 | FR50–52 | LI12 | 1.5 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Lịch sử và chi tiết đơn | Chỉ xem đơn của mình; chi tiết snapshot đúng; đạt DoD chung khi áp dụng. | TODO |
| LI15 | Trạng thái và thanh toán tiền mặt | Linh | Sang (IC05), Trâm (IC07) | P1 | FR55,79,IC05 | LI12 | 2 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Trạng thái và thanh toán tiền mặt | Chuyển trạng thái hợp lệ; COD thu tiền đúng lúc; đơn 0đ; đạt DoD chung khi áp dụng. | TODO |
| LI16 | Hủy đơn, hoàn kho, hoàn lượt mã | Linh | Lũy (IC04/10) | P2 | FR53–54,80 | LI15 | 2.5 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Hủy đơn, hoàn kho, hoàn lượt mã | Hủy hợp lệ; hoàn kho một lần sau trả hàng nếu đang giao; hoàn lượt mã; đạt DoD chung khi áp dụng. | TODO |
| LI17 | Tích hợp giao hàng, MoMo và đánh giá | Linh | Lũy, Trâm | P2 | IC02–04,07,10 | LI16, LU17, LU18, TR13, TR17 | 2 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Tích hợp giao hàng, MoMo và đánh giá | IC02/03/04/07/10 tích hợp thật; refund sau commit; đạt DoD chung khi áp dụng. | TODO |
| LI18 | REST API giỏ hàng và Fetch | Linh | Lũy (review) | P2 | FR91,95 | LI06, LI09 | 2.5 | N5 | Mã nguồn hoặc tài liệu và minh chứng: REST API giỏ hàng và Fetch | API giỏ/mã có CSRF, validation, status và Fetch fallback; đạt DoD chung khi áp dụng. | TODO |
| LI19 | Kiểm thử transaction và tích hợp | Linh | Sang (HT05) | P3 | NFR27–32,59–60 | CH09, LI17, LI18, SA18 | 6 | N6 | Mã nguồn hoặc tài liệu và minh chứng: Kiểm thử transaction và tích hợp | Test cạnh tranh tồn kho, rollback, mã, hủy, đơn 0đ; đạt DoD chung khi áp dụng. | TODO |
| LI20 | Báo cáo, minh chứng và bàn giao | Linh | Lũy (review) | P3 | NFR60 | LI19 | 3 | N7 | Mã nguồn hoặc tài liệu và minh chứng: Báo cáo, minh chứng và bàn giao | Báo cáo transaction, test và PR cá nhân; đạt DoD chung khi áp dụng. | TODO |

## TR — Trâm

| Mã | Nhiệm vụ | Chủ trì | Hỗ trợ | Ưu tiên | Yêu cầu liên quan (đề xuất) | FS (tái dựng) | Giờ | Hạn | Đầu ra dự kiến | DoD cụ thể dự kiến | Trạng thái |
|---|---|---|---|---|---|---|---:|---|---|---|---|
| TR01 | Hoàn thiện Wireframe | Trâm | Sang (review) | P0 | WF04–06,13–15 | CH01 | 2 | N1 | Mã nguồn hoặc tài liệu và minh chứng: Hoàn thiện Wireframe | Wireframe khách hàng đủ luồng và responsive; đạt DoD chung khi áp dụng. | TODO |
| TR02 | Xác minh Routing API | Trâm | Sang (review) | P0 | FR45–46 | — | 2 | N1 | Mã nguồn hoặc tài liệu và minh chứng: Xác minh Routing API | Routing xác minh tọa độ, hạn mức, lỗi và khoảng cách; đạt DoD chung khi áp dụng. | TODO |
| TR03 | Migration và Model | Trâm | Sang (review) | P0 | E01–02,16–17,20–21 | CH02, LI01 | 4 | N2 | Mã nguồn hoặc tài liệu và minh chứng: Migration và Model | E01–02,16–17,20–21 có migration/model/seed đúng; đạt DoD chung khi áp dụng. | TODO |
| TR04 | Auth nền tảng và phân quyền | Trâm | Sang (review) | P0 | NFR17–21 | TR03 | 3 | N2 | Mã nguồn hoặc tài liệu và minh chứng: Auth nền tảng và phân quyền | Middleware/Policy, hash, session và phân quyền; đạt DoD chung khi áp dụng. | TODO |
| TR05 | Đăng ký | Trâm | Sang (review) | P1 | FR01 | TR04 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Đăng ký | Đăng ký chỉ Customer; validation và email duy nhất; đạt DoD chung khi áp dụng. | TODO |
| TR06 | Đăng nhập và đăng xuất | Trâm | Linh (IC01) | P1 | FR02–03,IC01 | LI07, TR04 | 2 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Đăng nhập và đăng xuất | Login/logout an toàn; regenerate session; IC01 không mất giỏ; đạt DoD chung khi áp dụng. | TODO |
| TR07 | Profile | Trâm | Sang (review) | P1 | FR05 | TR04 | 1 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Profile | Profile chỉ sửa dữ liệu của chính mình; đạt DoD chung khi áp dụng. | TODO |
| TR08 | Đổi mật khẩu | Trâm | Sang (review) | P1 | FR04 | TR04 | 1 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Đổi mật khẩu | Kiểm mật khẩu cũ, hash mới, validation; đạt DoD chung khi áp dụng. | TODO |
| TR09 | Địa chỉ | Trâm | Sang (review) | P1 | FR06 | TR03, TR04 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Địa chỉ | CRUD địa chỉ có ownership và validation; đạt DoD chung khi áp dụng. | TODO |
| TR10 | Chi tiết sản phẩm | Trâm | Sang (review) | P1 | FR17 | LU03, LU05 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Chi tiết sản phẩm | Chi tiết sản phẩm hoạt động; 404 khi không hợp lệ; đạt DoD chung khi áp dụng. | TODO |
| TR11 | Sản phẩm liên quan | Trâm | Lũy (IC08) | P1 | FR18,IC08 | LU11, TR10 | 0.5 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Sản phẩm liên quan | IC08 cùng danh mục, loại sản phẩm hiện tại; đạt DoD chung khi áp dụng. | TODO |
| TR12 | Hiển thị đánh giá | Trâm | Lũy (IC09) | P1 | FR19,22,IC09 | TR03, TR10 | 1 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Hiển thị đánh giá | Quan hệ danhGias, avg/count, danh sách đánh giá đúng; đạt DoD chung khi áp dụng. | TODO |
| TR13 | Gửi và sửa đánh giá | Trâm | Linh (IC07) | P1 | FR20–21,IC07 | LI15, TR04, TR12 | 2 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Gửi và sửa đánh giá | Chỉ Customer có đơn hoàn tất; điểm 1–5; unique user/product; đạt DoD chung khi áp dụng. | TODO |
| TR14 | Giới thiệu và liên hệ | Trâm | Sang (review) | P1 | FR23 | LU05, TR03 | 1 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Giới thiệu và liên hệ | Liên hệ validation, CSRF; Admin không gửi; đạt DoD chung khi áp dụng. | TODO |
| TR15 | Nhận tại quầy và KTX | Trâm | Linh (IC02) | P1 | FR42–44 | TR03, TR09 | 1.5 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Nhận tại quầy và KTX | Quote nhận quầy/KTX đúng cấu hình và snapshot; đạt DoD chung khi áp dụng. | TODO |
| TR16 | Tính phí ngoài KTX | Trâm | Sang (review) | P2 | FR45 | TR02, TR15 | 2.5 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Tính phí ngoài KTX | Routing server tính phí theo khoảng cách, giới hạn 10km; đạt DoD chung khi áp dụng. | TODO |
| TR17 | Xác minh phí giao hàng | Trâm | Linh (IC02) | P2 | FR46,IC02 | TR16 | 2 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Xác minh phí giao hàng | Quote hết hạn/sai địa chỉ bị từ chối; server tính lại; đạt DoD chung khi áp dụng. | TODO |
| TR18 | API và Fetch đánh giá (phối hợp LU12) | Trâm | Sang (review) | P2 | FR92,96 | TR13 | 2 | N5 | Mã nguồn hoặc tài liệu và minh chứng: API và Fetch đánh giá | API đánh giá; auth/CSRF cho ghi; Fetch fallback; đạt DoD chung khi áp dụng. | TODO |
| TR19 | Kiểm thử Auth, bảo mật, đánh giá, giao hàng | Trâm | Sang (review) | P3 | NFR14–21,51–54,59–60 | CH09, SA18, TR11, TR14, TR17, TR18 | 5 | N6 | Mã nguồn hoặc tài liệu và minh chứng: Kiểm thử Auth, bảo mật, đánh giá, giao hàng | Test IDOR, auth, review, quote và responsive; đạt DoD chung khi áp dụng. | TODO |
| TR20 | Báo cáo và video | Trâm | Sang (review) | P3 | CH11–12 | TR19 | 4 | N7 | Mã nguồn hoặc tài liệu và minh chứng: Báo cáo và video | Báo cáo/video có minh chứng thật và PR cá nhân; đạt DoD chung khi áp dụng. | TODO |

## SA — Sang

| Mã | Nhiệm vụ | Chủ trì | Hỗ trợ | Ưu tiên | Yêu cầu liên quan (đề xuất) | FS (tái dựng) | Giờ | Hạn | Đầu ra dự kiến | DoD cụ thể dự kiến | Trạng thái |
|---|---|---|---|---|---|---|---:|---|---|---|---|
| SA01 | Xác minh Hosting HTTPS | Sang | Trâm (review) | P0 | NFR57–58 | — | 2 | N1 | Mã nguồn hoặc tài liệu và minh chứng: Xác minh Hosting HTTPS | Hosting xác minh PHP/MariaDB/HTTPS/cron/worker; đạt DoD chung khi áp dụng. | TODO |
| SA02 | Wireframe Admin | Sang | Trâm (review) | P0 | WF16–24 | CH01 | 2 | N1 | Mã nguồn hoặc tài liệu và minh chứng: Wireframe Admin | Wireframe admin đủ CRUD, đơn, giao dịch, thống kê; đạt DoD chung khi áp dụng. | TODO |
| SA03 | Review CSDL | Sang | Trâm (review) | P0 | NFR33–36 | CH04 | 2 | N2 | Mã nguồn hoặc tài liệu và minh chứng: Review CSDL | Review FK/UK/CHECK, seed và migration trên DB thử; đạt DoD chung khi áp dụng. | TODO |
| SA04 | Nền tảng Admin | Sang | Trâm (review) | P0 | FR66 | LU04, SA02, TR04 | 2 | N2 | Mã nguồn hoặc tài liệu và minh chứng: Nền tảng Admin | Admin middleware, layout, sidebar; Customer bị từ chối; đạt DoD chung khi áp dụng. | TODO |
| SA05 | Quản lý danh mục | Sang | Trâm (review) | P1 | FR67 | SA03, SA04 | 1 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Quản lý danh mục | CRUD danh mục, xử lý ràng buộc khi xóa; đạt DoD chung khi áp dụng. | TODO |
| SA06 | Thêm sản phẩm | Sang | Linh (IC06) | P1 | FR69 | LI13, SA05 | 2 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Thêm sản phẩm | Danh sách/thêm sản phẩm; tồn kho qua IC06; đạt DoD chung khi áp dụng. | TODO |
| SA07 | Sửa sản phẩm và upload | Sang | Linh (IC06) | P1 | FR68,70–72,IC06 | SA06 | 2 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Sửa sản phẩm và upload | Sửa/ngừng bán; ảnh JPEG/PNG/WebP tối đa 2MB; IC06; đạt DoD chung khi áp dụng. | TODO |
| SA08 | Quản lý học phần | Sang | Trâm (review) | P1 | FR73–74 | SA03, SA04 | 1.5 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Quản lý học phần | CRUD học phần và pivot N-N không trùng; đạt DoD chung khi áp dụng. | TODO |
| SA09 | Quản lý mã giảm giá | Sang | Trâm (review) | P1 | FR75 | SA03, SA04 | 2 | N3 | Mã nguồn hoặc tài liệu và minh chứng: Quản lý mã giảm giá | CRUD mã, validation loại/giá trị/thời hạn; đạt DoD chung khi áp dụng. | TODO |
| SA10 | Quản lý KTX và cấu hình giao hàng | Sang | Trâm (review) | P1 | FR76–77 | SA04, TR03 | 1.5 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Quản lý KTX và cấu hình giao hàng | CRUD KTX và cấu hình phí có validation; đạt DoD chung khi áp dụng. | TODO |
| SA11 | Danh sách và chi tiết đơn | Sang | Trâm (review) | P1 | FR78 | LI12, LI14, SA04 | 1.5 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Danh sách và chi tiết đơn | Danh sách/chi tiết đơn Admin có phân quyền; đạt DoD chung khi áp dụng. | TODO |
| SA12 | Trạng thái và tồn kho | Sang | Linh (IC05/06) | P2 | FR79–80,IC05–06 | LI13, LI15, LI16, SA11 | 2 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Trạng thái và tồn kho | IC05/06; hủy đúng trạng thái; chưa trả hàng không hoàn kho; đạt DoD chung khi áp dụng. | TODO |
| SA13 | Quản lý giao dịch | Sang | Lũy | P2 | FR81 | LU17, LU18, SA04 | 2 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Quản lý giao dịch | Hiển thị giao dịch/đối soát/refund; không sửa tay trạng thái gateway; đạt DoD chung khi áp dụng. | TODO |
| SA14 | Xử lý lỗi CSDL và bảo mật | Sang | Trâm (review) | P1 | FR82,NFR22–26 | SA05, SA06, SA07, SA08, SA09, SA10 | 1 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Xử lý lỗi CSDL và bảo mật | Xử lý 1062/1451, PRG/flash, upload và phân quyền; đạt DoD chung khi áp dụng. | TODO |
| SA15 | Dashboard | Sang | Trâm (review) | P1 | FR83–85 | LI12, SA04 | 2 | N4 | Mã nguồn hoặc tài liệu và minh chứng: Dashboard | Dashboard có đủ 4 chỉ số đúng dữ liệu; đạt DoD chung khi áp dụng. | TODO |
| SA16 | Thống kê | Sang | Trâm (review) | P2 | FR86–87 | LI15, LU16, SA15 | 2 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Thống kê | Doanh thu đơn hoàn tất đã trả/0đ gồm phí giao; bán chạy; kho <=5; đạt DoD chung khi áp dụng. | TODO |
| SA17 | Biểu đồ và API | Sang | Trâm (review) | P2 | FR88,93 | SA16 | 2 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Biểu đồ và API | Chart.js lọc ngày, GROUP BY, API JSON đúng; đạt DoD chung khi áp dụng. | TODO |
| SA18 | Triển khai HTTPS | Sang | Lũy | P2 | NFR57–58 | CH09, LU04, SA01 | 3 | N5 | Mã nguồn hoặc tài liệu và minh chứng: Triển khai HTTPS | HTTPS thật, public docroot, build, cron/worker và IPN thử; đạt DoD chung khi áp dụng. | TODO |
| SA19 | Kiểm thử Admin và Production | Sang | Trâm (review) | P3 | NFR59–60 | SA14, SA18 | 5 | N6 | Mã nguồn hoặc tài liệu và minh chứng: Kiểm thử Admin và Production | Test CRUD, upload, quyền Admin, production và hồi quy; đạt DoD chung khi áp dụng. | TODO |
| SA20 | Bàn giao website | Sang | Trâm (review) | P3 | CH13,16 | SA19 | 3 | N7 | Mã nguồn hoặc tài liệu và minh chứng: Bàn giao website | URL HTTPS, hash triển khai, hướng dẫn vận hành và minh chứng; đạt DoD chung khi áp dụng. | TODO |

## 7. Timeline toàn bộ mã nhiệm vụ

| Ngày | Mã đến hạn cuối | Cổng |
|---|---|---|
| N1 | CH01, CH02, LU01, LU02, LI01, TR01, TR02, SA01, SA02 (9) | GT01 – Thiết kế và khả thi |
| N2 | CH03, CH04, CH05, CH06, LU03, LU04, LU05, LI02, LI03, LI04, TR03, TR04, SA03, SA04 (14) | GT02 – Foundation, fresh clone |
| N3 | LU06, LU07, LU08, LU09, LU10, LI05, LI06, LI07, LI08, LI09, LI10, TR05, TR06, TR07, TR08, TR09, TR10, SA05, SA08, SA09 (20) | GT03 – Core, IC01 |
| N4 | LU11, LU12, LU14, LU15, LI11, LI12, LI13, LI14, LI15, TR11, TR12, TR13, TR14, TR15, SA06, SA07, SA10, SA11, SA14, SA15 (20) | GT04 – Đặt hàng và nghiệp vụ chính |
| N5 | CH09, LU13, LU16, LU17, LU18, LI16, LI17, LI18, TR16, TR17, TR18, SA12, SA13, SA16, SA17, SA18 (16) | GT05 – Tích hợp, HTTPS thử, feature freeze |
| N6 | CH07, CH13, LU19, LI19, TR19, SA19 (6) | GT06 – Kiểm thử và production |
| N7 | CH08, CH10, CH11, CH12, CH14, CH15, CH16, LU20, LI20, TR20, SA20 (11) | GT07 – Hồ sơ và bàn giao |

Khoảng triển khai CH: CH01: N1–N1; CH02: N1–N1; CH03: N1–N2; CH04: N2–N2; CH05: N1–N2; CH06: N2–N2; CH07: N2–N6; CH08: N2–N7; CH09: N3–N5; CH10: N1–N7; CH11: N1–N7; CH12: N6–N7; CH13: N5–N6; CH14: N6–N7; CH15: N6–N7; CH16: N7–N7. SA06–07 N3–N4; SA12 N4–N5. CH13 chuẩn bị từ N1, triển khai N5–N6.

## 8. Integration Contracts

| IC | Cung cấp → Sử dụng | Nội dung | Hạn |
|---|---|---|---|
| IC01 | Linh → Trâm | Hợp nhất giỏ | N3 |
| IC02 | Trâm → Linh | Quote giao hàng | N4 cơ bản, N5 đầy đủ |
| IC03 | Lũy → Linh | MoMo sau commit | N4 khởi tạo, N5 đầy đủ |
| IC04 | Lũy → Linh | Yêu cầu hoàn tiền bền vững | N5 |
| IC05 | Linh → Sang | Chuyển trạng thái | N4 |
| IC06 | Linh → Sang | Điều chỉnh tồn kho | N4 |
| IC07 | Linh → Trâm | Bằng chứng mua hàng hoàn tất | N4 |
| IC08 | Lũy → Trâm | Sản phẩm liên quan | N4 |
| IC09 | Trâm → Lũy | Quan hệ đánh giá | N4 |
| IC10 | Linh → Lũy | Hủy đơn hết hạn đã xác minh | N5 |

## 9. Cân đối giờ

| Người | Cá nhân | Điều phối | Sau hỗ trợ | Dự phòng / 56h |
|---|---:|---:|---:|---:|
| Lũy | 43 | 7 | 49 | 7 |
| Linh | 47 | 3 | 46 | 10 |
| Trâm | 41 | 4 | 47,5 | 8,5 |
| Sang | 41,5 | 4 | 48 | 8 |
| Tổng | 172,5 | 18 | 190,5 | 33,5 |

SA20 = 3h theo giả định đã duyệt. Quỹ giờ 224h, dự phòng 14,96%. Khả thi có điều kiện, chưa cân bằng nguồn lực theo từng ngày.

HT01 Sang hỗ trợ LI02 1h; HT02 Trâm hỗ trợ LI10 0,5h; HT03 Trâm hỗ trợ LI11 1h; HT04 Lũy hỗ trợ LI14 1h; HT05 Sang hỗ trợ LI19 0,5h; HT06 Sang hỗ trợ CH10 1h; HT07 Trâm hỗ trợ CH15 0,5h và CH16 0,5h (đã duyệt; tổng vẫn 1h).

DC01 LI04 chuẩn bị 1h N1; DC02 LI10 chuẩn bị 0,5h N2; DC03 TR10 chuẩn bị 0,5h N2; DC04 SA06–07 chuẩn bị 1h N2; DC05 LI14 chuẩn bị 1h N3; DC06 SA18 chuẩn bị 2h N1–N2. Không tính trùng hỗ trợ và chuyển sớm; không vi phạm FS.

## 10. Kiểm soát và nghiệm thu

GT01: tài liệu thiết kế, khả thi MoMo/Routing/Hosting, PR docs. GT02: MariaDB, 21 bảng, 20 model + pivot, seed tối thiểu 30 mục tiêu 45 sản phẩm, build, Auth, 10 đặc tả IC, fresh clone. GT03: catalog, giỏ, hai mã, auth, CRUD và IC01. GT04: checkout, transaction, stock/idempotency, COD/đơn 0đ, quyền sở hữu, MoMo khởi tạo, đánh giá. GT05: 10 IC, IPN thật, đối soát/hoàn tiền, Routing, HTTPS, ít nhất 2 Fetch, feature freeze. GT06: test đúng/lỗi/biên, concurrency, regression, responsive 360px, W3C không lỗi, Lighthouse Accessibility ≥90 ba trang, production an toàn. GT07: Git public, hash cuối, README, HTTPS, báo cáo, YouTube, chữ ký và đóng góp thực tế, vấn đáp.

Git: N1 PR docs; N2 PR foundation; N3–N5 feature PR nhỏ; N6 fix và regression; N7 chốt hash/tag. Bảo toàn lịch sử nhánh Trâm/Sang. Không giả lập minh chứng thanh toán thành công. Báo cáo cuối ngày: mã, trạng thái, commit/PR, test, blocker, người hỗ trợ, kế hoạch ngày sau.

## 11. Ma trận FS tái dựng và kiểm tra

Nguồn: bảng phân công hiện có và Markdown đã dán (1).md. FS trong bảng là điều kiện trước khi thực hiện phần tích hợp/hoàn tất, không cấm chuẩn bị độc lập. CH là mốc tổng hợp, không phải điều kiện bắt đầu của chính nhiệm vụ thành phần. CH03 chỉ xác nhận migration; CH05 xác nhận model/service; CH04 xác nhận seed. Các phần migration/model/seed trong LU03, LI03, TR03 triển khai theo từng mốc nội bộ, không chờ seed để xác nhận migration.

- IC01: TR04 trước LI07 trước tích hợp TR06.
- IC02: TR15 báo giá cơ bản trước LI11; TR17 đầy đủ trước LI17.
- IC03: LI12 commit trước LU14; IPN thật cần endpoint HTTPS thử trước nghiệm thu GT05.
- IC04: hợp đồng yêu cầu refund bền vững trước LI16; worker/API LU18 sau commit; tích hợp LI17.
- IC06: SA06–07 chuẩn bị CRUD N3, hoàn tất N4; SA08 dùng dữ liệu catalog nền, không chờ SA06.
- IC09: quan hệ đánh giá từ TR03 bàn giao sớm; LU11 tích hợp dữ liệu hoàn chỉnh sau TR12.
- CH07/08/10/11 triển khai xuyên suốt; cạnh vào là mốc chốt minh chứng. CH12 và TR20 phối hợp song song; CH13 và SA18 không trùng giờ thực hiện.
- Hủy đơn đang giao không đồng nghĩa hoàn kho: chỉ hoàn kho sau xác nhận hàng đã trả thực tế.

Kiểm tra bằng Python graphlib: 96 mã, 197 cạnh FS duy nhất, 0 mã ngoài danh sách, 0 tự phụ thuộc, 0 chu trình, 0 cạnh có hạn tiền nhiệm muộn hơn hạn kế nhiệm. Đây là kiểm tra thứ tự mốc hạn, không chứng minh đủ giờ trong ngày hoặc CPM chính thức.

Thứ tự topo hợp lệ: CH01, CH10, LU02, TR02, SA01, CH02, LU01, LI01, TR01, SA02, LU04, LU03, LI02, LI04, TR03, LU05, LI03, CH03, TR04, TR10, TR14, CH05, TR05, TR07, TR08, TR09, SA04, TR12, CH04, LI13, TR15, CH06, SA10, LI05, SA03, TR16, LU06, LU07, LI06, LI08, SA05, SA08, SA09, TR17, LU08, LU09, LU10, LU11, LI07, LI09, SA06, LU12, TR11, TR06, LI10, LI18, SA07, LU13, LI11, SA14, LI12, LU14, LI14, LI15, SA15, LU15, LU16, SA11, LI16, TR13, LU18, SA16, LU17, SA12, TR18, SA17, LI17, SA13, CH09, CH14, SA18, LU19, LI19, TR19, SA19, LU20, LI20, TR20, CH07, CH08, CH13, SA20, CH12, CH11, CH15, CH16.

CP01 Schema → Model → Auth → Checkout; CP02 Giỏ → Mã → Đơn → MoMo; CP03 Routing → Quote → Checkout; CP04 Đơn → Trạng thái → Tồn kho → Thống kê; CP05 Hosting thử → IPN → Production. Đây là chuỗi rủi ro, không phải CPM đã tính.

Review: Lũy ↔ Linh; Trâm ↔ Sang; Production cả nhóm. Chậm trên 2h báo điều phối; BLOCKED nếu thiếu đầu vào; không bỏ phạm vi bắt buộc. Các trường FR, hỗ trợ, đầu ra và DoD vẫn là ánh xạ đề xuất, chưa đối chiếu nguyên văn toàn bộ bảng gốc.

## 12. Biên bản rà soát bổ sung

- Giữ 197 cạnh của bản tái dựng; chúng là phụ thuộc mốc hoàn tất/tích hợp, không phải toàn bộ FS bắt đầu công việc theo CPM.
- Bổ sung DoD riêng và người hỗ trợ cho 96 dòng; đây là đề xuất kỹ thuật, không phải nguyên văn bảng gốc.
- FR90 khôi phục về Lũy (LU12); TR18 giữ FR92,96. Đã duyệt tại 5.2.5.9; không tăng ngân sách, cần xác nhận đủ giờ.
- HT07 chia CH15/CH16 mỗi 0,5h để không vượt ngân sách CH15.
- IC09 quan hệ model bàn giao N2–N3; IC02 quote cơ bản trước LI11 N4; IC07 sau LI15; thử HTTPS trước IPN thật; CH15 trước CH16.
- SA06/07 và SA12 chia phần chuẩn bị/tích hợp; SA08 chỉ dùng catalog nền.
- Chưa xác minh quỹ giờ thực tế, dịch vụ ngoài, lịch theo giờ hay toàn bộ FR chi tiết từ tài liệu nguồn. Không đánh dấu DONE cho triển khai.
