# ĐỒ ÁN CUỐI KỲ – LTW01

## Website bán sách và văn phòng phẩm cho sinh viên

## 1. Thông tin đồ án

| Nội dung | Thông tin |
|---|---|
| Mã đề tài | LTW01 |
| Nhóm | 05 |
| Học phần | Thiết kế và Lập trình web |
| Học kỳ | 1, năm học 2026–2027 |
| Trường | Trường Đại học Sư phạm – Đại học Đà Nẵng |
| Phiên bản kế thừa | btn7 |
| Framework | Laravel 12 |
| Phiên bản Laravel đã kiểm tra | 12.74.0 |
| Cơ sở dữ liệu nghiệp vụ | MariaDB |
| Phiên bản tài liệu thiết kế | V2 |
| Trạng thái | Đang phát triển nền tảng chung |

## 2. Giới thiệu và mục tiêu

Xây dựng website bán sách, giáo trình, tài liệu tham khảo
và văn phòng phẩm phục vụ sinh viên.

Đồ án kế thừa kết quả các bài thực hành TH1–TH7,
chuyển đổi từ PHP thuần sang Laravel MVC, tổ chức
mã nguồn theo hướng dễ bảo trì, bảo mật và mở rộng.

Mục tiêu:

- Đáp ứng yêu cầu chung và yêu cầu riêng của đề tài LTW01.
- Hỗ trợ sinh viên tìm kiếm sách theo danh mục và học phần.
- Quản lý giỏ hàng, đặt hàng, thanh toán và giao hàng.
- Kiểm soát tồn kho và mã giảm giá bằng transaction.
- Hỗ trợ đánh giá sản phẩm từ khách hàng đã mua.
- Cung cấp công cụ quản trị và thống kê doanh thu.
- Triển khai website trên máy chủ thật sử dụng HTTPS.

## 3. Phạm vi đề tài

### 3.1. Phạm vi triển khai

- Danh mục sách và văn phòng phẩm.
- Tìm kiếm tiếng Việt không phân biệt dấu và hoa thường.
- Bộ lọc, sắp xếp và phân trang.
- Quản lý học phần và sách theo quan hệ nhiều-nhiều.
- Đăng ký, đăng nhập và quản lý tài khoản.
- Giỏ hàng khách và giỏ hàng thành viên.
- Mã giảm giá phần trăm và số tiền cố định.
- Đặt hàng và quản lý vòng đời đơn hàng.
- Nhận hàng tại quầy, giao tại KTX và ngoài KTX.
- Thanh toán tiền mặt và MoMo Sandbox.
- Đối soát giao dịch và hoàn tiền.
- Đánh giá sản phẩm và liên hệ hỗ trợ.
- Quản trị dữ liệu, tồn kho và thống kê.
- REST JSON API và Fetch API.

### 3.2. Ngoài phạm vi

- Ứng dụng di động riêng.
- Chatbot.
- Quản lý nhiều chi nhánh.
- Chương trình tích điểm thành viên.
- Gợi ý sản phẩm thường mua cùng.
- Xuất hóa đơn PDF.
- Vai trò Staff riêng.
- Nhiều ảnh cho một sản phẩm.
- Chức năng mua ngay riêng biệt.

## 4. Đối tượng sử dụng

| Vai trò | Quyền hạn chính |
|---|---|
| Guest | Xem, tìm kiếm sản phẩm, giỏ hàng khách, đăng ký, đăng nhập và liên hệ |
| Customer | Quản lý tài khoản, giỏ hàng, đặt hàng, thanh toán, theo dõi đơn và đánh giá |
| Admin | Quản trị sản phẩm, danh mục, học phần, mã giảm giá, đơn hàng, giao hàng, giao dịch và thống kê |

Phân quyền và quyền sở hữu dữ liệu phải được kiểm tra
ở phía máy chủ. Admin không thực hiện mua hàng, đánh giá hoặc gửi liên hệ trong vai trò Admin.

