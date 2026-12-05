# PHẠM VI ĐỀ TÀI – LTW01

## 1. Thông tin tài liệu

| Nội dung | Thông tin |
|---|---|
| Mã đề tài | LTW01 |
| Tên đề tài | Website bán sách và văn phòng phẩm cho sinh viên |
| Nhóm thực hiện | 05 |
| Phiên bản thiết kế | V2 |
| Ngày cập nhật | 05/12/2026 |
| Trạng thái | Phạm vi thiết kế đã thống nhất |
| Phiên bản kế thừa | btn7 |
| Framework | Laravel 12 |

## 2. Bối cảnh đề tài

Sinh viên có nhu cầu tìm kiếm và mua giáo trình,
sách tham khảo, tài liệu học tập và văn phòng phẩm
phù hợp với chương trình đào tạo.

Website được xây dựng nhằm hỗ trợ việc tra cứu,
lựa chọn, đặt mua và nhận sản phẩm thuận tiện,
đồng thời giúp cửa hàng quản lý hoạt động bán hàng.

Đồ án kế thừa kiến thức và mã nguồn phù hợp từ
các bài thực hành TH1–TH7 của học phần
Thiết kế và Lập trình web.

Hệ thống chuyển đổi từ PHP thuần sang Laravel,
sử dụng kiến trúc MVC kết hợp Service,
FormRequest, Policy và Eloquent ORM.

## 3. Mục tiêu

### 3.1. Mục tiêu nghiệp vụ

- Hỗ trợ sinh viên tìm kiếm sách theo học phần.
- Cung cấp thông tin sản phẩm rõ ràng.
- Đơn giản hóa quá trình mua và nhận hàng.
- Quản lý mã giảm giá và tồn kho chính xác.
- Hỗ trợ theo dõi trạng thái đơn hàng.
- Hỗ trợ thanh toán tiền mặt và trực tuyến.
- Cho phép khách hàng đã mua đánh giá sản phẩm.
- Hỗ trợ quản trị và thống kê hoạt động bán hàng.

### 3.2. Mục tiêu kỹ thuật

- Áp dụng Laravel MVC.
- Xây dựng CSDL quan hệ bằng MariaDB.
- Hướng tới chuẩn hóa dữ liệu 3NF.
- Bảo đảm tính nhất quán của transaction.
- Kiểm tra dữ liệu và phân quyền phía máy chủ.
- Xây dựng REST JSON API.
- Tích hợp Fetch API.
- Xây dựng giao diện responsive.
- Thực hiện kiểm thử chức năng và bảo mật.
- Triển khai trên máy chủ thật sử dụng HTTPS.

### 3.3. Mục tiêu học tập

- Vận dụng kiến thức từ TH1–TH7.
- Rèn luyện kỹ năng phân tích và thiết kế hệ thống.
- Rèn luyện kỹ năng lập trình với framework.
- Rèn luyện kỹ năng làm việc nhóm bằng Git.
- Rèn luyện kỹ năng kiểm thử và triển khai.
- Hoàn thiện báo cáo, video demo và vấn đáp.

## 4. Đối tượng sử dụng

### 4.1. Guest – Khách chưa đăng nhập

- Xem trang chủ.
- Xem danh sách và chi tiết sản phẩm.
- Tìm kiếm, lọc, sắp xếp và phân trang.
- Xem đánh giá sản phẩm.
- Quản lý giỏ hàng khách bằng session.
- Đăng ký tài khoản.
- Đăng nhập.
- Gửi liên hệ hỗ trợ.

Guest phải đăng nhập trước khi đặt hàng.

### 4.2. Customer – Khách hàng

- Sử dụng các chức năng công khai.
- Quản lý thông tin cá nhân.
- Đổi mật khẩu.
- Quản lý địa chỉ nhận hàng.
- Quản lý giỏ hàng.
- Áp dụng mã giảm giá.
- Đặt hàng.
- Lựa chọn hình thức nhận hàng.
- Lựa chọn phương thức thanh toán.
- Theo dõi đơn hàng của chính mình.
- Hủy đơn khi đáp ứng điều kiện.
- Đánh giá sản phẩm đã mua đủ điều kiện.
- Chỉnh sửa đánh giá của chính mình.
- Gửi liên hệ hỗ trợ.

### 4.3. Admin – Quản trị viên

