# YÊU CẦU CHỨC NĂNG – LTW01

## 1. Thông tin và quy ước

Nhóm 05 · V2 · 05/12/2026. Bản tái dựng được người dùng xác nhận, không phải bản trích nguyên văn bước 4.3.

G: Guest; C: Customer; A: Admin; HT: Hệ thống; MM: MoMo. P1: cốt lõi; P2: hoàn thiện và tích hợp, không có nghĩa được bỏ qua. Trạng thái từng FR: chưa nghiệm thu.

## 2. Danh sách yêu cầu

### 2.1. Xác thực và tài khoản

| Mã FR | Yêu cầu | Actor | Ưu tiên | Phụ trách | Tiêu chí nghiệm thu | Trạng thái |
|---|---|---|---|---|---|---|
| FR01 | Đăng ký tài khoản | G | P1 | Trâm | Email duy nhất, mật khẩu tối thiểu 8 ký tự, mặc định Customer | Chưa nghiệm thu |
| FR02 | Đăng nhập | G | P1 | Trâm | Xác thực đúng thông tin, kiểm tra trạng thái tài khoản, tái tạo session | Chưa nghiệm thu |
| FR03 | Đăng xuất | C,A | P1 | Trâm | Hủy phiên đăng nhập và tái tạo CSRF token | Chưa nghiệm thu |
| FR04 | Đổi mật khẩu | C,A | P1 | Trâm | Kiểm tra mật khẩu hiện tại, xác nhận mật khẩu mới và lưu dạng hash | Chưa nghiệm thu |
| FR05 | Quản lý thông tin cá nhân | C | P2 | Trâm | Xem và cập nhật thông tin của chính mình | Chưa nghiệm thu |
| FR06 | Quản lý địa chỉ nhận hàng | C | P2 | Trâm | Thêm, sửa, xóa địa chỉ của mình và thiết lập tối đa một địa chỉ mặc định | Chưa nghiệm thu |

### 2.2. Trang chủ và tra cứu sản phẩm
| Mã FR | Yêu cầu | Actor | Ưu tiên | Phụ trách | Tiêu chí nghiệm thu | Trạng thái |
|---|---|---|---|---|---|---|
| FR07 | Hiển thị trang chủ | G,C | P1 | Lũy | Hiển thị danh mục, sản phẩm đang kinh doanh và điều hướng mua hàng | Chưa nghiệm thu |
| FR08 | Hiển thị nhóm sản phẩm nổi bật | G,C | P2 | Lũy | Hiển thị nhóm sản phẩm mới hoặc nổi bật từ dữ liệu thực | Chưa nghiệm thu |
| FR09 | Hiển thị danh sách sản phẩm | G,C | P1 | Lũy | Hiển thị tên, ảnh, giá và thông tin sản phẩm | Chưa nghiệm thu |
| FR10 | Tìm kiếm sản phẩm | G,C | P1 | Lũy | Tìm kiếm tiếng Việt không phân biệt dấu và hoa thường | Chưa nghiệm thu |
| FR11 | Lọc theo danh mục | G,C | P1 | Lũy | Chỉ trả về sản phẩm thuộc danh mục được chọn | Chưa nghiệm thu |
| FR12 | Lọc theo học phần | G,C | P1 | Lũy | Tra cứu theo mã học phần và quan hệ nhiều-nhiều | Chưa nghiệm thu |
| FR13 | Lọc theo khoảng giá | G,C | P1 | Lũy | Trả về sản phẩm trong khoảng giá hợp lệ | Chưa nghiệm thu |
| FR14 | Sắp xếp và phân trang | G,C | P1 | Lũy | Sắp xếp hợp lệ, 12 sản phẩm/trang, giữ điều kiện tìm kiếm và lọc | Chưa nghiệm thu |
| FR15 | Hiển thị điểm đánh giá trên danh sách | G,C | P2 | Lũy | Hiển thị điểm trung bình và số lượt đánh giá chính xác | Chưa nghiệm thu |
| FR16 | Hiển thị tình trạng tồn kho | G,C | P2 | Lũy | Phân biệt còn hàng, hết hàng; không cho thêm sản phẩm hết hàng vào giỏ | Chưa nghiệm thu |