## 5. Chức năng và quy tắc nghiệp vụ chính

### 5.1. Sản phẩm

- Mỗi sản phẩm thuộc một danh mục.
- Một sách có thể liên kết với nhiều học phần.
- Một học phần có thể liên kết với nhiều sách.
- Sản phẩm hết hàng không được đặt mua.
- Hiển thị điểm đánh giá trung bình và số lượt đánh giá.

### 5.2. Giỏ hàng và mã giảm giá

- Hỗ trợ giỏ hàng khách bằng session.
- Hợp nhất giỏ hàng khi khách đăng nhập.
- Mỗi đơn được áp dụng tối đa hai mã giảm giá:
  một mã phần trăm và một mã cố định.
- Áp dụng giảm phần trăm trước, giảm cố định sau; không giảm vào phí giao hàng.
- Kiểm tra lại giá, tồn kho, điều kiện và lượt sử dụng mã
  trong transaction đặt hàng.
- Không tin tưởng tổng tiền do trình duyệt gửi lên.

### 5.3. Đặt hàng

Các trạng thái đơn hàng:

- cho_xac_nhan
- dang_chuan_bi
- san_sang
- dang_giao
- hoan_tat
- da_huy

Chỉ cho phép chuyển trạng thái hợp lệ theo nghiệp vụ.

Việc tạo đơn, lưu chi tiết, trừ tồn kho và ghi nhận
mã giảm giá phải được thực hiện nhất quán.

Không hoàn tồn kho nhiều lần cho cùng một nghiệp vụ. Đơn đã giao đi chỉ hoàn kho sau khi xác nhận hàng thực tế trả về.

### 5.4. Nhận hàng và giao hàng

| Hình thức | Cách tính phí |
|---|---|
| Nhận tại quầy | 0 đồng |
| Giao tại KTX | Theo cấu hình từng khu |
| Giao ngoài KTX | Theo khoảng cách đường đi |

Cấu hình dự kiến cho giao ngoài KTX:

- Phí cơ bản: 5.000 đồng.
- Đơn giá: 3.000 đồng/km.
- Phí tối thiểu: 10.000 đồng.
- Khoảng cách tối đa: 10 km.

Công thức:

Phi giao hang = max(10000, 5000 + 3000 * khoang_cach_km)

Khoảng cách và phí phải được xác minh ở phía máy chủ.
Thông tin giao hàng được lưu tại thời điểm đặt hàng.

### 5.5. Thanh toán

- Thanh toán tiền mặt.
- Thanh toán trực tuyến qua MoMo Sandbox.
- Đơn tổng tiền bằng 0 không gọi MoMo; trạng thái `khong_can_thanh_toan`.
- Trạng thái thanh toán độc lập với trạng thái đơn hàng.
- Xác minh chữ ký, số tiền và mã giao dịch.
- Không xem URL return là bằng chứng thanh toán thành công.
- Xử lý IPN có tính idempotent.
- Đơn chờ thanh toán có thời hạn dự kiến 15 phút.
- Xác minh trạng thái giao dịch trước khi hủy đơn hết hạn.
- Hoàn tiền và đối soát theo kết quả từ cổng thanh toán.

### 5.6. Đánh giá

- Chỉ Customer có đơn hàng hoàn tất chứa sản phẩm
  mới đủ điều kiện đánh giá.
- Điểm đánh giá từ 1 đến 5 sao.
- Mỗi khách hàng chỉ có một đánh giá cho mỗi sản phẩm.
- Khách hàng được chỉnh sửa đánh giá của chính mình.

### 5.7. Quản trị và thống kê

- CRUD danh mục, sản phẩm, học phần và mã giảm giá.
- Quản lý khu KTX và cấu hình phí giao hàng.
- Quản lý đơn hàng và giao dịch.
- Thống kê doanh thu theo ngày, tháng và khoảng thời gian.
- Thống kê sản phẩm bán chạy.
- Cảnh báo sản phẩm có tồn kho không vượt ngưỡng mặc định 5.
- Ghi nhận doanh thu theo thời điểm đơn hoàn tất,
  với điều kiện đã thanh toán hợp lệ hoặc không cần thanh toán; tổng tiền sau giảm bao gồm phí giao hàng, không đếm trùng giao dịch.