- Quản lý danh mục.
- Quản lý sản phẩm.
- Quản lý học phần.
- Quản lý mã giảm giá.
- Quản lý khu ký túc xá.
- Quản lý cấu hình giao hàng.
- Quản lý đơn hàng.
- Quản lý trạng thái đơn hàng.
- Quản lý giao dịch và hoàn tiền.
- Điều chỉnh tồn kho có ghi nhận lịch sử.
- Xem dashboard.
- Xem báo cáo doanh thu.
- Xem sản phẩm bán chạy.
- Xem cảnh báo tồn kho.

Admin không sử dụng các chức năng mua hàng,
đánh giá và gửi liên hệ dành cho Customer.

Không triển khai vai trò Staff riêng trong V2.

### 4.4. Hệ thống bên ngoài

#### MoMo Sandbox

- Tiếp nhận yêu cầu thanh toán.
- Cung cấp kết quả giao dịch.
- Gửi thông báo IPN.
- Hỗ trợ truy vấn và đối soát giao dịch.
- Hỗ trợ hoàn tiền theo khả năng API Sandbox.

#### Dịch vụ định tuyến

- Hỗ trợ xác định khoảng cách đường đi.
- Cung cấp dữ liệu phục vụ tính phí giao hàng.

Dự kiến sử dụng OpenRouteService kết hợp
Leaflet và OpenStreetMap.

Khả năng tích hợp, giới hạn sử dụng và điều khoản
dịch vụ cần được xác minh trước khi triển khai.

## 5. Phạm vi chức năng

### PV01. Xác thực và tài khoản

- Đăng ký, đăng nhập, đăng xuất.
- Đổi mật khẩu.
- Cập nhật thông tin cá nhân.
- Quản lý địa chỉ.
- Kiểm tra trạng thái tài khoản.
- Phân quyền và quyền sở hữu dữ liệu.

### PV02. Danh mục và tra cứu sản phẩm

- Trang chủ.
- Danh sách sản phẩm.
- Chi tiết sản phẩm.
- Sản phẩm liên quan cùng danh mục.
- Tìm kiếm tiếng Việt không phân biệt dấu
  và chữ hoa, chữ thường.
- Lọc theo danh mục, học phần và khoảng giá.
- Sắp xếp và phân trang.
- Hiển thị tồn kho và điểm đánh giá.

Mỗi sản phẩm có một ảnh đại diện chính.

### PV03. Học phần

- Quản lý mã và tên học phần.
- Liên kết sách với học phần.
- Quan hệ nhiều-nhiều giữa sản phẩm và học phần.
- Tra cứu sách theo mã học phần.

### PV04. Giỏ hàng

- Giỏ hàng khách bằng session.
- Giỏ hàng Customer lưu trong CSDL.
- Thêm, sửa số lượng và xóa sản phẩm.
- Kiểm tra số lượng tồn kho.
- Hợp nhất giỏ hàng sau đăng nhập.
- Tính lại giá trị giỏ hàng phía máy chủ.

### PV05. Mã giảm giá

- Giảm theo phần trăm.
- Giảm theo số tiền cố định.
- Kiểm tra thời gian hiệu lực.
- Kiểm tra giá trị đơn tối thiểu.
- Kiểm tra giới hạn lượt sử dụng.
- Mỗi mã chỉ được sử dụng một lần
  trên mỗi tài khoản theo quy tắc nghiệp vụ.
- Tối đa hai mã trên một đơn,
  gồm một mã phần trăm và một mã cố định.
- Áp dụng phần trăm trước, cố định sau.
- Không giảm vào phí giao hàng.
- Kiểm tra lại mã trong transaction đặt hàng.
- Hoàn lượt sử dụng khi đủ điều kiện.

### PV06. Đặt hàng và tồn kho

- Kiểm tra thông tin đặt hàng.
- Tính tổng tiền phía máy chủ.
- Tạo đơn hàng có nhiều sản phẩm.
- Lưu thông tin tại thời điểm đặt hàng.
- Trừ tồn kho trong transaction.
- Theo dõi lịch sử đơn hàng.
- Kiểm tra quyền sở hữu đơn hàng.
- Chuyển trạng thái hợp lệ.
- Hủy đơn và hoàn tồn kho theo điều kiện.
- Ghi nhận lịch sử biến động tồn kho.
- Ngăn xử lý trùng nghiệp vụ.

### PV07. Nhận hàng và giao hàng

Ba hình thức nhận hàng:

1. Nhận tại quầy.
2. Giao tại ký túc xá.
3. Giao ngoài ký túc xá.

Nhận tại quầy không tính phí.

Giao tại ký túc xá áp dụng mức phí
được cấu hình theo từng khu.

