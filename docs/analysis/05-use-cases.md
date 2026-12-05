# 05 – Use Cases V2

**Đề tài:** LTW01 – Website bán sách và văn phòng phẩm cho sinh viên.

Bản tái dựng đã được xác nhận ngày 05/12/2026; không phải bản nguyên văn bước 4.6. Trạng thái toàn bộ UC: Chưa nghiệm thu. Các liên kết yêu cầu cần rà soát tại 5.2.3.6.

## 1. Actor

| Mã | Actor | Vai trò |
|---|---|---|
| ACT01 | Guest | Catalog, giỏ hàng, đăng ký, đăng nhập, liên hệ |
| ACT02 | Customer | Mua hàng, tài khoản, thanh toán, đánh giá |
| ACT03 | Admin | Quản trị, đơn hàng, giao dịch, thống kê |
| ACT04 | MoMo Sandbox | Thanh toán, IPN, đối soát, hoàn tiền |
| ACT05 | Routing API | Khoảng cách đường đi |

Scheduler là cơ chế kích hoạt nội bộ UC38, không phải Actor UML bên ngoài hệ thống; giữ 5 Actor.

## 2. Danh mục 56 Use Case

### 2.1. Tài khoản và xác thực

| Mã UC | Tên Use Case | Actor | FR liên quan | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| UC01 | Đăng ký tài khoản | Guest | FR01 | Trâm | Chưa nghiệm thu |
| UC02 | Đăng nhập | Guest | FR02 | Trâm | Chưa nghiệm thu |
| UC03 | Đăng xuất | Customer, Admin | FR03 | Trâm | Chưa nghiệm thu |
| UC04 | Đổi mật khẩu | Customer, Admin | FR04 | Trâm | Chưa nghiệm thu |
| UC05 | Quản lý thông tin cá nhân | Customer | FR05 | Trâm | Chưa nghiệm thu |
| UC06 | Quản lý địa chỉ nhận hàng | Customer | FR06 | Trâm | Chưa nghiệm thu |

### 2.2. Sản phẩm và tìm kiếm

| Mã UC | Tên Use Case | Actor | FR liên quan | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| UC07 | Xem trang chủ | Guest, Customer | FR07–FR08 | Lũy | Chưa nghiệm thu |
| UC08 | Xem danh sách sản phẩm | Guest, Customer | FR09,FR15–FR16,FR89 | Lũy | Chưa nghiệm thu |
| UC09 | Tìm kiếm sản phẩm | Guest, Customer | FR10,FR89,FR94 | Lũy | Chưa nghiệm thu |
| UC10 | Lọc sản phẩm theo danh mục | Guest, Customer | FR11 | Lũy | Chưa nghiệm thu |
| UC11 | Lọc sản phẩm theo học phần và khoảng giá | Guest, Customer | FR12–FR13 | Lũy | Chưa nghiệm thu |
| UC12 | Sắp xếp và phân trang sản phẩm | Guest, Customer | FR14 | Lũy | Chưa nghiệm thu |
| UC13 | Xem chi tiết sản phẩm | Guest, Customer | FR17,FR90 | Trâm | Chưa nghiệm thu |
| UC14 | Xem sản phẩm liên quan | Guest, Customer | FR18 | Trâm | Chưa nghiệm thu |

### 2.3. Giỏ hàng và mã giảm giá

| Mã UC | Tên Use Case | Actor | FR liên quan | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| UC15 | Thêm sản phẩm vào giỏ hàng | Guest, Customer | FR24–FR26,FR91,FR95 | Linh | Chưa nghiệm thu |
| UC16 | Xem giỏ hàng | Guest, Customer | FR24–FR25,FR29,FR91 | Linh | Chưa nghiệm thu |
| UC17 | Cập nhật số lượng sản phẩm | Guest, Customer | FR27,FR91,FR95 | Linh | Chưa nghiệm thu |
| UC18 | Xóa sản phẩm khỏi giỏ hàng | Guest, Customer | FR28,FR91,FR95 | Linh | Chưa nghiệm thu |
| UC19 | Hợp nhất giỏ hàng sau đăng nhập | Customer | FR30 | Linh | Chưa nghiệm thu |
| UC20 | Áp dụng mã giảm giá | Customer | FR31–FR36,FR91 | Linh | Chưa nghiệm thu |
| UC21 | Áp dụng đồng thời hai loại mã | Customer | FR37,FR39 | Linh | Chưa nghiệm thu |
| UC22 | Gỡ mã giảm giá | Customer | FR38–FR39,FR91 | Linh | Chưa nghiệm thu |
| UC23 | Chuẩn bị đặt hàng | Customer | FR40–FR41 | Linh | Chưa nghiệm thu |