### 2.3. Chi tiết, đánh giá và liên hệ
| Mã FR | Yêu cầu | Actor | Ưu tiên | Phụ trách | Tiêu chí nghiệm thu | Trạng thái |
|---|---|---|---|---|---|---|
| FR17 | Xem chi tiết sản phẩm | G,C | P1 | Trâm | Truy cập theo slug, hiển thị thông tin, giá, ảnh và học phần liên quan | Chưa nghiệm thu |
| FR18 | Hiển thị sản phẩm liên quan | G,C | P2 | Trâm | Hiển thị sản phẩm cùng danh mục, loại trừ sản phẩm hiện tại và sản phẩm ngừng bán | Chưa nghiệm thu |
| FR19 | Xem danh sách đánh giá | G,C | P1 | Trâm | Hiển thị đánh giá hợp lệ của sản phẩm và hỗ trợ phân trang | Chưa nghiệm thu |
| FR20 | Gửi và chỉnh sửa đánh giá | C | P1 | Trâm | Điểm nguyên từ 1–5, mỗi khách một đánh giá/sản phẩm, chỉ sửa đánh giá của mình | Chưa nghiệm thu |
| FR21 | Kiểm tra điều kiện đánh giá | C,HT | P1 | Trâm | Chỉ cho đánh giá khi có đơn hàng hoàn tất chứa sản phẩm | Chưa nghiệm thu |
| FR22 | Tính điểm đánh giá trung bình | HT | P2 | Trâm | Tính chính xác điểm trung bình và tổng lượt đánh giá | Chưa nghiệm thu |
| FR23 | Giới thiệu và liên hệ hỗ trợ | G,C | P2 | Trâm | Hiển thị thông tin giới thiệu, kiểm tra và lưu nội dung liên hệ | Chưa nghiệm thu |

### 2.4. Giỏ hàng, mã giảm giá và chuẩn bị đặt hàng
| Mã FR | Yêu cầu | Actor | Ưu tiên | Phụ trách | Tiêu chí nghiệm thu | Trạng thái |
|---|---|---|---|---|---|---|
| FR24 | Quản lý giỏ hàng khách | G | P1 | Linh | Giỏ hàng được lưu bằng session | Chưa nghiệm thu |
| FR25 | Quản lý giỏ hàng thành viên | C | P1 | Linh | Giỏ hàng được lưu trong CSDL và thuộc đúng tài khoản | Chưa nghiệm thu |
| FR26 | Thêm sản phẩm vào giỏ | G,C | P1 | Linh | Sản phẩm hợp lệ, số lượng dương và không vượt tồn kho | Chưa nghiệm thu |
| FR27 | Cập nhật số lượng | G,C | P1 | Linh | Cập nhật đúng dòng sản phẩm và kiểm tra tồn kho | Chưa nghiệm thu |
| FR28 | Xóa sản phẩm khỏi giỏ | G,C | P1 | Linh | Xóa đúng sản phẩm thuộc giỏ hiện tại | Chưa nghiệm thu |
| FR29 | Hiển thị tóm tắt giỏ hàng | G,C | P2 | Linh | Hiển thị số lượng sản phẩm và tổng tiền chính xác | Chưa nghiệm thu |
| FR30 | Hợp nhất giỏ hàng khi đăng nhập | C,HT | P2 | Linh | Hợp nhất sản phẩm trùng, giới hạn theo tồn kho và thông báo điều chỉnh | Chưa nghiệm thu |
| FR31 | Áp dụng mã giảm phần trăm | C | P1 | Linh | Tính giảm theo tỷ lệ hợp lệ | Chưa nghiệm thu |
| FR32 | Áp dụng mã giảm cố định | C | P1 | Linh | Giảm đúng số tiền, không vượt giá trị hàng còn lại | Chưa nghiệm thu |
| FR33 | Kiểm tra hiệu lực mã giảm giá | HT | P1 | Linh | Từ chối mã hết hạn, chưa hiệu lực hoặc ngừng hoạt động | Chưa nghiệm thu |
| FR34 | Kiểm tra giá trị đơn tối thiểu | HT | P1 | Linh | Chỉ áp dụng khi tạm tính đáp ứng điều kiện mã | Chưa nghiệm thu |
| FR35 | Kiểm tra giới hạn lượt sử dụng | HT | P1 | Linh | Không áp dụng mã đã hết lượt | Chưa nghiệm thu |
| FR36 | Kiểm tra giới hạn theo tài khoản | HT | P1 | Linh | Ngăn khách sử dụng lại mã đã dùng, trừ trường hợp được hoàn lượt hợp lệ | Chưa nghiệm thu |
| FR37 | Kết hợp hai mã giảm giá | C,HT | P1 | Linh | Tối đa một mã phần trăm và một mã cố định, tính phần trăm trước | Chưa nghiệm thu |
| FR38 | Gỡ mã giảm giá | C | P1 | Linh | Gỡ đúng mã và tính lại giá trị giỏ hàng | Chưa nghiệm thu |
| FR39 | Hiển thị chi tiết giảm giá | C | P2 | Linh | Hiển thị số tiền giảm từng mã, tổng giảm và giá trị còn lại | Chưa nghiệm thu |
| FR40 | Kiểm tra lại giỏ hàng và mã giảm giá | HT | P2 | Linh | Phát hiện thay đổi giá, tồn kho hoặc điều kiện mã trước checkout | Chưa nghiệm thu |
| FR41 | Chuẩn bị đặt hàng | C | P1 | Linh | Yêu cầu đăng nhập, giỏ không rỗng và dữ liệu đủ điều kiện chuyển sang checkout | Chưa nghiệm thu |