Giao ngoài ký túc xá tính theo khoảng cách đường đi.

Cấu hình mặc định dự kiến:

| Tham số | Giá trị |
|---|---:|
| Phí cơ bản | 5.000 VND |
| Đơn giá mỗi km | 3.000 VND |
| Phí tối thiểu | 10.000 VND |
| Khoảng cách tối đa | 10.000 mét |

Công thức:

    phi = max(10000, 5000 + 3000 * khoang_cach_km)

Phí được làm tròn theo đơn vị VND.

Khoảng cách và phí phải được xác minh phía máy chủ.

Khi dịch vụ định tuyến không hoạt động,
không tự động gán phí giao hàng bằng 0.

### PV08. Thanh toán

- Thanh toán tiền mặt.
- Thanh toán trực tuyến qua MoMo Sandbox.
- Tạo giao dịch từ thông tin đơn hàng đã lưu.
- Chuyển hướng khách đến cổng thanh toán.
- Tiếp nhận IPN.
- Xác minh chữ ký và số tiền.
- Kiểm tra mã giao dịch.
- Xử lý thông báo trùng lặp an toàn.
- Theo dõi trạng thái thanh toán độc lập.
- Đơn tổng tiền bằng 0 không gọi MoMo; trạng thái `khong_can_thanh_toan`.
- Đơn đã giao đi chỉ hoàn kho sau xác nhận hàng thực tế trả về, đúng một lần.
- Xử lý đơn hết hạn sau thời gian giữ dự kiến 15 phút.
- Xác minh giao dịch trước khi hủy đơn hết hạn.
- Đối soát và hoàn tiền.
- Không mô phỏng kết quả thanh toán thành công
  để thay thế kết quả xác minh từ Sandbox.

### PV09. Đánh giá sản phẩm

- Hiển thị danh sách đánh giá.
- Hiển thị điểm trung bình.
- Hiển thị tổng số lượt đánh giá.
- Chỉ Customer đã mua sản phẩm trong đơn hoàn tất
  mới đủ điều kiện đánh giá.
- Điểm đánh giá là số nguyên từ 1 đến 5.
- Mỗi Customer chỉ có một đánh giá cho mỗi sản phẩm.
- Customer được sửa đánh giá của chính mình.

### PV10. Liên hệ hỗ trợ

- Hiển thị thông tin giới thiệu.
- Hiển thị biểu mẫu liên hệ.
- Kiểm tra dữ liệu liên hệ.
- Lưu nội dung liên hệ vào CSDL.
- Thông báo kết quả gửi.

Chức năng quản trị xử lý liên hệ chưa thuộc
phạm vi đã xác nhận của V2.

### PV11. Quản trị

- CRUD danh mục.
- CRUD sản phẩm.
- CRUD học phần.
- CRUD mã giảm giá.
- Quản lý ảnh sản phẩm.
- Quản lý liên kết sản phẩm và học phần.
- Quản lý khu ký túc xá.
- Cấu hình phí giao hàng.
- Quản lý đơn hàng.
- Quản lý giao dịch và hoàn tiền.
- Điều chỉnh tồn kho.
- Kiểm tra ràng buộc dữ liệu khi cập nhật và xóa.

### PV12. Dashboard và thống kê

- Thống kê doanh thu.
- Thống kê số lượng đơn hàng.
- Cảnh báo tồn kho thấp.
- Thống kê doanh thu theo ngày và tháng.
- Lọc báo cáo theo khoảng thời gian.
- Thống kê sản phẩm bán chạy.
- Hiển thị biểu đồ bằng Chart.js.

Doanh thu được ghi nhận theo thời điểm đơn hoàn tất
và điều kiện thanh toán hợp lệ.

Doanh thu sử dụng tổng tiền đơn sau giảm giá,
bao gồm phí giao hàng.

Ngưỡng cảnh báo tồn kho mặc định là 5 sản phẩm.

### PV13. REST API và Fetch API

- API danh sách sản phẩm.
- API chi tiết sản phẩm.
- API giỏ hàng.
- API áp dụng và gỡ mã giảm giá.
- API đánh giá.
- API tính phí giao hàng.
- API thống kê quản trị.

Các thao tác thay đổi dữ liệu phải được xác thực,
phân quyền và bảo vệ phù hợp với cơ chế xác thực.

Tối thiểu hai chức năng sử dụng Fetch JSON
không tải lại trang.

Chức năng cốt lõi vẫn phải hoạt động
khi JavaScript bị tắt.

## 6. Ngoài phạm vi đề tài