### 2.4. Nhận hàng và giao hàng

| Mã UC | Tên Use Case | Actor | FR liên quan | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| UC24 | Nhập thông tin người nhận | Customer | FR42 | Trâm | Chưa nghiệm thu |
| UC25 | Chọn nhận hàng tại quầy | Customer | FR43 | Trâm | Chưa nghiệm thu |
| UC26 | Chọn giao hàng tại KTX | Customer | FR44 | Trâm | Chưa nghiệm thu |
| UC27 | Tính và xác minh phí giao ngoài KTX | Customer, Routing API | FR45–FR46 | Trâm | Chưa nghiệm thu |

### 2.5. Đơn hàng và thanh toán tiền mặt

| Mã UC | Tên Use Case | Actor | FR liên quan | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| UC28 | Tính tổng tiền đơn hàng | Customer | FR47 | Linh | Chưa nghiệm thu |
| UC29 | Chọn phương thức thanh toán | Customer | FR55–FR56 | Linh | Chưa nghiệm thu |
| UC30 | Xem lịch sử đơn hàng | Customer | FR50 | Linh | Chưa nghiệm thu |
| UC31 | Xem chi tiết và theo dõi đơn hàng | Customer | FR51–FR52 | Linh | Chưa nghiệm thu |
| UC32 | Xác nhận và tạo đơn hàng | Customer | FR48–FR49 | Linh | Chưa nghiệm thu |
| UC33 | Hủy đơn hàng | Customer | FR53–FR54 | Linh | Chưa nghiệm thu |
| UC34 | Xử lý thanh toán tiền mặt | Customer, Admin | FR55,FR79 | Linh | Chưa nghiệm thu |

### 2.6. Thanh toán MoMo và hoàn tiền

| Mã UC | Tên Use Case | Actor | FR liên quan | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| UC35 | Khởi tạo thanh toán MoMo | Customer, MoMo Sandbox | FR56–FR57 | Lũy | Chưa nghiệm thu |
| UC36 | Tiếp nhận và xác minh IPN | MoMo Sandbox | FR59,FR61,FR65 | Lũy | Chưa nghiệm thu |
| UC37 | Xem kết quả và lịch sử thanh toán | Customer | FR58,FR62 | Lũy | Chưa nghiệm thu |
| UC38 | Đối soát và xử lý giao dịch hết hạn | MoMo Sandbox, Admin | FR60,FR63,FR65 | Lũy | Chưa nghiệm thu |
| UC39 | Xử lý hoàn tiền | Admin, MoMo Sandbox | FR64–FR65 | Lũy | Chưa nghiệm thu |

### 2.7. Đánh giá và liên hệ

| Mã UC | Tên Use Case | Actor | FR liên quan | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| UC40 | Xem đánh giá sản phẩm | Guest, Customer | FR19,FR22,FR92 | Trâm | Chưa nghiệm thu |
| UC41 | Gửi đánh giá sản phẩm | Customer | FR20–FR21,FR92,FR96 | Trâm | Chưa nghiệm thu |
| UC42 | Chỉnh sửa đánh giá cá nhân | Customer | FR20–FR21,FR92,FR96 | Trâm | Chưa nghiệm thu |
| UC43 | Xem thông tin giới thiệu | Guest, Customer | FR23 | Trâm | Chưa nghiệm thu |
| UC44 | Gửi thông tin liên hệ | Guest, Customer | FR23 | Trâm | Chưa nghiệm thu |

### 2.8. Quản trị và thống kê