### 2.5. Thông tin nhận hàng và giao hàng
| Mã FR | Yêu cầu | Actor | Ưu tiên | Phụ trách | Tiêu chí nghiệm thu | Trạng thái |
|---|---|---|---|---|---|---|
| FR42 | Nhập thông tin người nhận | C | P1 | Trâm | Kiểm tra họ tên, số điện thoại và thông tin nhận hàng cần thiết | Chưa nghiệm thu |
| FR43 | Nhận hàng tại quầy | C | P1 | Trâm | Cho phép chọn nhận tại quầy với phí giao hàng bằng 0 | Chưa nghiệm thu |
| FR44 | Giao hàng tại ký túc xá | C | P1 | Trâm | Chọn khu KTX hợp lệ, tính phí theo cấu hình từng khu | Chưa nghiệm thu |
| FR45 | Giao hàng ngoài ký túc xá | C,HT | P2 | Trâm | Xác minh khoảng cách đường đi, áp dụng công thức phí và giới hạn 10 km | Chưa nghiệm thu |
| FR46 | Xác nhận phí và thông tin giao hàng | C,HT | P2 | Trâm | Báo phí gắn với địa chỉ, có thời hạn và được xác minh lại phía máy chủ | Chưa nghiệm thu |

### 2.6. Đặt hàng, tồn kho và tiền mặt
| Mã FR | Yêu cầu | Actor | Ưu tiên | Phụ trách | Tiêu chí nghiệm thu | Trạng thái |
|---|---|---|---|---|---|---|
| FR47 | Tính tổng tiền đơn hàng | HT | P1 | Linh | Tổng tiền bằng tạm tính trừ giảm giá cộng phí giao hàng | Chưa nghiệm thu |
| FR48 | Tạo đơn hàng nhiều sản phẩm | C,HT | P1 | Linh | Lưu đơn, chi tiết, mã giảm giá và dữ liệu liên quan trong transaction | Chưa nghiệm thu |
| FR49 | Kiểm soát tồn kho khi đặt hàng | HT | P1 | Linh | Không bán vượt tồn, rollback khi thất bại, ngăn tạo đơn trùng | Chưa nghiệm thu |
| FR50 | Xem lịch sử đơn hàng | C | P1 | Linh | Chỉ hiển thị đơn thuộc tài khoản hiện tại | Chưa nghiệm thu |
| FR51 | Xem chi tiết đơn hàng | C | P1 | Linh | Kiểm tra quyền sở hữu và hiển thị dữ liệu tại thời điểm đặt | Chưa nghiệm thu |
| FR52 | Theo dõi trạng thái đơn hàng | C | P1 | Linh | Hiển thị trạng thái hiện tại và các thay đổi hợp lệ | Chưa nghiệm thu |
| FR53 | Hủy đơn hàng | C | P1 | Linh | Chỉ cho khách hủy đơn của mình khi đang chờ xác nhận | Chưa nghiệm thu |
| FR54 | Hoàn tồn kho và lượt sử dụng mã | HT | P2 | Linh | Hoàn đúng số lượng, đúng điều kiện và không thực hiện trùng | Chưa nghiệm thu |
| FR55 | Thanh toán tiền mặt | C,A | P1 | Linh | Lưu phương thức, theo dõi trạng thái và xác nhận khi thực tế đã nhận tiền | Chưa nghiệm thu |

