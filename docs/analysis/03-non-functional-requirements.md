# YÊU CẦU PHI CHỨC NĂNG – LTW01

## 1. Thông tin và quy ước

Nhóm 05 — V2 — 05/12/2026. Bản tái dựng đã được xác nhận, không phải bản nguyên văn bước 4.4. P1: ưu tiên cao; P2: hoàn thiện/tối ưu, không miễn yêu cầu bắt buộc. Chung: cả bốn thành viên. Người phụ trách chính không thay thế trách nhiệm chung. Mọi trạng thái ban đầu là Chưa nghiệm thu.

## 2. Danh sách 60 NFR

### 2.1. Giao diện, trải nghiệm và khả năng tiếp cận

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR01 | Responsive | Hoạt động tại 360, 390, 768, 1024 và 1440px; không cuộn ngang toàn trang tại 360px và các chiều rộng kiểm tra | P1 | Chung | Chưa nghiệm thu |
| NFR02 | HTML hợp lệ | Không có lỗi W3C HTML Validator trên các trang thuộc phạm vi nghiệm thu | P1 | Chung | Chưa nghiệm thu |
| NFR03 | Accessibility | Lighthouse Accessibility ≥90 trên trang chủ, danh sách và chi tiết sản phẩm | P1 | Chung | Chưa nghiệm thu |
| NFR04 | Nhất quán giao diện | Sử dụng Bootstrap 5, Bootstrap Icons, Be Vietnam Pro và bộ giao diện V2 | P2 | Lũy | Chưa nghiệm thu |
| NFR05 | Ngôn ngữ | Giao diện và thông báo nghiệp vụ bằng tiếng Việt, Unicode chính xác | P1 | Chung | Chưa nghiệm thu |
| NFR06 | Định dạng tiền tệ | Hiển thị VND nhất quán, không dùng số thực dấu phẩy động để lưu số tiền thanh toán | P1 | Chung | Chưa nghiệm thu |
| NFR07 | Phản hồi thao tác | Thông báo thành công, thất bại, lỗi validation và trạng thái xử lý phù hợp | P1 | Chung | Chưa nghiệm thu |
| NFR08 | Hoạt động khi tắt JavaScript | Chức năng cốt lõi có HTML form hoặc điều hướng phía máy chủ | P1 | Chung | Chưa nghiệm thu |

**Phương pháp kiểm thử:** DevTools tại 5 kích thước, W3C, Lighthouse, bàn phím, tắt JavaScript.

### 2.2. Hiệu năng

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR09 | Thời gian phản hồi | Hướng tới phản hồi trang thông thường không quá 2 giây trong môi trường kiểm thử xác định | P2 | Chung | Chưa nghiệm thu |
| NFR10 | Phân trang phía máy chủ | Mặc định 12 sản phẩm/trang, không tải toàn bộ dữ liệu | P1 | Lũy | Chưa nghiệm thu |
| NFR11 | Tối ưu truy vấn | Index phù hợp với khóa ngoại, tìm kiếm, lọc và thống kê | P1 | Chung | Chưa nghiệm thu |
| NFR12 | Hạn chế N+1 Query | Eloquent eager loading và truy vấn tổng hợp phù hợp | P1 | Chung | Chưa nghiệm thu |
| NFR13 | Tối ưu tài nguyên | Tối ưu ảnh, lazy loading khi phù hợp, build CSS/JS bằng Vite | P2 | Lũy | Chưa nghiệm thu |

**Phương pháp kiểm thử:** Đo thời gian phản hồi có ghi môi trường, dữ liệu, thiết bị và mạng; kiểm tra query log, EXPLAIN và Vite build. Mốc 2 giây là mục tiêu, không phải SLA.