| Mã UC | Tên Use Case | Actor | FR liên quan | Phụ trách | Trạng thái |
|---|---|---|---|---|---|
| UC45 | Truy cập khu vực quản trị | Admin | FR66 | Sang | Chưa nghiệm thu |
| UC46 | Quản lý sản phẩm | Admin | FR68–FR72,FR82 | Sang | Chưa nghiệm thu |
| UC47 | Quản lý danh mục | Admin | FR67,FR82 | Sang | Chưa nghiệm thu |
| UC48 | Quản lý học phần và liên kết sản phẩm | Admin | FR73–FR74,FR82 | Sang | Chưa nghiệm thu |
| UC49 | Quản lý mã giảm giá | Admin | FR75,FR82 | Sang | Chưa nghiệm thu |
| UC50 | Quản lý khu KTX | Admin | FR76 | Sang | Chưa nghiệm thu |
| UC51 | Quản lý cấu hình giao hàng | Admin | FR77 | Sang | Chưa nghiệm thu |
| UC52 | Quản lý đơn hàng và trạng thái | Admin | FR78–FR80 | Sang | Chưa nghiệm thu |
| UC53 | Quản lý giao dịch và đối soát | Admin | FR81 | Sang | Chưa nghiệm thu |
| UC54 | Xem Dashboard tổng quan | Admin | FR83–FR85,FR93 | Sang | Chưa nghiệm thu |
| UC55 | Xem thống kê doanh thu và biểu đồ | Admin | FR83,FR86,FR88,FR93 | Sang | Chưa nghiệm thu |
| UC56 | Xem sản phẩm bán chạy và tồn kho thấp | Admin | FR85,FR87–FR88,FR93 | Sang | Chưa nghiệm thu |

## 3. Phân công

| Thành viên | FR | BR | UC |
|---|---:|---:|---:|
| Lũy | 23 | 24 | 11 |
| Linh | 29 | 40 | 16 |
| Trâm | 20 | 30 | 17 |
| Sang | 24 | 12 | 12 |
| Tổng | 96 | 106 | 56 |

## 4. Đặc tả chi tiết 14 Use Case

### 4.1. UC01 – Đăng ký tài khoản

- Actor: Guest
- Phụ trách: Trâm
- Mục tiêu: Đăng ký tài khoản.
- Tiền điều kiện: Chưa đăng nhập.
- Hậu điều kiện: Tạo tài khoản Customer, mật khẩu đã hash.

**Luồng chính**

1. Mở trang đăng ký.
2. Nhập thông tin cá nhân, email, mật khẩu.
3. Kiểm tra validation.
4. Kiểm tra email duy nhất.
5. Hash mật khẩu và lưu Customer.
6. Thông báo và điều hướng.

**Luồng thay thế:** Nhập lại dữ liệu khi không hợp lệ.

**Ngoại lệ:** Email trùng, mật khẩu dưới 8 ký tự, xác nhận sai, lỗi CSDL.

**Liên kết:** FR01; BR02–BR05; NFR17, NFR40.

### 4.2. UC02 – Đăng nhập

- Actor: Guest
- Phụ trách: Trâm
- Mục tiêu: Đăng nhập.
- Tiền điều kiện: Có tài khoản hợp lệ.
- Hậu điều kiện: Session xác thực an toàn.

**Luồng chính**

1. Nhập email và mật khẩu.
2. Kiểm tra validation và rate limit.
3. Xác minh mật khẩu và trạng thái.
4. Tái tạo session ID.
5. Customer có giỏ Guest thì gọi IC01.
6. Điều hướng theo role.

**Luồng thay thế:** Hợp nhất giỏ thất bại: giữ giỏ Guest và thông báo.

**Ngoại lệ:** Sai thông tin, bị khóa, vượt giới hạn.

**Liên kết:** FR02, FR30; BR06, BR27–BR29; NFR18, NFR20–NFR21.

### 4.3. UC09 – Tìm kiếm sản phẩm

- Actor: Guest, Customer
- Phụ trách: Lũy
- Mục tiêu: Tìm kiếm sản phẩm.
- Tiền điều kiện: Truy cập catalog.
- Hậu điều kiện: Hiển thị kết quả phù hợp.

**Luồng chính**