### 2.7. MoMo, đối soát và hoàn tiền
| Mã FR | Yêu cầu | Actor | Ưu tiên | Phụ trách | Tiêu chí nghiệm thu | Trạng thái |
|---|---|---|---|---|---|---|
| FR56 | Khởi tạo giao dịch MoMo | C,HT | P1 | Lũy | Tạo giao dịch từ đơn đã lưu, số tiền lấy từ CSDL | Chưa nghiệm thu |
| FR57 | Chuyển hướng thanh toán | C,MM | P1 | Lũy | Chuyển đến URL thanh toán hợp lệ do MoMo trả về | Chưa nghiệm thu |
| FR58 | Tiếp nhận kết quả return | C,MM | P1 | Lũy | Hiển thị kết quả hoặc trạng thái chờ xác minh, không tự xác nhận đã thanh toán | Chưa nghiệm thu |
| FR59 | Tiếp nhận và xác minh IPN | MM,HT | P1 | Lũy | Kiểm tra chữ ký, mã giao dịch, mã đơn và số tiền | Chưa nghiệm thu |
| FR60 | Truy vấn và đối soát giao dịch | HT,A | P2 | Lũy | Đối chiếu trạng thái với API MoMo khi kết quả chưa rõ ràng | Chưa nghiệm thu |
| FR61 | Cập nhật trạng thái thanh toán | HT | P1 | Lũy | Chỉ cập nhật thành công khi có kết quả được xác minh | Chưa nghiệm thu |
| FR62 | Lưu lịch sử giao dịch | HT,A | P1 | Lũy | Lưu thông tin các lần thanh toán, mã tham chiếu và kết quả | Chưa nghiệm thu |
| FR63 | Xử lý thanh toán thất bại hoặc hết hạn | HT | P2 | Lũy | Kiểm tra trạng thái cổng thanh toán trước khi hủy đơn hết hạn | Chưa nghiệm thu |
| FR64 | Xử lý hoàn tiền | A,HT,MM | P2 | Lũy | Ghi nhận yêu cầu, giới hạn số tiền hoàn và xác minh kết quả thực tế | Chưa nghiệm thu |
| FR65 | Ngăn xử lý giao dịch trùng | HT | P2 | Lũy | IPN lặp lại không gây ghi nhận thanh toán, hoàn tiền hoặc thay đổi tồn kho nhiều lần | Chưa nghiệm thu |

