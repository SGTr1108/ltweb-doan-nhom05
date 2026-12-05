# 04. Business Rules – LTW01 V2

Bản tái dựng được xác nhận ngày 05/12/2026. Không phải bản nguyên văn bước 4.5. Tất cả BR chưa nghiệm thu thực tế.

## 1. Quy ước

Giữ 106 BR, 9 nhóm, phân công V2. Kiểm soát bằng Migration, Enum, FormRequest, Policy, Service và Test Case.

## 2. Danh mục quy tắc

### 2.1. Tài khoản và phân quyền

FR liên quan: FR01–FR06, FR41, FR66.

| Mã | Quy tắc nghiệp vụ | Điều kiện kiểm soát | Phụ trách | Trạng thái |
|---|---|---|---|---|
| BR01 | Hệ thống có ba đối tượng Guest, Customer và Admin | Guest chưa đăng nhập; role Customer hoặc Admin | Trâm | Chưa nghiệm thu |
| BR02 | Đăng ký công khai mặc định Customer | Không tự chọn Admin | Trâm | Chưa nghiệm thu |
| BR03 | Email tài khoản duy nhất | Chuẩn hóa email, UNIQUE | Trâm | Chưa nghiệm thu |
| BR04 | Mật khẩu tối thiểu 8 ký tự | Validation server | Trâm | Chưa nghiệm thu |
| BR05 | Mật khẩu lưu dạng hash | Không lưu plaintext | Trâm | Chưa nghiệm thu |
| BR06 | Tài khoản bị khóa không thực hiện chức năng cần xác thực | Kiểm tra khi đăng nhập và truy cập | Trâm | Chưa nghiệm thu |
| BR07 | Guest phải đăng nhập trước khi đặt hàng | Middleware và quyền Customer | Trâm | Chưa nghiệm thu |
| BR08 | Customer chỉ quản lý dữ liệu của mình | Policy và điều kiện truy vấn | Trâm | Chưa nghiệm thu |
| BR09 | Chỉ Admin sử dụng chức năng quản trị | Kiểm tra role server | Trâm | Chưa nghiệm thu |
| BR10 | Admin được tạo theo quy trình có kiểm soát | Không cấp quyền qua đăng ký công khai | Trâm | Chưa nghiệm thu |

### 2.2. Sản phẩm và học phần

FR liên quan: FR07–FR18, FR67–FR74, FR89–FR90.

| Mã | Quy tắc nghiệp vụ | Điều kiện kiểm soát | Phụ trách | Trạng thái |
|---|---|---|---|---|
| BR11 | Mã sản phẩm duy nhất | UNIQUE | Lũy | Chưa nghiệm thu |
| BR12 | Mỗi sản phẩm thuộc một danh mục hợp lệ | FK danh mục | Lũy | Chưa nghiệm thu |
| BR13 | Giá bán lớn hơn 0 | Validation và CHECK | Lũy | Chưa nghiệm thu |
| BR14 | Tồn kho không âm | CHECK và transaction | Lũy | Chưa nghiệm thu |
| BR15 | Một giáo trình có thể liên quan nhiều học phần | Quan hệ N-N | Lũy | Chưa nghiệm thu |
| BR16 | Một học phần có thể có nhiều sản phẩm | Quan hệ N-N | Lũy | Chưa nghiệm thu |
| BR17 | Mã học phần duy nhất | UNIQUE | Lũy | Chưa nghiệm thu |
| BR18 | Không trùng liên kết sản phẩm – học phần | PK hoặc UNIQUE kết hợp | Lũy | Chưa nghiệm thu |
| BR19 | Sản phẩm ngừng kinh doanh không được thêm vào giỏ hoặc đặt mua | Kiểm tra trạng thái server | Lũy | Chưa nghiệm thu |
| BR20 | Sản phẩm hết hàng không được đặt mua, bảo toàn lịch sử | Kiểm tra tồn kho, không xóa lịch sử đơn | Lũy | Chưa nghiệm thu |