- Hiển thị thời gian theo múi giờ Việt Nam.

## 6. Công nghệ sử dụng

| Thành phần | Công nghệ |
|---|---|
| Backend | PHP 8.2+, Laravel 12 |
| Kiến trúc | MVC, Service, FormRequest, Policy |
| ORM | Eloquent |
| Database | MariaDB, InnoDB, utf8mb4 |
| Frontend | Blade, HTML5, CSS3, Bootstrap 5 |
| Icons | Bootstrap Icons |
| Font chữ | Be Vietnam Pro |
| JavaScript | Fetch API |
| Build | Vite |
| Biểu đồ | Chart.js |
| Thanh toán | MoMo Sandbox |
| Bản đồ và định tuyến dự kiến | Leaflet, OpenStreetMap, OpenRouteService |
| Kiểm thử | PHPUnit, Laravel Testing |
| Quản lý thư viện | Composer, npm |
| Quản lý mã nguồn | Git, GitHub |

Bootstrap, Chart.js, dịch vụ định tuyến và MoMo là
các thành phần dự kiến tích hợp, chưa được xác nhận
hoạt động tại thời điểm cập nhật tài liệu V2.

## 7. Kiến trúc hệ thống

Luồng xử lý chính:

Request -> Route -> Middleware -> FormRequest (nếu áp dụng)
-> Controller action -> Service -> Model -> Database

Policy được áp dụng tại điểm kiểm tra quyền phù hợp.

Nguyên tắc:

- Controller điều phối yêu cầu.
- FormRequest kiểm tra dữ liệu đầu vào.
- Policy và Middleware kiểm tra quyền.
- Service xử lý nghiệp vụ.
- Model quản lý dữ liệu và quan hệ.
- Resource chuẩn hóa phản hồi API.
- Blade hiển thị giao diện, không truy vấn CSDL trực tiếp.
- Enum quản lý trạng thái nghiệp vụ.

### Cấu trúc mã nguồn định hướng

    app/
        Enums/
        Exceptions/
        Http/
            Controllers/
                Admin/
                Api/
                Auth/
            Middleware/
            Requests/
            Resources/
        Models/
        Policies/
        Services/
        Jobs/
        Console/
        Providers/
    config/
    database/
        migrations/
        seeders/
        factories/
    resources/
        views/
        css/
        js/
    routes/
    storage/
    public/
    tests/
        Unit/
        Feature/
        Integration/
    docs/
    legacy/
    thanhvien/

Cấu trúc trên là định hướng triển khai V2,
không phải toàn bộ thư mục đã được tạo.

## 8. Thiết kế cơ sở dữ liệu

Tên CSDL dự kiến:

    ltw01_student_bookstore

Thiết kế gồm 21 bảng nghiệp vụ,
không tính các bảng kỹ thuật của Laravel.

| STT | Bảng | Chức năng |
|---:|---|---|
| 1 | users | Tài khoản |
| 2 | dia_chi | Địa chỉ khách hàng |
| 3 | danh_muc | Danh mục sản phẩm |
| 4 | san_pham | Sản phẩm |
| 5 | hoc_phan | Học phần |
| 6 | san_pham_hoc_phan | Liên kết sản phẩm và học phần |
| 7 | gio_hang | Giỏ hàng |
| 8 | chi_tiet_gio_hang | Chi tiết giỏ hàng |
| 9 | ma_giam_gia | Mã giảm giá |
| 10 | su_dung_ma | Lượt sử dụng mã |
| 11 | don_hang_ma_giam_gia | Mã áp dụng cho đơn |
| 12 | don_hang | Đơn hàng |
| 13 | chi_tiet_don | Chi tiết đơn hàng |
| 14 | lich_su_trang_thai_don | Lịch sử trạng thái |
| 15 | bien_dong_ton_kho | Nhật ký tồn kho |
| 16 | khu_ky_tuc_xa | Khu ký túc xá |
| 17 | cau_hinh_giao_hang | Cấu hình giao hàng |
| 18 | giao_dich_thanh_toan | Giao dịch thanh toán |
| 19 | hoan_tien | Hoàn tiền |
| 20 | danh_gia | Đánh giá |
| 21 | lien_he | Liên hệ |