1. Nhập từ khóa.
2. Chuẩn hóa tham số.
3. Tìm kiếm không phân biệt hoa thường và dấu tiếng Việt.
4. Kết hợp lọc và sắp xếp.
5. Phân trang 12 sản phẩm.
6. Hiển thị và giữ tham số.

**Luồng thay thế:** Không có kết quả, từ khóa rỗng, HTML form khi tắt JS.

**Ngoại lệ:** Tham số sai hoặc lỗi truy vấn.

**Liên kết:** FR09–FR14, FR89, FR94; NFR08, NFR10–NFR12, NFR14, NFR46.

### 4.4. UC15 – Thêm sản phẩm vào giỏ hàng

- Actor: Guest, Customer
- Phụ trách: Linh
- Mục tiêu: Thêm sản phẩm vào giỏ hàng.
- Tiền điều kiện: Sản phẩm tồn tại, đang bán, còn hàng.
- Hậu điều kiện: Giỏ cập nhật, chưa trừ tồn.

**Luồng chính**

1. Chọn sản phẩm và số lượng.
2. Xác minh dữ liệu.
3. Xác định giỏ session hoặc CSDL.
4. Kiểm tra tổng số lượng.
5. Tạo hoặc cập nhật dòng.
6. Tính lại giá trị và thông báo.

**Luồng thay thế:** Cập nhật dòng đã tồn tại.

**Ngoại lệ:** Ngừng bán, hết hàng, số lượng sai hoặc vượt tồn.

**Liên kết:** FR24–FR26, FR91, FR95; BR19–BR26, BR30.

### 4.5. UC20 – Áp dụng mã giảm giá

- Actor: Customer
- Phụ trách: Linh
- Mục tiêu: Áp dụng mã giảm giá.
- Tiền điều kiện: Customer đăng nhập, giỏ hợp lệ.
- Hậu điều kiện: Áp dụng mã tạm thời, chưa ghi lượt sử dụng.

**Luồng chính**

1. Nhập mã.
2. Kiểm tra tồn tại, trạng thái, thời hạn.
3. Kiểm tra đơn tối thiểu.
4. Kiểm tra lượt và lịch sử tài khoản.
5. Kiểm tra tối đa hai mã khác loại.
6. Tính giảm theo BR42–BR44.
7. Hiển thị kết quả.

**Luồng thay thế:** Áp dụng thêm mã khác loại theo UC21.

**Ngoại lệ:** Mã sai, hết hạn, hết lượt, đã dùng, không đủ giá trị hoặc trùng loại.

**Liên kết:** FR31–FR39; BR31–BR46; NFR29.

### 4.6. UC23 – Chuẩn bị đặt hàng

- Actor: Customer
- Phụ trách: Linh
- Mục tiêu: Chuẩn bị đặt hàng.
- Tiền điều kiện: Đăng nhập, giỏ có sản phẩm.
- Hậu điều kiện: Checkout hợp lệ, chưa tạo đơn.

**Luồng chính**

1. Chọn đặt hàng.
2. Kiểm tra quyền.
3. Kiểm tra sản phẩm, giá, tồn.
4. Kiểm tra mã.
5. Hiển thị người nhận, giao hàng, thanh toán.
6. Chuẩn bị xác nhận.

**Luồng thay thế:** Guest đăng nhập; giá hoặc tồn thay đổi yêu cầu xác nhận lại.

**Ngoại lệ:** Giỏ rỗng, sản phẩm không hợp lệ.

**Liên kết:** FR40–FR47; BR07, BR19–BR30, BR45.

### 4.7. UC27 – Tính và xác minh phí giao ngoài KTX

- Actor: Customer, Routing API
- Phụ trách: Trâm
- Mục tiêu: Tính và xác minh phí giao ngoài KTX.
- Tiền điều kiện: Địa chỉ và cấu hình cửa hàng hợp lệ.
- Hậu điều kiện: Báo phí gắn địa chỉ và thời hạn.

**Luồng chính**

1. Chọn giao ngoài KTX.
2. Nhập hoặc chọn địa chỉ và vị trí.
3. Server kiểm tra tọa độ.
4. Gọi Routing API.
5. Kiểm tra giới hạn.
6. Tính phí.
7. Tạo báo phí và hiển thị.

**Luồng thay thế:** Thử lại hoặc đổi hình thức nhận.