### 2.3. Bảo mật

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR14 | Chống SQL Injection | Eloquent, Query Builder hoặc truy vấn có tham số; không nối input trực tiếp vào SQL | P1 | Chung | Chưa nghiệm thu |
| NFR15 | Chống XSS | Escape dữ liệu bằng Blade; không hiển thị HTML chưa xử lý an toàn | P1 | Chung | Chưa nghiệm thu |
| NFR16 | Chống CSRF | Form và Fetch dùng CSRF phù hợp; IPN xác minh riêng | P1 | Chung | Chưa nghiệm thu |
| NFR17 | Bảo mật mật khẩu | Tối thiểu 8 ký tự, hash bằng Laravel, không lưu plaintext | P1 | Trâm | Chưa nghiệm thu |
| NFR18 | Xác thực và phân quyền | Kiểm tra role, trạng thái tài khoản và quyền phía máy chủ | P1 | Trâm, Sang | Chưa nghiệm thu |
| NFR19 | Chống IDOR | Kiểm tra quyền sở hữu đơn hàng, địa chỉ, giỏ hàng và đánh giá | P1 | Chung | Chưa nghiệm thu |
| NFR20 | Bảo mật session và cookie | Tái tạo session khi đăng nhập; HttpOnly, SameSite phù hợp và Secure trên HTTPS | P1 | Trâm | Chưa nghiệm thu |
| NFR21 | Rate Limiting | Giới hạn thử đăng nhập và endpoint nhạy cảm; phản hồi phù hợp khi vượt giới hạn | P1 | Trâm | Chưa nghiệm thu |
| NFR22 | Security Headers | CSP, chống MIME sniffing, chống nhúng trái phép và chính sách referrer phù hợp | P1 | Sang | Chưa nghiệm thu |
| NFR23 | Bảo vệ thông tin bí mật | Không commit .env, mật khẩu, API key, MoMo secret hoặc thông tin xác thực thật | P1 | Chung | Chưa nghiệm thu |
| NFR24 | Bảo mật môi trường production | APP_DEBUG=false; không lộ stack trace, SQL hoặc cấu hình nhạy cảm | P1 | Sang | Chưa nghiệm thu |
| NFR25 | Upload an toàn | JPEG, PNG, WebP hợp lệ, tối đa 2 MB; tên tệp an toàn, không thực thi mã | P1 | Sang | Chưa nghiệm thu |
| NFR26 | Quyền CSDL tối thiểu | Production dùng tài khoản CSDL riêng, không root, không cấp quyền dư thừa | P1 | Sang | Chưa nghiệm thu |