### 2.8. Quản trị và thống kê
| Mã FR | Yêu cầu | Actor | Ưu tiên | Phụ trách | Tiêu chí nghiệm thu | Trạng thái |
|---|---|---|---|---|---|---|
| FR66 | Phân quyền quản trị | A,HT | P1 | Sang | Customer và Guest không truy cập được chức năng Admin | Chưa nghiệm thu |
| FR67 | Quản lý danh mục | A | P1 | Sang | Xem, thêm, sửa, xóa hoặc ngừng hoạt động theo ràng buộc | Chưa nghiệm thu |
| FR68 | Quản lý danh sách sản phẩm | A | P1 | Sang | Xem, tìm kiếm và lọc sản phẩm trong quản trị | Chưa nghiệm thu |
| FR69 | Thêm sản phẩm | A | P1 | Sang | Kiểm tra mã, tên, danh mục, giá và tồn kho hợp lệ | Chưa nghiệm thu |
| FR70 | Cập nhật sản phẩm | A | P1 | Sang | Cập nhật dữ liệu đúng quy tắc, không làm sai lịch sử đơn hàng | Chưa nghiệm thu |
| FR71 | Xóa hoặc ngừng kinh doanh sản phẩm | A | P1 | Sang | Không phá vỡ dữ liệu tham chiếu và lịch sử giao dịch | Chưa nghiệm thu |
| FR72 | Quản lý ảnh sản phẩm | A | P1 | Sang | Kiểm tra loại ảnh, kích thước, tên tệp và lưu trữ an toàn | Chưa nghiệm thu |
| FR73 | Quản lý học phần | A | P1 | Sang | CRUD học phần với mã học phần duy nhất | Chưa nghiệm thu |
| FR74 | Quản lý liên kết sản phẩm – học phần | A | P1 | Sang | Hỗ trợ nhiều-nhiều, không tạo liên kết trùng | Chưa nghiệm thu |
| FR75 | Quản lý mã giảm giá | A | P1 | Sang | CRUD mã theo loại, giá trị, hiệu lực và giới hạn sử dụng | Chưa nghiệm thu |
| FR76 | Quản lý khu ký túc xá | A | P1 | Sang | CRUD khu KTX và mức phí, bảo toàn dữ liệu đơn hàng cũ | Chưa nghiệm thu |
| FR77 | Quản lý cấu hình giao hàng | A | P1 | Sang | Cập nhật phí, giới hạn khoảng cách và tọa độ cửa hàng hợp lệ | Chưa nghiệm thu |
| FR78 | Quản lý danh sách và chi tiết đơn hàng | A | P1 | Sang | Xem, tìm kiếm, lọc và kiểm tra thông tin đơn | Chưa nghiệm thu |
| FR79 | Cập nhật trạng thái đơn hàng | A | P1 | Sang | Chỉ cho phép chuyển trạng thái hợp lệ, kiểm tra thanh toán | Chưa nghiệm thu |
| FR80 | Hủy đơn và xử lý tồn kho | A | P1 | Sang | Ghi lý do hủy, xử lý hoàn kho đúng điều kiện và ghi lịch sử | Chưa nghiệm thu |
| FR81 | Quản lý giao dịch và đối soát | A | P1 | Sang | Xem giao dịch, kiểm tra kết quả và phối hợp xử lý hoàn tiền | Chưa nghiệm thu |
| FR82 | Xử lý dữ liệu trùng và ràng buộc tham chiếu | A,HT | P1 | Sang | Xử lý lỗi 1062, 1451 phù hợp, không làm lộ lỗi SQL | Chưa nghiệm thu |
| FR83 | Hiển thị tổng quan doanh thu | A | P1 | Sang | Tính doanh thu theo đơn hoàn tất và thanh toán hợp lệ | Chưa nghiệm thu |
| FR84 | Thống kê số lượng đơn hàng | A | P1 | Sang | Hiển thị số đơn theo dữ liệu và điều kiện thống kê | Chưa nghiệm thu |
| FR85 | Cảnh báo tồn kho thấp | A | P2 | Sang | Liệt kê sản phẩm có tồn kho không vượt ngưỡng mặc định 5 | Chưa nghiệm thu |
| FR86 | Thống kê doanh thu ngày và tháng | A | P1 | Sang | Tổng hợp đúng thời điểm hoàn tất theo giờ Việt Nam | Chưa nghiệm thu |
| FR87 | Thống kê sản phẩm bán chạy | A | P1 | Sang | Xếp theo tổng số lượng bán từ đơn hoàn tất | Chưa nghiệm thu |
| FR88 | Lọc thời gian và hiển thị biểu đồ | A | P2 | Sang | Lọc khoảng thời gian hợp lệ, biểu đồ Chart.js khớp dữ liệu thống kê | Chưa nghiệm thu |

### 2.9. REST JSON API
| Mã FR | Yêu cầu | Actor | Ưu tiên | Phụ trách | Tiêu chí nghiệm thu | Trạng thái |
|---|---|---|---|---|---|---|
| FR89 | API danh sách sản phẩm | G,C | P1 | Lũy | Trả JSON, hỗ trợ tìm kiếm, lọc, sắp xếp và phân trang | Chưa nghiệm thu |
| FR90 | API chi tiết sản phẩm | G,C | P1 | Lũy | Trả dữ liệu đúng sản phẩm; HTTP 404 nếu không tìm thấy | Chưa nghiệm thu |
| FR91 | API giỏ hàng | G,C | P1 | Linh | Xem, thêm, sửa, xóa sản phẩm và xử lý mã giảm giá theo hợp đồng API | Chưa nghiệm thu |
| FR92 | API đánh giá sản phẩm | G,C | P1 | Trâm | Đọc, gửi và chỉnh sửa đánh giá theo quyền; trả mã HTTP phù hợp | Chưa nghiệm thu |
| FR93 | API thống kê quản trị | A | P1 | Sang | Chỉ Admin truy cập, trả dữ liệu thống kê theo khoảng thời gian | Chưa nghiệm thu |