**Ngoại lệ:** Địa chỉ sai, vượt 10 km mặc định, timeout, API lỗi, không có tuyến.

**Liên kết:** FR45–FR46; BR53–BR58; NFR51–NFR54; IC02.

### 4.8. UC32 – Xác nhận và tạo đơn hàng

- Actor: Customer
- Phụ trách: Linh
- Mục tiêu: Xác nhận và tạo đơn hàng.
- Tiền điều kiện: Xác thực, giỏ và checkout hợp lệ.
- Hậu điều kiện: Đơn, chi tiết, tồn kho, mã nhất quán.

**Luồng chính**

1. Xác nhận đặt hàng.
2. Kiểm tra dữ liệu, báo phí, khóa chống trùng.
3. Bắt đầu transaction.
4. Kiểm tra lại giá, tồn và mã.
5. Tính tổng phía server.
6. Tạo đơn và chi tiết.
7. Trừ tồn, ghi biến động và sử dụng mã.
8. Commit.
9. Xóa dòng giỏ đã đặt.
10. Điều hướng kết quả hoặc IC03.

**Luồng thay thế:** Yêu cầu trùng xử lý idempotent; MoMo lỗi sau commit xử lý theo trạng thái và hết hạn, không rollback đơn đã commit.

**Ngoại lệ:** Hết hàng, hết lượt, báo phí hết hạn, lỗi CSDL: rollback nếu trong transaction.

**Liên kết:** FR47–FR49; BR31–BR46, BR59–BR66; NFR27–NFR32.

### 4.9. UC35 – Khởi tạo thanh toán MoMo

- Actor: Customer, MoMo Sandbox
- Phụ trách: Lũy
- Mục tiêu: Khởi tạo thanh toán MoMo.
- Tiền điều kiện: Đơn đã lưu, chọn MoMo, tổng tiền dương, đủ điều kiện.
- Hậu điều kiện: Ghi nhận giao dịch và URL hợp lệ nếu thành công.

**Luồng chính**

1. Đọc đơn.
2. Kiểm tra sở hữu và trạng thái.
3. Tạo mã giao dịch và request ID duy nhất.
4. Tạo chữ ký server.
5. Gửi MoMo Sandbox.
6. Lưu kết quả.
7. Điều hướng URL hợp lệ.

**Luồng thay thế:** Đối soát khi kết quả chưa rõ.

**Ngoại lệ:** Timeout, chữ ký sai, cấu hình sai, không đủ điều kiện.

**Liên kết:** FR56–FR57; BR73–BR76, BR82; NFR47; IC03.

### 4.10. UC36 – Tiếp nhận và xác minh IPN

- Actor: MoMo Sandbox
- Phụ trách: Lũy
- Mục tiêu: Tiếp nhận và xác minh IPN.
- Tiền điều kiện: Server nhận IPN.
- Hậu điều kiện: Chỉ cập nhật kết quả đã xác minh.

**Luồng chính**

1. Nhận IPN.
2. Kiểm tra cấu trúc và chữ ký.
3. Đối chiếu đơn, giao dịch, số tiền.
4. Kiểm tra idempotency trong transaction.
5. Ghi nhận kết quả.
6. Cập nhật trạng thái.
7. Phản hồi theo giao thức MoMo.

**Luồng thay thế:** IPN trùng không xử lý lại; thành công đến muộn đối soát và hoàn tiền.

**Ngoại lệ:** Sai chữ ký, sai tiền, không tìm thấy giao dịch, lỗi CSDL.

**Liên kết:** FR59, FR61, FR65; BR77–BR81, BR86; NFR48–NFR49.

### 4.11. UC38 – Đối soát và xử lý giao dịch hết hạn

- Actor: MoMo Sandbox, Admin
- Phụ trách: Lũy
- Mục tiêu: Đối soát và xử lý giao dịch hết hạn.
- Tiền điều kiện: Có giao dịch cần đối soát hoặc đơn đến hạn.
- Hậu điều kiện: Xử lý theo kết quả đã xác minh.

**Luồng chính**