### 2.3. Giỏ hàng

FR liên quan: FR24–FR30, FR40–FR41, FR91, FR95.

| Mã | Quy tắc nghiệp vụ | Điều kiện kiểm soát | Phụ trách | Trạng thái |
|---|---|---|---|---|
| BR21 | Giỏ Guest lưu bằng session | Không yêu cầu tài khoản | Linh | Chưa nghiệm thu |
| BR22 | Giỏ Customer lưu trong CSDL | Tối đa một giỏ mỗi Customer | Linh | Chưa nghiệm thu |
| BR23 | Một sản phẩm chỉ có một dòng trong cùng giỏ | UNIQUE giỏ và sản phẩm | Linh | Chưa nghiệm thu |
| BR24 | Số lượng là số nguyên dương | Số lượng ≥1 | Linh | Chưa nghiệm thu |
| BR25 | Số lượng giỏ không vượt tồn tại thời điểm kiểm tra | Kiểm tra khi thêm và cập nhật | Linh | Chưa nghiệm thu |
| BR26 | Thêm vào giỏ không giữ hàng | Chỉ trừ tồn khi tạo đơn hợp lệ | Linh | Chưa nghiệm thu |
| BR27 | Hợp nhất giỏ Guest và Customer sau đăng nhập | IC01 | Linh | Chưa nghiệm thu |
| BR28 | Cộng số lượng trùng và giới hạn theo tồn | Thông báo điều chỉnh hoặc loại bỏ | Linh | Chưa nghiệm thu |
| BR29 | Chỉ xóa giỏ Guest sau hợp nhất thành công | Không mất giỏ khi thất bại | Linh | Chưa nghiệm thu |
| BR30 | Giá trị giỏ tính từ giá server | Không tin giá client | Linh | Chưa nghiệm thu |

### 2.4. Mã giảm giá

FR liên quan: FR31–FR40, FR47–FR49, FR54, FR75.

| Mã | Quy tắc nghiệp vụ | Điều kiện kiểm soát | Phụ trách | Trạng thái |
|---|---|---|---|---|
| BR31 | Mã giảm giá duy nhất | UNIQUE | Linh | Chưa nghiệm thu |
| BR32 | Hai loại giảm giá | Phần trăm và cố định | Linh | Chưa nghiệm thu |
| BR33 | Phần trăm lớn hơn 0 và không vượt 100% | Validation và CHECK | Linh | Chưa nghiệm thu |
| BR34 | Giảm cố định là số tiền nguyên dương | VND | Linh | Chưa nghiệm thu |
| BR35 | Bắt đầu trước kết thúc | Kiểm tra thời gian | Linh | Chưa nghiệm thu |
| BR36 | Chỉ dùng mã hoạt động và còn hiệu lực | Thời gian server | Linh | Chưa nghiệm thu |
| BR37 | Đáp ứng giá trị đơn tối thiểu của từng mã | Tạm tính trước giảm | Linh | Chưa nghiệm thu |
| BR38 | Không vượt giới hạn lượt sử dụng | Kiểm tra đồng thời trong transaction | Linh | Chưa nghiệm thu |
| BR39 | Mỗi tài khoản dùng một mã một lần, trừ hoàn lượt hợp lệ | UNIQUE mã và user | Linh | Chưa nghiệm thu |
| BR40 | Tối đa hai mã mỗi đơn | Một phần trăm và một cố định | Linh | Chưa nghiệm thu |
| BR41 | Không dùng hai mã cùng loại | UNIQUE loại mã trên đơn | Linh | Chưa nghiệm thu |
| BR42 | Tính phần trăm trước cố định | Thứ tự bắt buộc | Linh | Chưa nghiệm thu |
| BR43 | Tổng giảm không vượt tạm tính | Tiền hàng sau giảm không âm | Linh | Chưa nghiệm thu |
| BR44 | Không giảm phí giao hàng | Tách tiền hàng và phí | Linh | Chưa nghiệm thu |
| BR45 | Kiểm tra lại mã trong transaction đặt hàng | Snapshot và cập nhật lượt | Linh | Chưa nghiệm thu |
| BR46 | Hoàn lượt khi hủy đủ điều kiện | Không hoàn trùng, giữ lịch sử | Linh | Chưa nghiệm thu |