### 2.10. Fetch API
| Mã FR | Yêu cầu | Actor | Ưu tiên | Phụ trách | Tiêu chí nghiệm thu | Trạng thái |
|---|---|---|---|---|---|---|
| FR94 | Tìm kiếm sản phẩm bằng Fetch | G,C | P2 | Lũy | Cập nhật kết quả tìm kiếm từ JSON mà không tải lại toàn trang | Chưa nghiệm thu |
| FR95 | Cập nhật giỏ hàng bằng Fetch | G,C | P2 | Linh | Cập nhật số lượng, xóa sản phẩm và tổng tiền mà không tải lại toàn trang | Chưa nghiệm thu |
| FR96 | Gửi đánh giá bằng Fetch | C | P2 | Trâm | Gửi đánh giá, hiển thị kết quả và cập nhật điểm trung bình từ JSON | Chưa nghiệm thu |

## 3. Tổng hợp
| Thành viên | P1 | P2 | Tổng |
|---|---:|---:|---:|
| Lũy | 15 | 8 | 23 |
| Linh | 23 | 6 | 29 |
| Trâm | 12 | 8 | 20 |
| Sang | 22 | 2 | 24 |
| Tổng | 72 | 24 | 96 |
## 4. Hiệu chỉnh RF01–RF08
- RF01: FR08 dùng dữ liệu hiện có, không thêm phân hệ đề xuất.
- RF02: FR20 gộp gửi và sửa đánh giá.
- RF03: FR14 gộp sắp xếp và phân trang.
- RF04: FR40 kiểm tra trước checkout; FR48–FR49 bắt buộc kiểm tra lại mã và tồn kho trong transaction.
- RF05: FR54 phải triển khai cùng luồng hủy đơn; hoàn kho khi đủ điều kiện.
- RF06: FR65 phải triển khai cùng IPN.
- RF07: Linh xây dựng nghiệp vụ tiền mặt; Sang sử dụng qua quản trị.
- RF08: Lũy xây dựng Service hoàn tiền; Sang phụ trách giao diện và thao tác quản trị.
FR94–FR96 có phương án form HTML hoặc điều hướng khi tắt JavaScript.
## 5. Hợp đồng tích hợp
| Mã | FR liên quan | Nội dung |
|---|---|---|
| IC01 | FR02, FR30 | Hợp nhất giỏ hàng |
| IC02 | FR42–FR47 | Tính phí giao hàng |
| IC03 | FR48, FR56 | Khởi tạo MoMo sau khi lưu đơn |
| IC04 | FR53–FR54, FR64 | Yêu cầu hoàn tiền |
| IC05 | FR52, FR79–FR80 | Chuyển trạng thái đơn |
| IC06 | FR49, FR70, FR80 | Biến động tồn kho |
| IC07 | FR21, FR48, FR52 | Điều kiện đánh giá |
| IC08 | FR17–FR18 | Sản phẩm liên quan |
| IC09 | FR15, FR22 | Điểm đánh giá |
| IC10 | FR53–FR54, FR63 | Hủy đơn hết hạn |
## 6. Nghiệm thu
Đối chiếu với BR, NFR, UC, schema và hợp đồng tích hợp. Chỉ ghi Pass khi có minh chứng kiểm thử thực tế.

## 7. Hiệu chỉnh truy vết và ưu tiên V2

- CL01–CL03: UC13/FR90, UC29/FR56, UC34/FR79 là phụ thuộc liên phân hệ; giữ nguyên chủ sở hữu FR và UC.
- CL21–CL22: FR54 cùng luồng hủy đơn FR53; FR65 cùng luồng IPN FR59–FR61. Không trì hoãn tính toàn vẹn vì nhãn P2.
- CL23–CL24: FR85, FR88 hoàn thành trước nghiệm thu; ít nhất hai trong FR94–FR96 phải hoạt động Fetch JSON, mục tiêu hoàn thành cả ba.
- CL25: FR23 áp dụng validation, bảo mật và lưu dữ liệu; không bổ sung BR riêng.
- Đơn 0 đồng, hoàn kho sau trả hàng, đối soát và hoàn tiền tuân thủ BR và IC tương ứng.