Nguyên tắc thiết kế:

- Hướng tới chuẩn hóa 3NF.
- Sử dụng PK, FK, UNIQUE, CHECK và index phù hợp.
- Quản lý tiền theo đơn vị VND.
- Sử dụng transaction cho nghiệp vụ quan trọng.
- Lưu dữ liệu lịch sử cần thiết tại thời điểm giao dịch.
- Lưu thời gian theo UTC, hiển thị theo giờ Việt Nam.
- Xây dựng migration và seeder có thể tái lập.

Các ràng buộc chi tiết sẽ được kiểm tra và hoàn thiện
trong giai đoạn xây dựng CSDL.

## 9. Thành viên và phân công V2

| Thành viên | MSSV | GitHub | Phân hệ phụ trách | Đóng góp dự kiến |
|---|---|---|---|---|
| Thới Đinh Thị Thanh Lũy (Nhóm trưởng) | 3120224092 | Thluy1402 | Điều phối kỹ thuật, trang chủ, danh sách sản phẩm, tìm kiếm, lọc, REST API sản phẩm, MoMo, đối soát và hoàn tiền | 25% |
| Nguyễn Võ Khánh Linh | 3120224086 | linnvk2006 | Giỏ hàng, mã giảm giá, đặt hàng, transaction, tồn kho, lịch sử đơn, hủy đơn, thanh toán tiền mặt và API giỏ hàng | 25% |
| Đoàn Thùy Thảo Trâm | 3120224149 | thaotramm | Auth, tài khoản, địa chỉ, chi tiết sản phẩm, sản phẩm liên quan, đánh giá, liên hệ, thông tin nhận hàng và tính phí giao hàng | 25% |
| Trần Xuân Sang | 3120224122 | SGTr1108 | Admin CRUD, quản trị đơn hàng, cấu hình giao hàng, quản lý giao dịch, dashboard, thống kê, bảo mật và triển khai | 25% |

### Phân bổ yêu cầu chức năng

| Thành viên | Mã FR phụ trách | Số lượng |
|---|---|---:|
| Lũy | FR07–FR16, FR56–FR65, FR89–FR90, FR94 | 23 |
| Linh | FR24–FR41, FR47–FR55, FR91, FR95 | 29 |
| Trâm | FR01–FR06, FR17–FR23, FR42–FR46, FR92, FR96 | 20 |
| Sang | FR66–FR88, FR93 | 24 |
| Tổng cộng | FR01–FR96 | 96 |

Mỗi thành viên có 20 nhiệm vụ cá nhân theo kế hoạch V2.

Tỷ lệ đóng góp chính thức được xác định theo kết quả
thực tế, lịch sử Git và sự thống nhất có xác nhận
của các thành viên.

## 10. Trách nhiệm chung

- Thống nhất phân tích và thiết kế.
- Xây dựng nền tảng Laravel dùng chung.
- Thống nhất migration, model, enum và seeder.
- Thống nhất giao diện và hợp đồng tích hợp.
- Kiểm tra validation, phân quyền và bảo mật.
- Kiểm thử chức năng, tích hợp và hồi quy.
- Kiểm tra responsive, W3C và Lighthouse.
- Review Pull Request của thành viên.
- Hoàn thiện báo cáo, video, triển khai và vấn đáp.

## 11. Quy trình làm việc với Git

Repository:

https://github.com/SGTr1108/ltweb-doan-nhom05