### 2.5. Thông tin nhận hàng và giao hàng

FR liên quan: FR06, FR42–FR47, FR76–FR77.

| Mã | Quy tắc nghiệp vụ | Điều kiện kiểm soát | Phụ trách | Trạng thái |
|---|---|---|---|---|
| BR47 | Ba hình thức nhận hàng | Tại quầy, KTX, ngoài KTX | Trâm | Chưa nghiệm thu |
| BR48 | Thông tin người nhận hợp lệ | Họ tên và số điện thoại | Trâm | Chưa nghiệm thu |
| BR49 | Địa chỉ phù hợp hình thức nhận | Kiểm tra trường bắt buộc | Trâm | Chưa nghiệm thu |
| BR50 | Lưu thông tin người nhận lúc đặt | Snapshot không đổi theo hồ sơ | Trâm | Chưa nghiệm thu |
| BR51 | Nhận tại quầy miễn phí | Phí 0 | Trâm | Chưa nghiệm thu |
| BR52 | Giao KTX theo phí khu đang hoạt động | Cấu hình CSDL | Trâm | Chưa nghiệm thu |
| BR53 | Giao ngoài KTX theo khoảng cách đường đi | Không thay bằng đường chim bay | Trâm | Chưa nghiệm thu |
| BR54 | Phí ngoài KTX theo cấu hình server | Phí cơ bản, đơn giá/km, tối thiểu | Trâm | Chưa nghiệm thu |
| BR55 | Không giao vượt giới hạn | Mặc định 10000 mét | Trâm | Chưa nghiệm thu |
| BR56 | Xác minh khoảng cách và phí server | Không tin client | Trâm | Chưa nghiệm thu |
| BR57 | Báo phí gắn địa chỉ và thời hạn | Kiểm tra lại checkout | Trâm | Chưa nghiệm thu |
| BR58 | Lỗi định tuyến không tự gán phí 0 | Thông báo, thử lại hoặc đổi hình thức | Trâm | Chưa nghiệm thu |

### 2.6. Đơn hàng và tồn kho

FR liên quan: FR47–FR55, FR63–FR65, FR78–FR80.

| Mã | Quy tắc nghiệp vụ | Điều kiện kiểm soát | Phụ trách | Trạng thái |
|---|---|---|---|---|
| BR59 | Mã đơn duy nhất | UNIQUE | Linh | Chưa nghiệm thu |
| BR60 | Đơn có ít nhất một sản phẩm hợp lệ | Không tạo đơn rỗng | Linh | Chưa nghiệm thu |
| BR61 | Lưu sản phẩm và giá lúc đặt | Snapshot chi tiết | Linh | Chưa nghiệm thu |
| BR62 | Tính lại tổng tiền server | Tạm tính trừ giảm cộng phí | Linh | Chưa nghiệm thu |
| BR63 | Tạo đơn, chi tiết, trừ kho, dùng mã nhất quán | DB::transaction | Linh | Chưa nghiệm thu |
| BR64 | Không trừ vượt tồn | Khóa bản ghi hoặc cập nhật có điều kiện | Linh | Chưa nghiệm thu |
| BR65 | Thất bại phải rollback toàn bộ transaction | Không có dữ liệu dở dang | Linh | Chưa nghiệm thu |
| BR66 | Chỉ xóa dòng giỏ đã đặt sau commit | Không mất giỏ khi thất bại | Linh | Chưa nghiệm thu |
| BR67 | Customer chỉ xem và thao tác đơn của mình | Policy và ownership | Linh | Chưa nghiệm thu |
| BR68 | Chỉ chuyển trạng thái hợp lệ | Enum và Service | Linh | Chưa nghiệm thu |
| BR69 | Customer chỉ hủy đơn chờ xác nhận | Kiểm tra trong transaction | Linh | Chưa nghiệm thu |
| BR70 | Admin hủy đúng điều kiện và ghi lý do | Lịch sử trạng thái | Linh | Chưa nghiệm thu |
| BR71 | Hoàn tồn đúng điều kiện và một lần | Đơn đã giao đi chỉ hoàn kho khi hàng thực tế trả về | Linh | Chưa nghiệm thu |
| BR72 | Không đảo ngược đơn hoàn tất hoặc xóa cứng lịch sử | Bảo toàn giao dịch | Linh | Chưa nghiệm thu |