**Phương pháp kiểm thử:** Thử input sai, truy cập trái quyền, CSRF, session, upload, rate limit và headers. Không miễn CSRF toàn bộ /api/*; chỉ miễn endpoint IPN cần thiết và xác minh chữ ký.

### 2.4. Toàn vẹn dữ liệu và transaction

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR27 | Transaction đặt hàng | Đơn, chi tiết, tồn kho và lượt sử dụng mã nhất quán trong transaction | P1 | Linh | Chưa nghiệm thu |
| NFR28 | Kiểm soát đồng thời tồn kho | Không tồn âm hoặc bán vượt tồn khi nhiều khách đặt cùng lúc | P1 | Linh | Chưa nghiệm thu |
| NFR29 | Kiểm soát đồng thời mã giảm giá | Không vượt lượt, không dùng trùng trái quy định; kiểm tra lại trong transaction | P1 | Linh | Chưa nghiệm thu |
| NFR30 | Chống xử lý trùng nghiệp vụ | Khóa nghiệp vụ và UNIQUE ngăn tạo đơn, giao dịch hoặc hoàn tồn kho trùng | P1 | Linh, Lũy | Chưa nghiệm thu |
| NFR31 | Toàn vẹn đánh giá và trạng thái | Không đánh giá trái điều kiện, đánh giá trùng hoặc chuyển trạng thái trái quy tắc | P1 | Trâm, Linh | Chưa nghiệm thu |
| NFR32 | Rollback và phục hồi nhất quán | Rollback toàn bộ thay đổi thuộc transaction khi lỗi CSDL; đối soát hoặc bù trừ với hệ thống ngoài | P1 | Chung | Chưa nghiệm thu |

**Phương pháp kiểm thử:** Kiểm thử MariaDB đồng thời: tồn 5, hai khách đặt 3 mỗi người, chỉ một đơn thành công, tồn cuối 2. Kiểm tra rollback, mã giảm giá và khóa nghiệp vụ.

### 2.5. Cơ sở dữ liệu

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR33 | Số lượng bảng nghiệp vụ | 21 bảng V2, đáp ứng tối thiểu 8 bảng của giảng viên | P1 | Chung | Chưa nghiệm thu |
| NFR34 | Chuẩn hóa CSDL | Có quan hệ 1-N, N-N; chứng minh 3NF và giải thích snapshot, tổng hợp có chủ đích | P1 | Chung | Chưa nghiệm thu |
| NFR35 | Ràng buộc dữ liệu | PK, FK, UNIQUE, CHECK phù hợp; kiểm tra thực tế trên MariaDB | P1 | Chung | Chưa nghiệm thu |
| NFR36 | Migration và Seeder | Tạo CSDL từ môi trường sạch bằng migration và seeder đúng thứ tự phụ thuộc | P1 | Chung | Chưa nghiệm thu |
| NFR37 | Dữ liệu mẫu | Tối thiểu 30 sản phẩm thực tế, mục tiêu 45 và dữ liệu liên quan hợp lệ | P1 | Chung | Chưa nghiệm thu |
| NFR38 | Tài khoản kiểm thử | Admin và Customer phục vụ kiểm thử phân quyền, không dùng thông tin thật | P1 | Trâm | Chưa nghiệm thu |

**Phương pháp kiểm thử:** Fresh database, migration, seeder, kiểm tra FK/UNIQUE/CHECK và phân tích phụ thuộc hàm. 45 sản phẩm gồm 20 giáo trình, 10 sách tham khảo, 15 văn phòng phẩm.

### 2.6. Kiến trúc và chất lượng mã nguồn

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR39 | Kiến trúc MVC | Laravel MVC; không truy vấn CSDL trực tiếp trong Blade | P1 | Chung | Chưa nghiệm thu |
| NFR40 | Validation tập trung | Kiểm tra phía máy chủ bằng FormRequest hoặc cơ chế phù hợp | P1 | Chung | Chưa nghiệm thu |
| NFR41 | Tách biệt nghiệp vụ | Nghiệp vụ phức tạp trong Service, Policy cho tài nguyên, tuân thủ IC01–IC10 | P1 | Chung | Chưa nghiệm thu |
| NFR42 | Quy chuẩn mã nguồn | Quy tắc đặt tên V2, PSR-12, Laravel Pint | P2 | Chung | Chưa nghiệm thu |
| NFR43 | Tài liệu mã nguồn | README có cài đặt, framework, tài khoản kiểm thử, chức năng và URL | P1 | Lũy | Chưa nghiệm thu |

**Phương pháp kiểm thử:** Code review, Pint, rà soát Controller, Service, Model, Policy, Blade và README.

### 2.7. REST API và Fetch API

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR44 | Chuẩn REST JSON API | List/detail và thao tác ghi phù hợp; xác thực, phân quyền, JSON và HTTP status đúng ngữ cảnh | P1 | Chung | Chưa nghiệm thu |
| NFR45 | Tài liệu kiểm thử API | API Specification và api.http có trường hợp hợp lệ và không hợp lệ | P1 | Chung | Chưa nghiệm thu |
| NFR46 | Tương tác Fetch JSON | Tối thiểu 2 chức năng không tải lại trang; mục tiêu FR94–FR96 | P1 | Lũy, Linh, Trâm | Chưa nghiệm thu |

**Phương pháp kiểm thử:** Chạy api.http, kiểm tra JSON, quyền, HTTP status 200/201/204/400/401/403/404/409/422/429/500 theo ngữ cảnh; kiểm tra Fetch và fallback HTML. Cơ chế auth chốt ở API Specification.

### 2.8. An toàn thanh toán MoMo

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR47 | Tích hợp thanh toán thực | MoMo Sandbox thực tế; tạo giao dịch phía server từ đơn đã lưu | P1 | Lũy | Chưa nghiệm thu |
| NFR48 | Xác minh giao dịch | Kiểm tra chữ ký IPN, mã đơn, mã giao dịch, số tiền; không tin return trình duyệt | P1 | Lũy | Chưa nghiệm thu |
| NFR49 | Idempotency thanh toán | IPN trùng, truy vấn lặp hoặc hoàn tiền lặp không gây xử lý nghiệp vụ trùng | P1 | Lũy | Chưa nghiệm thu |
| NFR50 | Đối soát, hết hạn và hoàn tiền | Xác minh trước khi hủy đơn hết hạn, ghi nhận giao dịch đến muộn và xác minh hoàn tiền | P1 | Lũy, Linh | Chưa nghiệm thu |

**Phương pháp kiểm thử:** Sandbox thực tế; thử IPN sai chữ ký, sai tiền, trùng, đến muộn, return giả, đối soát và hoàn tiền. Giữ đơn dự kiến 15 phút; xác minh khả năng API. Không gọi API ngoài trong transaction kéo dài.

### 2.9. Độ tin cậy khi tính phí giao hàng

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR51 | Tính phí phía máy chủ | Không tin số tiền hoặc khoảng cách trình duyệt gửi; xác minh dữ liệu định tuyến | P1 | Trâm | Chưa nghiệm thu |
| NFR52 | Kiểm soát giới hạn giao hàng | Kiểm tra tọa độ, địa chỉ, hình thức nhận và giới hạn mặc định 10.000 mét | P1 | Trâm | Chưa nghiệm thu |
| NFR53 | Xử lý lỗi dịch vụ định tuyến | Timeout, lỗi API hoặc không có tuyến: thông báo, thử lại hoặc đổi hình thức nhận | P1 | Trâm | Chưa nghiệm thu |
| NFR54 | Bảo toàn thông tin báo phí | Gắn địa chỉ, có thời hạn, xác minh lại khi đặt và lưu snapshot vào đơn | P1 | Trâm, Linh | Chưa nghiệm thu |

**Phương pháp kiểm thử:** Phí mặc định max(10000, 5000 + 3000 × km), làm tròn VND. Thử 0, sát ngưỡng tối thiểu, 10 km, vượt 10 km, tọa độ sai, API lỗi và báo phí hết hạn. Không gán phí 0 khi API lỗi.

### 2.10. Git và làm việc nhóm

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR55 | Quản lý phiên bản | Repo công khai, main và feature/fix, giữ tag và nhánh đến khi chấm | P1 | Chung | Chưa nghiệm thu |
| NFR56 | Đóng góp và tích hợp | Commit cá nhân theo tuần; review PR, xử lý xung đột và kiểm thử trước merge | P1 | Chung | Chưa nghiệm thu |

**Phương pháp kiểm thử:** Kiểm tra log, tag, nhánh, PR và commit cá nhân; bảo toàn lịch sử.

### 2.11. Triển khai hệ thống

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR57 | Triển khai máy chủ thật | HTTPS công khai, dữ liệu mẫu, không dùng localhost hoặc tunnel thay thế | P1 | Sang | Chưa nghiệm thu |
| NFR58 | Cấu hình production | Document root public/; CSDL, storage, frontend build, scheduler và queue phù hợp | P1 | Sang, Lũy | Chưa nghiệm thu |

**Phương pháp kiểm thử:** Kiểm tra HTTPS công khai, public document root, PHP tương thích Laravel 12, CSDL, storage, cron và queue. Local artisan serve không phải production.

### 2.12. Kiểm thử và nghiệm thu

| Mã | Yêu cầu | Tiêu chí nghiệm thu | Ưu tiên | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| NFR59 | Kiểm thử hệ thống | Unit, Feature, Integration Test phù hợp; luồng đúng, lỗi, biên và hồi quy | P1 | Chung | Chưa nghiệm thu |
| NFR60 | Minh chứng nghiệm thu | Test Case, Expected Result, Actual Result, Pass/Fail, minh chứng và lỗi còn tồn tại | P1 | Chung | Chưa nghiệm thu |

**Phương pháp kiểm thử:** Thiết kế test theo FR/NFR/BR; AAA cho Unit Test, chạy test, ghi Expected/Actual và Pass/Fail, sửa lỗi, hồi quy. Không tuyên bố coverage 100% nếu chưa đo.

## 3. Tổng hợp

| Nhóm | P1 | P2 | Tổng |
|---|---:|---:|---:|
| Giao diện, trải nghiệm và khả năng tiếp cận | 7 | 1 | 8 |
| Hiệu năng | 3 | 2 | 5 |
| Bảo mật | 13 | 0 | 13 |
| Toàn vẹn dữ liệu và transaction | 6 | 0 | 6 |
| Cơ sở dữ liệu | 6 | 0 | 6 |
| Kiến trúc và chất lượng mã nguồn | 4 | 1 | 5 |
| REST API và Fetch API | 3 | 0 | 3 |
| An toàn thanh toán MoMo | 4 | 0 | 4 |
| Độ tin cậy khi tính phí giao hàng | 4 | 0 | 4 |
| Git và làm việc nhóm | 2 | 0 | 2 |
| Triển khai hệ thống | 2 | 0 | 2 |
| Kiểm thử và nghiệm thu | 2 | 0 | 2 |
| Tổng | 56 | 4 | 60 |

## 4. Đối chiếu 15 nhóm yêu cầu giảng viên

1. Phân tích thiết kế: NFR34,41,43 và tài liệu
2. Responsive/W3C/Accessibility: NFR01–04
3. Validation/Fetch: NFR07–08,40,46
4. Auth: NFR17–21
5. Tìm kiếm: NFR10–12, FR10–14
6. CRUD: NFR25,35,40, FR67–82
7. Transaction: NFR27–32
8. REST: NFR44–46
9. Dashboard: NFR11–12, FR83–88
10. Bảo mật: NFR14–26
11. CSDL: NFR33–38
12. MVC: NFR39–43
13. Git: NFR55–56
14. HTTPS: NFR57–58
15. Thanh toán: NFR47–50

Đối chiếu ở mức thiết kế, chưa phải minh chứng đạt.

## 5. Trách nhiệm và thứ tự áp dụng

Lũy: giao diện, catalog, build, README, API sản phẩm, MoMo. Linh: transaction, tồn kho, coupon, chống trùng. Trâm: auth, session, quyền tài nguyên, đánh giá, giao hàng. Sang: admin, upload, headers, production, CSDL và hosting. Chung: responsive, validation, bảo mật, MVC, Git, kiểm thử.

Nền tảng: NFR14–26,33–43,55–56. Lập trình: NFR01–13,27–32,44–54. Tích hợp: NFR16,18–19,27–32,41,44–54. Kiểm thử: toàn bộ 60. Triển khai: NFR20,22–26,47–50,57–60. Bảo mật và transaction thực hiện ngay khi lập trình.

## 6. Rà soát RN01–RN12

- RN01: 56 P1 và 4 P2.
- RN02: 2 giây là mục tiêu tối ưu có điều kiện đo.
- RN03: 5 kích thước, bắt buộc 360px.
- RN04: Accessibility trên trang chủ, danh sách, chi tiết.
- RN05: Không miễn CSRF hàng loạt; IPN xác minh riêng.
- RN06: Phân tích 3NF, snapshot và tổng hợp.
- RN07: MoMo Sandbox thực, xác minh khả năng API.
- RN08: Không gán phí 0 khi API lỗi.
- RN09: Trách nhiệm chính không thay trách nhiệm chung.
- RN10: Chỉ đánh dấu đạt khi có minh chứng.
- RN11: Xác minh hosting, HTTPS, scheduler, queue.
- RN12: Frontend Build kiểm tra ở bước 5.9.

## 7. Minh chứng nghiệm thu

Ghi mã NFR, Test Case, môi trường, Expected Result, Actual Result, Pass/Fail, liên kết minh chứng và lỗi tồn tại. Chưa có kết quả kiểm thử thực tế cho tài liệu này.

## Ghi chú hiệu chỉnh V2

REST API xác thực và CSRF theo cơ chế được chốt tại 5.2.8; chỉ ngoại lệ CSRF đúng endpoint IPN, vẫn xác minh chữ ký. Kiểm tra tìm kiếm tiếng Việt trên MariaDB thực tế. Không gọi API ngoài trong transaction khóa tồn kho. Xác minh MoMo, định tuyến, hosting trước nghiệm thu; chưa có minh chứng thực tế.