| Mã | Chức năng không triển khai |
|---|---|
| OS01 | Ứng dụng di động riêng |
| OS02 | Chatbot |
| OS03 | Quản lý nhiều chi nhánh |
| OS04 | Chương trình tích điểm thành viên |
| OS05 | Gợi ý sản phẩm thường mua cùng |
| OS06 | Xuất hóa đơn PDF |
| OS07 | Vai trò Staff riêng |
| OS08 | Bộ sưu tập nhiều ảnh cho một sản phẩm |
| OS09 | Chức năng mua ngay riêng biệt |

Không mở rộng các chức năng trên nếu chưa có
sự thống nhất của nhóm.

## 7. Phạm vi dữ liệu

Thiết kế dự kiến gồm 21 bảng nghiệp vụ,
không tính các bảng kỹ thuật của Laravel.

Dữ liệu bao gồm:

- Tài khoản và địa chỉ.
- Danh mục, sản phẩm và học phần.
- Giỏ hàng.
- Mã giảm giá và lịch sử sử dụng.
- Đơn hàng và chi tiết đơn.
- Lịch sử trạng thái.
- Biến động tồn kho.
- Khu ký túc xá và cấu hình giao hàng.
- Giao dịch thanh toán và hoàn tiền.
- Đánh giá và liên hệ.

Dữ liệu mẫu dự kiến:

| Đối tượng | Số lượng |
|---|---:|
| Danh mục | 5 |
| Sản phẩm | 45 |
| Giáo trình | 20 |
| Sách tham khảo | 10 |
| Văn phòng phẩm | 15 |
| Học phần | 10 |
| Liên kết sản phẩm - học phần | 30 |
| Admin | 1 |
| Customer | 5 |
| Địa chỉ | 10 |
| Khu ký túc xá | 3 |
| Cấu hình giao hàng | 1 |
| Mã giảm giá | 6 |
| Đơn hàng | 20 |
| Đánh giá | 15 |
| Liên hệ | 5 |

Ba nhóm sản phẩm là thành phần của tổng 45 sản phẩm,
không phải số lượng cộng thêm.

Dữ liệu mẫu phải hợp lệ theo quy tắc nghiệp vụ.
Không tạo giao dịch MoMo thành công giả để chứng minh
khả năng tích hợp thanh toán.

## 8. Phạm vi công nghệ

| Thành phần | Công nghệ |
|---|---|
| Backend | Laravel 12, PHP 8.2+ |
| Database | MariaDB |
| ORM | Eloquent |
| Frontend | Blade, Bootstrap 5 |
| Icons | Bootstrap Icons |
| Font | Be Vietnam Pro |
| JavaScript | Fetch API |
| Build | Vite |
| Biểu đồ | Chart.js |
| Thanh toán | MoMo Sandbox |
| Bản đồ | Leaflet, OpenStreetMap |
| Định tuyến dự kiến | OpenRouteService |
| Kiểm thử | PHPUnit, Laravel Testing |
| Quản lý mã nguồn | Git, GitHub |

## 9. Phạm vi yêu cầu và thiết kế

| Thành phần | Số lượng đã thống nhất |
|---|---:|
| Functional Requirements | 96 |
| Non-functional Requirements | 60 |
| Business Rules | 106 |
| Use Cases | 56 |
| Trang trong Sitemap | 48 |
| Wireframe | 25 |
| Bảng nghiệp vụ | 21 |
| Integration Contracts | 10 |
| Nhiệm vụ cá nhân | 80 |
| Nhiệm vụ chung | 16 |

Các mã PV01–PV13 chỉ dùng để phân nhóm phạm vi
trong tài liệu này.

Không thay thế hoặc đánh số lại FR, NFR, BR và UC.

## 10. Phân công tổng quát

| Thành viên | Phạm vi phụ trách |
|---|---|
| Lũy | Điều phối kỹ thuật, tra cứu sản phẩm, API sản phẩm, MoMo và hoàn tiền |
| Linh | Giỏ hàng, mã giảm giá, đặt hàng, tồn kho và thanh toán tiền mặt |
| Trâm | Auth, tài khoản, chi tiết sản phẩm, đánh giá, liên hệ và giao hàng |
| Sang | Quản trị, CRUD, dashboard, thống kê, bảo mật và triển khai |

Các phân hệ có liên quan phải sử dụng
Integration Contracts đã thống nhất.

Chi tiết phân công được mô tả trong
06-task-assignment.md.

## 11. Ràng buộc dự án