### 2.7. Thanh toán và hoàn tiền

FR liên quan: FR55–FR65, FR79–FR81.

| Mã | Quy tắc nghiệp vụ | Điều kiện kiểm soát | Phụ trách | Trạng thái |
|---|---|---|---|---|
| BR73 | Hỗ trợ tiền mặt và MoMo Sandbox | Đơn 0 đồng không gọi MoMo; phương thức không cần thanh toán | Lũy | Chưa nghiệm thu |
| BR74 | Trạng thái thanh toán độc lập trạng thái đơn | Enum riêng | Lũy | Chưa nghiệm thu |
| BR75 | Số tiền lấy từ đơn đã lưu | Không tin client | Lũy | Chưa nghiệm thu |
| BR76 | Mỗi lần thanh toán có mã giao dịch duy nhất | UNIQUE mã và tham chiếu phù hợp | Lũy | Chưa nghiệm thu |
| BR77 | Return trình duyệt không là bằng chứng thành công | Chỉ hiển thị trạng thái xác minh | Lũy | Chưa nghiệm thu |
| BR78 | IPN xác minh chữ ký, mã đơn, giao dịch và số tiền | Đối chiếu server | Lũy | Chưa nghiệm thu |
| BR79 | Chỉ ghi nhận thành công từ kết quả xác minh | IPN hoặc API đối soát hợp lệ | Lũy | Chưa nghiệm thu |
| BR80 | IPN và cập nhật thanh toán idempotent | Không xử lý trùng | Lũy | Chưa nghiệm thu |
| BR81 | Đơn MoMo chưa thanh toán hợp lệ không được chuẩn bị | Kiểm tra trước chuyển trạng thái | Lũy | Chưa nghiệm thu |
| BR82 | Giữ đơn MoMo dự kiến 15 phút | Lưu thời điểm hết hạn | Lũy | Chưa nghiệm thu |
| BR83 | Xác minh giao dịch trước hủy hết hạn | Không chỉ dựa đồng hồ | Lũy | Chưa nghiệm thu |
| BR84 | Đơn đã thanh toán bị hủy hợp lệ phải hoàn tiền | Lưu yêu cầu bền vững | Lũy | Chưa nghiệm thu |
| BR85 | Chỉ ghi nhận hoàn tiền thành công sau xác minh | Tổng hoàn không vượt thực thu | Lũy | Chưa nghiệm thu |
| BR86 | Lưu lịch sử giao dịch và hoàn tiền | Thành công đến muộn không mở lại đơn hủy; đối soát và hoàn tiền | Lũy | Chưa nghiệm thu |

### 2.8. Đánh giá sản phẩm

FR liên quan: FR15, FR19–FR22, FR92, FR96.

