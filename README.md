# LTW01 – Student Bookstore · Nhóm 05

**Nhánh cá nhân `feature/catalog-payment-luy-v2` · 12/12/2026.** LU19 đạt QA nội bộ. LU02 còn thiếu Sandbox. LU14–LU18 mới nghiệm thu một phần end-to-end. Mục 3–5 mô tả phạm vi mục tiêu của nhóm.

[Cài đặt](#14-cài-đặt-bản-local-mới) · [Bàn giao kỹ thuật](docs/development/catalog-payment-handoff.md) · [Kiểm thử và tiến độ](docs/testing/05-catalog-payment-qa.md) · [Tích hợp 13/12](docs/development/group-integration-checklist.md)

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
| Trạng thái | Đã tích hợp cục bộ trên `integration/ltw01-v2`. GI05B được bàn giao cho GI05C để review và kiểm thử lại. Giữ push |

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
| JavaScript | Axios 1.22.0 (frontend foundation, phiên bản trong package-lock.json) và Fetch API (tìm kiếm Catalog) |
| Build | Vite |
| Biểu đồ | Chart.js |
| Thanh toán | MoMo Sandbox |
| Bản đồ và định tuyến dự kiến | Leaflet, OpenStreetMap, OpenRouteService |
| Kiểm thử | PHPUnit, Laravel Testing |
| Quản lý thư viện | Composer, npm |
| Quản lý mã nguồn | Git, GitHub |

Admin đã có giao dịch, đổi mật khẩu và báo cáo ngày/tháng. Xem [bàn giao GI05B](docs/testing/07-system-corrective.md) về các giới hạn đã biết. GI05C cần chạy lại regression trên bản được review. Nghiệm thu trình duyệt, MariaDB, định tuyến, email và MoMo Sandbox chờ GI06.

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

Tên mẫu local `ltw01_bookstore`. Kiểm thử MariaDB dành riêng `ltw01_bookstore_test`.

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
| 5 | Xây dựng nền tảng chung | Đã có baseline |
| 6 | Phát triển chức năng cá nhân | Catalog và MoMo đã có mã trên nhánh Lũy |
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

## 13. Môi trường đã đối chiếu ngày 12/12/2026

Dùng Git, XAMPP trên Windows và PowerShell. `php --ini` và `php -m` phải trỏ đúng PHP CLI. Máy kiểm thử dùng PHP 8.2.12, Composer 2.11.2, Node.js 26.14.0, npm 11.21.3 và MariaDB 10.4.32 (InnoDB, utf8mb4). Dùng PHP ≥8.2 tương thích lock, Composer 2 và Node `^20.19.0 || >=22.12.0` theo Vite.

Bật PDO, pdo_mysql, pdo_sqlite, OpenSSL, Mbstring, Ctype, DOM, XML, SimpleXML, XMLReader/Writer, Fileinfo, Tokenizer, cURL, Filter, Hash, JSON, PCRE và Session. Zip hỗ trợ cài gói. Kiểm tra lại bằng `composer check-platform-reqs`. Lock files ghi Laravel 12.74.0, Bootstrap 5.3.9, Bootstrap Icons 1.13.2, Be Vietnam Pro 5.3.0, Chart.js 4.6.2 và Vite 7.3.8.

## 14. Cài đặt bản local mới

Các bước dưới dành cho bản sao mới sau khi nhánh đã được chia sẻ. Kiểm tra `git log -1` và commit được bàn giao. Bản remote có thể chưa chứa checkpoint local. Trên XAMPP bật MariaDB, mở PowerShell trong thư mục cha chưa có bản sao.

```powershell
git clone --branch feature/catalog-payment-luy-v2 https://github.com/SGTr1108/ltweb-doan-nhom05.git
Set-Location ltweb-doan-nhom05
composer install
composer check-platform-reqs
npm.cmd ci
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Trên Linux/macOS, dùng `cd` thay cho `Set-Location` và `npm` thay cho `npm.cmd`. Thay dòng `Copy-Item` của Windows PowerShell bằng lệnh sau trong thư mục gốc dự án.

```bash
test -f .env || cp .env.example .env
```

Cả hai cách đều giữ nguyên tệp `.env` đã có. Chỉ chạy `php artisan key:generate` khi cài mới và APP_KEY còn trống. Không thay khóa đang dùng vì token hoàn tiền cần giải mã. Điền DB_USERNAME và DB_PASSWORD riêng trong .env. Dùng tài khoản tối thiểu phù hợp từng tác vụ. Bỏ DB_URL và kiểm tra biến hệ thống không ghi đè cấu hình.

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ltw01_bookstore
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
DB_TIMEZONE=+00:00
```

**Chỉ khởi tạo trên CSDL trống, mới được cấp riêng cho bản sao này.** `ltw01_bookstore` là tên mẫu của foundation. Nếu đã có dữ liệu, dừng và dùng tên mới được duyệt. Xác minh host, tên cấu hình, `SELECT DATABASE()` và danh sách bảng bằng kết nối của ứng dụng trước khi chạy. Không dùng CSDL development hiện có, test dùng chung hoặc production cho bước này.

```powershell
php artisan migrate
php artisan db:seed
php artisan storage:link
npm.cmd run build
php artisan route:list --except-vendor
php artisan serve --host=127.0.0.1 --port=8000
```

Mở [trang chủ local](http://127.0.0.1:8000/) và [health check](http://127.0.0.1:8000/up). Dừng bằng Ctrl+C. Không phục vụ thư mục gốc qua Apache, chỉ trỏ tới `public/`. Không reset CSDL có dữ liệu.

## 15. Demo local và testing

[DatabaseSeeder](database/seeders/DatabaseSeeder.php) giới hạn local/testing. [UserSeeder](database/seeders/UserSeeder.php) tạo Admin `admin@example.test` và Customer `customer1@example.test` đến `customer5@example.test`. Xem mật khẩu demo tại seeder. Không seed tài khoản hoặc dùng mật khẩu demo trên production. Auth chờ tích hợp Trâm.

## 16. Route trên nhánh cá nhân

| Phương thức và đường dẫn | Phạm vi đã kiểm tra |
|---|---|
| GET `/`, `/san-pham` | PG01, PG02 công khai, GET và Fetch nội bộ |
| GET `/api/v1/san-pham`, `/api/v1/san-pham/{id}` | API01–02, dữ liệu public |
| POST `/thanh-toan/momo/khoi-tao` | API14, Customer chủ đơn |
| POST `/thanh-toan/momo/ipn` | API15, xác minh chữ ký |
| GET `/thanh-toan/momo/return`, `/thanh-toan/ket-qua` | API16 và PG11, chỉ chủ đơn xem dữ liệu riêng |
| POST `/admin/giao-dich/{id}/hoan-tien/operation` | API17, Admin lấy mã |
| POST `/admin/giao-dich/{id}/hoan-tien` | API17, Admin xác nhận yêu cầu |

MoMo mới kiểm tra nội bộ với gateway giả lập. Chi tiết HTML PG03, auth, giỏ hàng, checkout và quản trị chờ tích hợp. [Sitemap](docs/design/01-sitemap.md) mô tả đích V2. Chưa có URL production được xác minh.

### Chạy kiểm thử PowerShell

Từ gốc dự án đã build, dùng **cửa sổ PowerShell mới riêng cho kiểm thử**. Đóng cửa sổ sau khi chạy để bỏ mọi biến tạm. Dừng nếu config cache tồn tại, .env.testing hoặc biến ngoài ghi đè kết nối. Kiểm tra từng exit code. Không chạy worker trong cửa sổ này.

```powershell
if (Test-Path bootstrap/cache/config.php) { throw 'Config cache' }
$env:APP_ENV='testing'
$env:DB_URL=''
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE=':memory:'
$env:SESSION_DRIVER='array'
$env:CACHE_STORE='array'
$env:QUEUE_CONNECTION='sync'
$env:LU08_MARIADB_TEST=''
$env:LU16_MARIADB_TEST=''
php vendor/bin/phpunit --exclude-group mariadb-search --exclude-group mariadb-filter --exclude-group mariadb-payment --fail-on-skipped --fail-on-empty-test-suite
if ($LASTEXITCODE) { throw 'SQLite' }
```

Chạy tiếp phần sau **chỉ khi đã được cấp CSDL test riêng có cấu trúc tương ứng**. Dùng quyền DML tối thiểu trên bảng cần thiết. Cả cấu hình và `SELECT DATABASE()` phải là `ltw01_bookstore_test`. Xác nhận `VERSION()` có MariaDB, driver mysql/mariadb, InnoDB và ghi số dòng cùng SHA-256 dữ liệu theo [quy trình QA](docs/testing/05-catalog-payment-qa.md) trước và sau từng nhóm. `ProductSearchTest` yêu cầu LU08, `MoMoMariaDbTest` yêu cầu LU16 và kiểm tra cả hai kết nối. Các test rollback transaction. Không DDL, seed hay truncate trong lượt này.

```powershell
if ($env:APP_ENV -ne 'testing' -or $env:DB_URL -or (Test-Path bootstrap/cache/config.php)) { throw 'Guard' }
$env:DB_CONNECTION='mysql'
$env:DB_DATABASE='ltw01_bookstore_test'
$env:LU08_MARIADB_TEST='1'
$env:LU16_MARIADB_TEST='1'
php vendor/bin/phpunit --group mariadb-search --fail-on-skipped --fail-on-empty-test-suite
if ($LASTEXITCODE) { throw 'Search' }
php vendor/bin/phpunit --group mariadb-filter --fail-on-skipped --fail-on-empty-test-suite
if ($LASTEXITCODE) { throw 'Filter' }
php vendor/bin/phpunit --group mariadb-payment --fail-on-skipped --fail-on-empty-test-suite
if ($LASTEXITCODE) { throw 'Payment' }
```

### MoMo, scheduler và worker

LU02 BLOCKED. [config/momo.php](config/momo.php) đọc `MOMO_PARTNER_CODE`, `MOMO_ACCESS_KEY`, `MOMO_SECRET_KEY`, `MOMO_REDIRECT_URL` và `MOMO_IPN_URL`. Cấp qua môi trường riêng. Callback HTTPS phải kết thúc bằng route return và ipn trên. Gateway đang trỏ Sandbox, chưa tích hợp production.

Chỉ vận hành trên môi trường tích hợp được phê duyệt sau khi xác minh database, cache, queue, kết nối gateway và dữ liệu cần xử lý. Dùng `QUEUE_CONNECTION=database` và cache hỗ trợ khóa dùng chung. Kiểm tra `php artisan schedule:list`. Chạy `php artisan schedule:work` ở terminal riêng hoặc dùng cron gọi `php artisan schedule:run` mỗi phút, tránh chạy cả hai. Terminal worker dùng `php artisan queue:work database --timeout=45 --tries=3`. Xem `php artisan queue:failed`, kiểm tra E19 và gateway trước khi xử lý job lỗi. Giám sát backlog và restart worker sau deploy. Không chạy các lệnh vận hành trên DB development.

HTTP connect 5 giây, HTTP 30 giây, job 45 giây, retry_after mặc định 90 giây, 3 lần thử, backoff 60/180 giây. Unique lock 600 giây có thể hết khi chờ lâu. Vẫn phải kiểm idempotency tại DB và xác minh cấu hình thực trên hosting.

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

Xem [báo cáo QA](docs/testing/05-catalog-payment-qa.md) cho 229 test và giới hạn nghiệm thu. NFR03 còn PG03.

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
- Không commit tệp sinh ra khi build. Vite tạo `public/build/` khi chạy `npm run build`. Thư mục này đã được loại khỏi Git trong `.gitignore`.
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
| Dữ liệu demo | Có seeder local/testing |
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

Baseline foundation ghi 12 enum, 20 model, 25 migration, 12 lớp seeder, 4 middleware, 9 module route, 6 DTO, 7 service interface, 10 IC và 17 mẫu API. Dữ liệu mẫu dự kiến gồm 6 user, 45 sản phẩm, 20 đơn, 15 đánh giá, 5 danh mục, 10 học phần và 6 coupon. LU20 không chạy seed lại.

Giữ mốc lịch sử 54 test và 261 assertions trong [bàn giao nền tảng](docs/development/shared-foundation-handoff.md). Xem [hướng dẫn tích hợp gốc](docs/testing/04-integration-testing.md) và [kế hoạch triển khai](docs/deployment/deployment-plan.md). Các bước cài đặt hiện hành tập trung tại mục 13–16.