### Quy ước nhánh

| Nhánh | Mục đích |
|---|---|
| main | Phiên bản đã tích hợp |
| feature/laravel | Lịch sử chuyển đổi framework |
| docs/ltw01-v2 | Cập nhật tài liệu V2 |
| feature/foundation | Xây dựng nền tảng chung |
| feature/* | Phát triển chức năng |
| fix/* | Sửa lỗi |

### Nguyên tắc

- Giữ nguyên các tag btn4, btn5, btn6 và btn7.
- Không chỉnh sửa trực tiếp main.
- Mỗi thành viên commit bằng tài khoản cá nhân.
- Commit rõ nội dung và phạm vi thay đổi.
- Tạo Pull Request và review trước khi merge.
- Không force push hoặc xóa nhánh của thành viên.
- Giữ lại các nhánh phục vụ đánh giá.
- Đồng bộ nền tảng chung trước khi phát triển chức năng.

### Kế thừa mã nguồn hiện có

Bảo toàn các nhánh:

- feature/quan-tri-sang
- feature/auth-review-tram
- linh-tv-nhat-ky

Mã nguồn hiện có được rà soát và tái sử dụng có chọn lọc
theo thiết kế V2.

Không hợp nhất trực tiếp khi chưa xử lý khác biệt CSDL,
kiến trúc, phân quyền, CSRF và hợp đồng tích hợp.

## 12. Lộ trình triển khai

| Giai đoạn | Nội dung | Trạng thái |
|---|---|---|
| 1 | Rà soát TH1–TH7 | Hoàn thành |
| 2 | Xác định đề tài và README V1 | Hoàn thành |
| 3 | Chuyển đổi Laravel | Hoàn thành |
| 4 | Phân tích và thiết kế V2 | Hoàn thành phạm vi thiết kế |
| 5 | Xây dựng nền tảng chung | Đang thực hiện |
| 6 | Phát triển chức năng cá nhân | Chờ nền tảng |
| 7 | Tích hợp hệ thống | Chưa hoàn thành |
| 8 | Kiểm thử và sửa lỗi | Chưa hoàn thành |
| 9 | Triển khai HTTPS | Chưa hoàn thành |
| 10 | Báo cáo, video và vấn đáp | Chưa hoàn thành |

### Thứ tự ưu tiên

- P0: Nền tảng, CSDL, bảo mật và hợp đồng tích hợp.
- P1: Chức năng nghiệp vụ cốt lõi.
- P2: Hoàn thiện tích hợp và chức năng nâng cao.
- P3: Kiểm thử tổng thể, triển khai và bàn giao.

Mức ưu tiên không làm thay đổi các yêu cầu bắt buộc
của đề tài.

## 13. Yêu cầu môi trường

- PHP 8.2 trở lên, tương thích Laravel 12.
- Composer 2.
- Git.
- MariaDB.
- Node.js tương thích Vite 7.
- npm.
- Trình duyệt web hiện đại.

PHP extensions cần thiết:

PDO, PDO SQLite, PDO MySQL, OpenSSL, Mbstring,
Ctype, DOM, XML, Fileinfo, Tokenizer, cURL và Zip.

### Môi trường đã kiểm tra

| Thành phần | Phiên bản |
|---|---|
| PHP | 8.2.12 |
| Composer | 2.11.2 |
| Laravel | 12.74.0 |
| MariaDB Server | 10.4.32 |
| Node.js | 26.13.1 |
| npm | 11.20.0 |

Khả năng build Frontend thực tế sẽ được xác nhận
ở bước 5.9.

## 14. Hướng dẫn cài đặt

### 14.1. Clone repository

```bash
git clone https://github.com/SGTr1108/ltweb-doan-nhom05.git
cd ltweb-doan-nhom05
git switch main
```

### 14.2. Cài thư viện PHP

```bash
composer install
```

### 14.3. Tạo cấu hình môi trường

Windows PowerShell:

```powershell
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
}
```

Linux/macOS:

```bash
test -f .env || cp .env.example .env
```

### 14.4. Tạo APP_KEY

Chỉ thực hiện đối với môi trường mới chưa có APP_KEY:

```bash
php artisan key:generate
```

### 14.5. Kiểm tra bộ khung Laravel hiện tại

Trong giai đoạn chưa hoàn thành nền tảng nghiệp vụ,
có thể sử dụng SQLite để kiểm tra bộ khung.

Cấu hình .env:

```dotenv
DB_CONNECTION=sqlite
```

Windows PowerShell:

```powershell
if (-not (Test-Path database/database.sqlite)) {
    New-Item -ItemType File -Path database/database.sqlite
}
```

Linux/macOS:

```bash
touch database/database.sqlite
```

```bash
php artisan migrate
php artisan test
```

### 14.6. CSDL MariaDB nghiệp vụ

Thực hiện sau khi nền tảng migration và seeder
được xây dựng và kiểm thử.

Cấu hình dự kiến:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ltw01_student_bookstore
DB_USERNAME=YOUR_DB_USERNAME
DB_PASSWORD=YOUR_DB_PASSWORD
```

Không sử dụng thông tin đăng nhập mẫu làm mật khẩu thật.

Không chạy migrate:fresh trên CSDL chứa dữ liệu
cần bảo toàn.

### 14.7. Frontend

Thực hiện sau khi cấu hình Frontend dùng chung
được hoàn thành ở bước 5.9.

```bash
npm ci
npm run build
```

npm ci chỉ sử dụng khi package-lock.json đã tồn tại
và được đồng bộ với package.json.

### 14.8. Khởi động website

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

- Trang chủ: http://127.0.0.1:8000
- Health Check: http://127.0.0.1:8000/up

Dừng máy chủ bằng Ctrl+C.

## 15. Tài khoản kiểm thử

Dự kiến cung cấp:

| Vai trò | Số lượng dự kiến | Trạng thái |
|---|---:|---|
| Admin | 1 | Chờ Seeder |
| Customer | 5 | Chờ Seeder |

Thông tin tài khoản demo sẽ được cập nhật sau khi
Seeder được xây dựng và kiểm thử.

Không sử dụng tài khoản demo cho dữ liệu thật.

## 16. Bảng chức năng và URL dự kiến

| Chức năng | URL | Quyền |
|---|---|---|
| Trang chủ | / | Công khai |
| Danh sách sản phẩm | /san-pham | Công khai |
| Chi tiết sản phẩm | /san-pham/:slug | Công khai |
| Giỏ hàng | /gio-hang | Guest, Customer |
| Đăng nhập | /dang-nhap | Guest |
| Đăng ký | /dang-ky | Guest |
| Liên hệ | /lien-he | Công khai |
| Đặt hàng | /dat-hang | Customer |
| Đơn hàng | /don-hang | Customer |
| Tài khoản | /tai-khoan | Customer |
| Quản trị | /admin | Admin |
| API sản phẩm | /api/v1/san-pham | Công khai |
| API giỏ hàng | /api/v1/gio-hang | Theo nghiệp vụ |
| API đánh giá | /api/v1/san-pham/:id/danh-gia | Theo phương thức |
| API phí giao hàng | /api/v1/giao-hang/tinh-phi | Customer |
| API thống kê | /api/v1/admin/thong-ke | Admin |
| MoMo IPN | /thanh-toan/momo/ipn | Xác minh chữ ký |
| MoMo Return | /thanh-toan/momo/return | Theo nghiệp vụ |

Đây là bảng URL định hướng V2, chưa phải danh sách
route đã triển khai.

## 17. Danh mục tài liệu thiết kế

Các tài liệu sau được xây dựng trong bước 5.2.

### Phân tích

- docs/analysis/01-project-scope.md
- docs/analysis/02-functional-requirements.md
- docs/analysis/03-non-functional-requirements.md
- docs/analysis/04-business-rules.md
- docs/analysis/05-use-cases.md
- docs/analysis/06-task-assignment.md

### Thiết kế

- docs/design/01-sitemap.md
- docs/design/02-wireframes.md
- docs/design/03-erd.md
- docs/design/04-database-schema.md
- docs/design/05-architecture.md
- docs/design/06-integration-contracts.md

### Kiểm thử

- docs/testing/01-environment-check.md
- docs/testing/02-test-plan.md
- docs/testing/03-branch-review.md

### API và triển khai

- docs/api/api-specification.md
- docs/deployment/deployment-plan.md

### Tài liệu kế thừa

- [MiniPOS tại mốc TH7](docs/archive/minipos-btn7.md)
- Mã nguồn PHP thuần tại thư mục legacy/
- Phiên bản gốc tại tag btn7

## 18. Kiểm thử và tiêu chí nghiệm thu

### Kết quả kiểm tra nền tảng

| Nội dung | Kết quả |
|---|---|
| Git và repository | Pass |
| Composer Platform Requirements | Pass |
| Laravel mặc định | Hoạt động |
| Migration mặc định SQLite | 3/3 |
| Bộ kiểm thử Laravel mặc định | 2/2 Pass |
| HTTP trang chủ | 200 |
| HTTP Health Check | 200 |
| Kết nối MariaDB Server | Pass |
| Frontend Build | Chưa thực hiện |
| Laravel kết nối MariaDB nghiệp vụ | Chưa thực hiện |
| Kiểm thử nghiệp vụ LTW01 | Chưa hoàn thành |

### Tiêu chí nghiệm thu

- Đáp ứng yêu cầu chức năng và quy tắc nghiệp vụ.
- Responsive tại chiều rộng 360px.
- Không cuộn ngang toàn trang tại 360px.
- W3C HTML Validator không có lỗi.
- Lighthouse Accessibility đạt tối thiểu 90
  trên ba trang chính.
- Tối thiểu hai chức năng Fetch JSON không tải lại trang.
- Chức năng cốt lõi hoạt động khi tắt JavaScript.
- Kiểm thử phân quyền, CSRF, XSS và SQL Injection.
- Kiểm thử transaction và xử lý đồng thời.
- Kiểm thử thanh toán và hoàn tiền.
- Có ít nhất 30 sản phẩm mẫu thực tế.
- Có minh chứng kiểm thử và triển khai.

Kết quả nghiệm thu chỉ được ghi Pass khi có kiểm thử
và minh chứng thực tế.

## 19. Bảo mật hệ thống

- Không commit .env, APP_KEY hoặc khóa bí mật.
- Không commit vendor/, node_modules/ hoặc dữ liệu local.
- Commit các tệp khóa thư viện cần thiết.
- Kiểm tra dữ liệu ở phía máy chủ.
- Sử dụng Eloquent hoặc truy vấn có tham số.
- Escape dữ liệu khi hiển thị bằng Blade.
- Bảo vệ CSRF cho form và API sử dụng session.
- Không miễn CSRF toàn bộ api/*.
- Xác minh chữ ký đối với IPN MoMo.
- Hash mật khẩu và tái tạo session khi đăng nhập.
- Giới hạn số lần đăng nhập sai.
- Kiểm tra vai trò và quyền sở hữu tài nguyên.
- Kiểm tra định dạng, kích thước và tên tệp tải lên.
- Cấu hình HttpOnly, SameSite và Secure phù hợp.
- Áp dụng security headers và CSP phù hợp.
- Sử dụng tài khoản CSDL với quyền tối thiểu.
- Chỉ sử dụng public/ làm Document Root.
- Không công khai thư mục legacy/.
- Thiết lập APP_DEBUG=false trên production.

## 20. Triển khai, báo cáo và video

| Sản phẩm bàn giao | Trạng thái |
|---|---|
| Repository GitHub | Đã có |
| Website HTTPS | Chưa triển khai |
| Dữ liệu demo | Chờ Seeder |
| Báo cáo PDF | Chưa hoàn thành |
| Video YouTube | Chưa thực hiện |
| Minh chứng kiểm thử | Đang xây dựng |
| Bảng đóng góp có xác nhận | Chờ tổng kết |
| Demo và vấn đáp | Chưa thực hiện |

Báo cáo cuối kỳ cần ghi rõ URL repository,
commit cuối cùng, URL triển khai, video YouTube,
tỷ lệ đóng góp thực tế và nội dung sử dụng AI.

---

Đồ án LTW01 – Nhóm 05
Trường Đại học Sư phạm – Đại học Đà Nẵng
Học kỳ 1, năm học 2026–2027

### Ghi chú hiệu chỉnh V2 (CL01–CL30)

Phải xác minh MoMo Sandbox, dịch vụ định tuyến và hosting HTTPS/cron/queue trước khi triển khai tương ứng. Chưa xác nhận các dịch vụ này hoạt động. P1 và P2 đều thuộc phạm vi cam kết; ưu tiên không thay thế tiêu chí nghiệm thu. Các vấn đề schema và hợp đồng tích hợp được giải quyết ở bước 5.2.6–5.2.8.

---

## Shared Foundation V2

Status: development foundation ready for feature implementation.

### Technology stack

- Laravel 12, PHP 8.2+
- MariaDB 10.4+
- Blade, Bootstrap 5.3, Bootstrap Icons
- Be Vietnam Pro (local fonts)
- JavaScript Fetch, Axios, Chart.js, Vite

### Local installation

Requirements: PHP, Composer, Node.js, npm, MariaDB and Git.

    composer install
    npm ci
    cp .env.example .env
    php artisan key:generate

On Windows PowerShell, use:

    npm.cmd ci
    Copy-Item .env.example .env

Create two separate MariaDB databases:

- ltw01_bookstore
- ltw01_bookstore_test

Configure the local .env file:

    APP_ENV=local
    APP_DEBUG=true
    APP_URL=http://127.0.0.1:8000
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=ltw01_bookstore
    DB_USERNAME=YOUR_LOCAL_DB_USER
    DB_PASSWORD=YOUR_LOCAL_DB_PASSWORD
    DB_TIMEZONE=+00:00

Use a dedicated database account with access limited to the project databases.

After verifying the database connection:

    php artisan migrate
    php artisan db:seed
    php artisan storage:link
    npm run build
    php artisan test
    php artisan serve

Use npm.cmd instead of npm in Windows PowerShell when required.

Local application: http://127.0.0.1:8000

### Development seed data

- 6 users
- 45 products
- 20 orders
- 15 reviews
- 5 categories
- 10 courses
- 6 coupons

Demo accounts:

| Role | Email |
|---|---|
| Admin | admin@example.test |
| Customer | customer1@example.test |
| Customer | customer2@example.test |
| Customer | customer3@example.test |
| Customer | customer4@example.test |
| Customer | customer5@example.test |

See UserSeeder.php for the development-only demo password.

Demo accounts must never be seeded into production.
Login pages are implemented in the authentication feature branch.

### Shared foundation verification

- 12 enums
- 20 models
- 25 migrations
- 12 seeder classes
- 4 middleware classes
- 9 route modules
- 6 DTOs
- 7 service interfaces
- 10 integration contract declarations
- 17 API request templates
- 54 automated tests passed, 261 assertions

The route modules and service interfaces are implementation boundaries.
They do not mean all business endpoints are operational.

### Team development

Read before implementing features:

- [Foundation handoff](docs/development/shared-foundation-handoff.md)
- [Task assignment](docs/analysis/06-task-assignment.md)
- [Database schema](docs/design/04-database-schema.md)
- [Integration contracts](docs/design/06-integration-contracts.md)
- [API specification](docs/api/api-specification.md)
- [Integration testing](docs/testing/04-integration-testing.md)

Never commit .env, credentials, session cookies, gateway secrets,
vendor, node_modules or generated build files.