| Mã | Quy tắc nghiệp vụ | Điều kiện kiểm soát | Phụ trách | Trạng thái |
|---|---|---|---|---|
| BR87 | Chỉ Customer gửi đánh giá | Auth và role | Trâm | Chưa nghiệm thu |
| BR88 | Có đơn hoàn tất chứa sản phẩm đánh giá | IC07 | Trâm | Chưa nghiệm thu |
| BR89 | Điểm nguyên từ 1 đến 5 | Validation và CHECK | Trâm | Chưa nghiệm thu |
| BR90 | Nội dung hợp lệ, hiển thị an toàn | Validation, escape | Trâm | Chưa nghiệm thu |
| BR91 | Một đánh giá mỗi Customer và sản phẩm | UNIQUE user và sản phẩm | Trâm | Chưa nghiệm thu |
| BR92 | Chỉ sửa đánh giá của mình | Policy | Trâm | Chưa nghiệm thu |
| BR93 | Điểm trung bình và lượt đánh giá từ dữ liệu hợp lệ | AVG và COUNT | Trâm | Chưa nghiệm thu |
| BR94 | Chưa có đánh giá hiển thị đúng trạng thái | Không coi là 0 sao | Trâm | Chưa nghiệm thu |

### 2.9. Quản trị và thống kê

FR liên quan: FR66–FR88, FR93.

| Mã | Quy tắc nghiệp vụ | Điều kiện kiểm soát | Phụ trách | Trạng thái |
|---|---|---|---|---|
| BR95 | Chỉ Admin thực hiện quản trị | Middleware và Policy | Sang | Chưa nghiệm thu |
| BR96 | Không xóa danh mục còn sản phẩm tham chiếu | FK RESTRICT và thông báo | Sang | Chưa nghiệm thu |
| BR97 | Không xóa sản phẩm làm mất lịch sử đơn | Ngừng kinh doanh khi cần | Sang | Chưa nghiệm thu |
| BR98 | Không xóa mã đã dùng làm mất lịch sử | Ưu tiên ngừng hoạt động | Sang | Chưa nghiệm thu |
| BR99 | Không xóa học phần hoặc KTX làm sai tham chiếu | Theo thiết kế CSDL | Sang | Chưa nghiệm thu |
| BR100 | Điều chỉnh tồn kho ghi lịch sử | Trước, sau, lý do, người thực hiện | Sang | Chưa nghiệm thu |
| BR101 | Thay đổi quản trị không sửa snapshot đơn cũ | Bảo toàn lịch sử | Sang | Chưa nghiệm thu |
| BR102 | Doanh thu chỉ từ đơn hoàn tất đã thanh toán hợp lệ hoặc không cần thanh toán | Không tính đơn hủy, chưa hoàn tất | Sang | Chưa nghiệm thu |
| BR103 | Doanh thu là tổng tiền sau giảm gồm phí giao hàng | Không cộng trùng giao dịch | Sang | Chưa nghiệm thu |
| BR104 | Doanh thu ngày tháng theo thời điểm hoàn tất giờ Việt Nam | Lưu UTC, hiển thị giờ Việt Nam | Sang | Chưa nghiệm thu |
| BR105 | Bán chạy theo tổng số lượng trong đơn hoàn tất | Không tính đơn hủy | Sang | Chưa nghiệm thu |
| BR106 | Cảnh báo tồn kho không vượt ngưỡng mặc định 5 | Tồn kho ≤5 | Sang | Chưa nghiệm thu |

## 3. Công thức và trạng thái

- S: tạm tính; r: tỷ lệ phần trăm; F: giảm cố định; H: phí giao hàng.
- D1 = round(S × r / 100); D2 = min(F, S − D1); T = S − D1 − D2 + H. Cả hai mức tối thiểu xét trên S. Không áp dụng mã thì mức giảm tương ứng bằng 0.
- Ngoài KTX: H = round(max(10000, 5000 + 3000 × d)), d là khoảng cách đường đi tính bằng km, mặc định tối đa 10 km. Nhận tại quầy: 0; KTX: theo cấu hình.