1. Xác định giao dịch.
2. Truy vấn MoMo.
3. Xác minh kết quả.
4. Nếu thành công ghi nhận.
5. Nếu đủ điều kiện hết hạn gọi IC10.
6. Hủy đơn, hoàn kho, hoàn lượt theo quy tắc.
7. Lưu kết quả.

**Luồng thay thế:** Kết quả chưa rõ thì tiếp tục đối soát.

**Ngoại lệ:** Timeout hoặc chưa xác định kết quả, không tự suy diễn thất bại.

**Liên kết:** FR60, FR63, FR65; BR82–BR86; NFR50; IC10.

### 4.12. UC41 – Gửi đánh giá sản phẩm

- Actor: Customer
- Phụ trách: Trâm
- Mục tiêu: Gửi đánh giá sản phẩm.
- Tiền điều kiện: Customer có đơn hoàn tất chứa sản phẩm, chưa đánh giá.
- Hậu điều kiện: Tạo đánh giá hợp lệ và cập nhật điểm trung bình.

**Luồng chính**

1. Mở đánh giá.
2. Nhập sao và nội dung.
3. Kiểm tra quyền và IC07.
4. Kiểm tra 1–5 sao.
5. Kiểm tra trùng.
6. Lưu đánh giá và bằng chứng chi tiết đơn.
7. Trả kết quả.

**Luồng thay thế:** Đã đánh giá thì dùng UC42.

**Ngoại lệ:** Chưa mua, đơn chưa hoàn tất, dữ liệu sai, vi phạm UNIQUE.

**Liên kết:** FR19–FR22, FR92, FR96; BR87–BR94; NFR31; IC07, IC09.

### 4.13. UC46 – Quản lý sản phẩm

- Actor: Admin
- Phụ trách: Sang
- Mục tiêu: Quản lý sản phẩm.
- Tiền điều kiện: Admin xác thực và có quyền.
- Hậu điều kiện: Thay đổi sản phẩm hợp lệ, bảo toàn lịch sử.

**Luồng chính**

1. Mở danh sách.
2. Chọn thêm, sửa, xóa hoặc ngừng bán.
3. Nhập dữ liệu và ảnh.
4. Kiểm tra validation, mã và danh mục.
5. Kiểm tra ảnh an toàn.
6. Lưu và điều chỉnh kho qua IC06.
7. Điều hướng và flash message.

**Luồng thay thế:** Có lịch sử đơn thì ngừng bán thay vì xóa cứng.

**Ngoại lệ:** 1062, 1451, ảnh sai, lỗi lưu.

**Liên kết:** FR68–FR72, FR82; BR11–BR20, BR95–BR101; NFR25; IC06.

### 4.14. UC52 – Quản lý đơn hàng và trạng thái

- Actor: Admin
- Phụ trách: Sang
- Mục tiêu: Quản lý đơn hàng và trạng thái.
- Tiền điều kiện: Admin có quyền, đơn tồn tại.
- Hậu điều kiện: Trạng thái, thanh toán, tồn kho và lịch sử nhất quán.

**Luồng chính**

1. Mở danh sách và chi tiết.
2. Kiểm tra trạng thái và thanh toán.
3. Chọn trạng thái hợp lệ.
4. Gọi IC05.
5. Kiểm tra lại trong transaction.
6. Cập nhật trạng thái và lịch sử.
7. Hiển thị kết quả.

**Luồng thay thế:** Hủy đơn: kiểm tra hoàn kho, hoàn lượt và hoàn tiền qua IC04.

**Ngoại lệ:** Chuyển trái quy tắc, MoMo chưa thanh toán, yêu cầu trùng, chưa đủ điều kiện hoàn kho.

**Liên kết:** FR78–FR81; BR68–BR72, BR81, BR84–BR86; IC04–IC06.

## 5. Quan hệ và sơ đồ nghiệp vụ

```mermaid
flowchart TD
 A[UC23 Chuẩn bị đặt hàng] --> B[UC24 Người nhận]
 B --> C[UC28 Tính tổng tiền]
 C --> D[UC29 Chọn thanh toán]
 D --> E[UC32 Tạo đơn]
 E --> F{Sau commit}
 F --> G[UC34 Tiền mặt]
 F --> H[UC35 MoMo]
 F --> I[Không cần thanh toán nếu tổng bằng 0]
```