- Giữ nguyên repository nhóm 05.
- Giữ nguyên tag btn4, btn5, btn6 và btn7.
- Bảo toàn lịch sử Git của thành viên.
- Sử dụng PHP framework Laravel.
- Không chỉnh sửa trực tiếp main.
- Review trước khi hợp nhất.
- Không commit thông tin bí mật.
- Triển khai website trên máy chủ thật có HTTPS.
- Không sử dụng localhost hoặc tunnel
  thay thế website triển khai chính thức.
- Bảo đảm có đóng góp cá nhân của từng thành viên.
- Hoàn thành báo cáo, video và minh chứng kiểm thử.
- Thực hiện theo lịch của giảng viên.

## 12. Giả định và vấn đề cần xác minh

| Mã | Nội dung | Trạng thái |
|---|---|---|
| AS01 | Tọa độ cửa hàng | Chưa xác định |
| AS02 | Thông tin các khu ký túc xá | Chờ cấu hình |
| AS03 | Tài khoản và khóa MoMo Sandbox | Chờ xác minh |
| AS04 | Khả năng API truy vấn và hoàn tiền MoMo | Chờ kiểm tra |
| AS05 | Giới hạn và điều khoản dịch vụ định tuyến | Chờ xác minh |
| AS06 | Hosting hỗ trợ Laravel, HTTPS, cron và queue | Chờ lựa chọn |
| AS07 | Ngày nộp chính thức | Chờ xác nhận |
| AS08 | Tương thích Node.js và Vite khi build | Kiểm tra ở bước 5.9 |
| AS09 | Tìm kiếm tiếng Việt không dấu trên MariaDB | Chờ kiểm thử |
| AS10 | Tính nhất quán và chuẩn hóa CSDL | Chờ hoàn thiện ràng buộc |

Không xem các giả định trên là kết quả
đã được kiểm thử hoặc xác minh.

## 13. Sản phẩm bàn giao

| Mã | Sản phẩm |
|---|---|
| BG01 | Repository GitHub công khai |
| BG02 | Mã nguồn Laravel |
| BG03 | Migration và Seeder |
| BG04 | Website triển khai HTTPS |
| BG05 | Tài liệu phân tích và thiết kế |
| BG06 | Tài liệu hướng dẫn cài đặt và sử dụng |
| BG07 | REST API và api.http |
| BG08 | Bộ kiểm thử và minh chứng |
| BG09 | Báo cáo đồ án PDF |
| BG10 | Video YouTube công khai hoặc không công khai |
| BG11 | Bảng đóng góp có xác nhận và ảnh chữ ký |
| BG12 | Demo và vấn đáp |

Video YouTube ở chế độ không công khai phải
cho phép truy cập bằng liên kết (Unlisted),
không sử dụng chế độ Private.

## 14. Tiêu chí hoàn thành phạm vi

- Đáp ứng các yêu cầu chung của giảng viên.
- Đáp ứng các yêu cầu riêng của LTW01.
- Hoàn thành cả P1 và P2 trong phạm vi V2; ưu tiên P1 trước, không trì hoãn phụ thuộc bắt buộc.
- Tuân thủ NFR và BR tương ứng.
- Kiểm thử chức năng và bảo mật.
- Kiểm thử transaction và xử lý đồng thời.
- Có ít nhất 30 sản phẩm mẫu thực tế.
- Giao diện responsive tại 360px, không cuộn ngang toàn trang.
- Không có lỗi W3C HTML Validator.
- Lighthouse Accessibility tối thiểu 90
  trên ba trang chính.
- Tối thiểu hai chức năng Fetch JSON.
- Có REST API và tài liệu kiểm thử API.
- Website hoạt động trên HTTPS.
- Có báo cáo, video và minh chứng đóng góp.

Chỉ xác nhận hoàn thành khi có kết quả
kiểm thử và minh chứng thực tế.

## 15. Kiểm soát thay đổi phạm vi

Mọi đề xuất thay đổi phải:

1. Mô tả nội dung và lý do thay đổi.
2. Xác định FR, NFR, BR và UC bị ảnh hưởng.
3. Đánh giá ảnh hưởng đến CSDL và kiến trúc.
4. Đánh giá ảnh hưởng đến công việc thành viên.
5. Thống nhất trước khi triển khai.
6. Cập nhật tài liệu và lịch sử Git.

Không tự ý mở rộng hoặc thu hẹp phạm vi V2.

---

Tài liệu thuộc đồ án LTW01 – Nhóm 05.
Phiên bản thiết kế V2.