| Từ trạng thái | Sang trạng thái | Chủ thể |
|---|---|---|
| cho_xac_nhan | dang_chuan_bi | Admin, kiểm tra thanh toán |
| dang_chuan_bi | san_sang | Admin, nhận tại quầy |
| dang_chuan_bi | dang_giao | Admin, giao hàng |
| san_sang | hoan_tat | Admin |
| dang_giao | hoan_tat | Admin |
| cho_xac_nhan | da_huy | Customer, Admin hoặc hệ thống đủ điều kiện hết hạn |
| dang_chuan_bi / san_sang / dang_giao | da_huy | Admin, ghi lý do; hàng đã giao đi chỉ hoàn kho khi trả về |
| hoan_tat / da_huy | Không chuyển tiếp | Không cho phép |

Trạng thái thanh toán độc lập: `chua_thanh_toan`, `dang_xu_ly`, `da_thanh_toan`, `that_bai`, `cho_hoan_tien`, `da_hoan_tien`, `khong_can_thanh_toan`. Tiền mặt chỉ xác nhận khi thực nhận; MoMo chỉ xác nhận sau kiểm chứng; đơn 0 đồng không gọi MoMo. Không mở lại đơn hủy khi thanh toán đến muộn.

## 4. Tổng hợp phân công

| Thành viên | Số BR |
|---|---:|
| Lũy | 24 |
| Linh | 40 |
| Trâm | 30 |
| Sang | 12 |
| Tổng | 106 |

## 5. Áp dụng kiến trúc

Migration: BR03, BR11, BR14, BR18, BR23, BR39, BR41, BR91. Enum: BR01, BR32, BR47, BR68, BR73, BR74. FormRequest: BR04, BR13, BR24, BR33, BR48, BR89. Policy: BR08, BR09, BR67, BR69, BR92, BR95. Service: BR27, BR42–BR46, BR54–BR58, BR62–BR71, BR75–BR86. Test Case: toàn bộ 106 BR.

## 6. Hợp đồng tích hợp

| IC | BR liên quan | Nội dung |
|---|---|---|
| IC01 | BR27–BR29 | Hợp nhất giỏ |
| IC02 | BR47–BR58, BR62 | Phí giao hàng |
| IC03 | BR63, BR75–BR76 | Khởi tạo thanh toán sau tạo đơn |
| IC04 | BR70–BR71, BR84–BR86 | Hoàn tiền |
| IC05 | BR68–BR72, BR81 | Chuyển trạng thái |
| IC06 | BR14, BR64, BR71, BR100 | Tồn kho |
| IC07 | BR87–BR88 | Điều kiện đánh giá |
| IC08 | BR12, BR19 | Sản phẩm liên quan |
| IC09 | BR93–BR94 | Điểm đánh giá |
| IC10 | BR69–BR71, BR82–BR86 | Hủy hết hạn |

## 7. Kiểm thử ưu tiên (chưa chạy)

| Mã | Tình huống | Kết quả mong đợi |
|---|---|---|
| BRT01 | Email trùng | Từ chối |
| BRT02 | Customer vào Admin | Từ chối |
| BRT03 | Truy cập đơn người khác | Từ chối |
| BRT04 | Thêm sản phẩm hết hàng | Từ chối |
| BRT05 | Hợp nhất giỏ vượt tồn | Điều chỉnh và thông báo |
| BRT06 | Mã hết hạn | Từ chối |
| BRT07 | Hai mã cùng loại | Từ chối |
| BRT08 | Dùng lại mã đã dùng | Từ chối nếu chưa hoàn lượt |
| BRT09 | Tranh lượt mã cuối | Chỉ một lượt được ghi nhận |
| BRT10 | Giảm vượt tiền hàng | Giới hạn giảm |
| BRT11 | Client sửa phí | Không chấp nhận phí giả |
| BRT12 | Giao vượt 10 km | Từ chối hình thức giao |
| BRT13 | Lỗi định tuyến | Không gán phí 0 |
| BRT14 | Tranh sản phẩm cuối | Không bán vượt tồn |
| BRT15 | Tạo đơn lỗi giữa transaction | Rollback toàn bộ |
| BRT16 | Gửi tạo đơn hai lần | Không tạo trùng |
| BRT17 | Hủy hai lần | Không hoàn kho trùng |
| BRT18 | Chuyển trạng thái sai | Từ chối |
| BRT19 | IPN sai chữ ký | Không xác nhận |
| BRT20 | IPN sai số tiền | Không xác nhận |
| BRT21 | IPN hợp lệ lặp | Xử lý một lần |
| BRT22 | Thanh toán thành công sau hủy | Đối soát và hoàn tiền |
| BRT23 | Chưa mua gửi đánh giá | Từ chối |
| BRT24 | Hai đánh giá đồng thời | Không tạo trùng |