Sơ đồ trình tự khái quát, không phải ký pháp UML. Nhánh tổng bằng 0 diễn giải BR và RB01, không thêm UC.

| Nguồn | Quan hệ dự kiến | Đích | Điều kiện |
|---|---|---|---|
| UC19 | extend | UC02 | Có giỏ Guest |
| UC21 | extend | UC20 | Thêm mã khác loại |
| UC25 | extend | UC24 | Nhận tại quầy |
| UC26 | extend | UC24 | Giao KTX |
| UC27 | extend | UC24 | Giao ngoài KTX |
| UC32 | include | UC28 | Tính lại tổng |
| UC35 | extend | UC32 | MoMo, tổng dương |
| UC39 | Phụ thuộc nghiệp vụ (không phải UML extend) | UC33 | Phát sinh nghĩa vụ hoàn tiền |
| UC39 | Phụ thuộc nghiệp vụ (không phải UML extend) | UC52 | Admin hủy cần hoàn tiền |

Rà soát ký pháp và điểm mở rộng tại RU10. UC36 và UC38 có thể diễn ra độc lập, không phải thao tác bắt buộc ngay trong request tạo đơn. Hoàn tiền có thể bất đồng bộ.

## 6. Hợp đồng tích hợp

| Mã | Use Case | Phối hợp |
|---|---|---|
| IC01 | UC02, UC19 | Trâm – Linh |
| IC02 | UC27, UC28, UC32 | Linh – Trâm |
| IC03 | UC32, UC35 | Linh – Lũy |
| IC04 | UC33, UC39, UC52 | Linh – Lũy – Sang |
| IC05 | UC52 | Sang – Linh |
| IC06 | UC46, UC52 | Sang – Linh |
| IC07 | UC41, UC42 | Trâm – Linh |
| IC08 | UC13, UC14 | Trâm – Lũy |
| IC09 | UC08, UC40–UC42 | Lũy – Trâm |
| IC10 | UC38 | Lũy – Linh |

## 7. Nội dung rà soát

| Mã | Nội dung | Hướng xử lý |
|---|---|---|
| RU01 | Danh mục | Đủ UC01–UC56 |
| RU02 | Phân công | 11–16–17–12 theo V2 |
| RU03 | Actor | Ba người dùng, hai hệ thống hỗ trợ |
| RU04 | Đặc tả | Đúng 14 UC trọng tâm |
| RU05 | Truy vết FR | Kiểm tra bao phủ 96 FR |
| RU06 | Truy vết BR | Liên kết quy tắc tương ứng |
| RU07 | Checkout | Kiểm tra lại trong transaction |
| RU08 | Thanh toán | Phân biệt Return, IPN, đối soát |
| RU09 | Tích hợp | Giữ IC01–IC10 |
| RU10 | UML | Rà soát include/extend và bất đồng bộ |
| RU11 | Ngoại lệ | Lỗi, rollback, idempotency, quyền truy cập |
| RU12 | Phạm vi | Không mở rộng V2 |

## 8. Nghiệm thu

14 UC có đặc tả chi tiết; 42 UC còn lại ở mức danh mục. Kiểm tra cấu trúc không thay thế kiểm thử chức năng. Rà soát liên kết FR/BR/NFR, ký pháp UML, RB01–RB12 và tính nhất quán tại các bước thiết kế tiếp theo. Không đánh dấu Pass nếu chưa có minh chứng.

## Ghi chú hiệu chỉnh V2

UC29/UC32: tổng bằng 0 dùng phương thức và trạng thái dự kiến `khong_can_thanh_toan`, không gọi MoMo. UC38: Scheduler kích hoạt nội bộ; nếu gateway chưa rõ thì tiếp tục đối soát. UC33/UC52: hàng đã giao đi chỉ hoàn kho sau xác nhận trả hàng. UC36/UC39: ghi nhận khoản thực thu, khoản được chấp nhận và khoản dư; hoàn tiền bất đồng bộ, không mở lại đơn đã hủy. Giữ IC01–IC10; không gọi API ngoài trong transaction khóa tồn kho. CL01–CL03 là phụ thuộc liên phân hệ, không đổi phân công.