## 8. Vấn đề cần hoàn thiện kỹ thuật

| Mã | Vấn đề | Hướng xử lý |
|---|---|---|
| RB01 | Đơn 0 đồng | Không gọi MoMo; phương thức và trạng thái dự kiến `khong_can_thanh_toan`, chốt CHECK/Enum tại 5.2.6 và 5.5 |
| RB02 | Hoàn lượt mã | Tái sử dụng bản ghi su_dung_ma hợp lệ, giữ snapshot cũ |
| RB03 | Mã hết lượt khi checkout | Kiểm tra và cập nhật cùng transaction |
| RB04 | Hủy đơn đang giao | Chỉ hoàn kho khi xác nhận hàng thực tế trả về |
| RB05 | Hết hạn MoMo | Xác minh trước hủy và giải phóng tồn |
| RB06 | Thanh toán thành công nhiều lần | Ghi nhận thực tế, xác định khoản chấp nhận và hoàn dư |
| RB07 | Hoàn tiền đồng thời | Đã hoàn và đang chờ hoàn không vượt thực thu |
| RB08 | Đánh giá | Bằng chứng chi tiết đơn hoàn tất và UNIQUE |
| RB09 | Báo phí | Ràng buộc địa chỉ, khoảng cách, cấu hình và thời hạn |
| RB10 | Doanh thu | Giờ Việt Nam và thời điểm hoàn tất |
| RB11 | Xóa dữ liệu quản trị | Bảo toàn tham chiếu và lịch sử |
| RB12 | Kiểm soát đồng thời | Kiểm thử MariaDB, không chỉ SQLite |

RB01, RB04, RB06 cần giải quyết trong schema và Enum. Khả năng hết hạn, đối soát và hoàn tiền MoMo Sandbox chưa xác minh. BRT và RB không phải BR bổ sung. Chưa có kết quả kiểm thử thực tế.

## 9. Hiệu chỉnh trạng thái và dữ liệu V2

- Đơn hoàn tất chỉ khi đã giao/nhận và đã thanh toán hợp lệ hoặc không cần thanh toán. Đơn hoàn tất và đã hủy là trạng thái kết thúc. Hủy tự động chỉ với đơn chờ xác nhận đủ điều kiện sau đối soát.
- Đơn đang giao bị hủy phải có lý do; chỉ hoàn kho sau xác nhận hàng thực tế trả về.
- Ghi nhận mọi giao dịch thành công thực tế, phân biệt khoản được chấp nhận và khoản dư; không mở lại đơn đã hủy. Phân biệt tiền yêu cầu và thực thu. Tổng hoàn thành công và nghĩa vụ hoàn đang chờ không vượt thực thu; khóa/kiểm tra đồng thời.
- Kết quả gateway chưa rõ: tiếp tục đối soát, không mặc định thất bại.
- CL26–CL30 là hướng thiết kế đã thống nhất; trường dữ liệu, CHECK, Enum và cơ chế khóa sẽ chốt tại 5.2.6–5.5, chưa có migration.
