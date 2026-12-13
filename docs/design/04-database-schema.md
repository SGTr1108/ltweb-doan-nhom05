# Database Schema LTW01 — baseline triển khai (chưa khóa vật lý)

Nguồn: up.docx (E07–E21), 5.2.6.11 Markdown, quyết định đã duyệt E01–E06 được khôi phục từ trao đổi. Không phải migration đã chạy. 260 cột dự kiến; 33 FK. Xem 03-erd.md.

MariaDB InnoDB, utf8mb4_unicode_ci dự kiến; UTC, VND nguyên.

## E01 — users

| Cột | Kiểu | NULL | DEFAULT / khóa |
|---|---|---|---|
| id | BIGINT UNSIGNED | Không | AI |
| name | VARCHAR(100) | Không | — |
| email | VARCHAR(255) | Không | UK |
| email_verified_at | TIMESTAMP | Có | NULL |
| password | VARCHAR(255) | Không | — |
| so_dien_thoai | VARCHAR(15) | Có | NULL |
| vai_tro | VARCHAR(20) | Không | customer |
| trang_thai | VARCHAR(20) | Không | hoat_dong |
| remember_token | VARCHAR(100) | Có | NULL |
| created_at | TIMESTAMP | Có | NULL |
| updated_at | TIMESTAMP | Có | NULL |

## E02 — dia_chi

| Cột | Kiểu | NULL | DEFAULT / khóa |
|---|---|---|---|
| id | BIGINT UNSIGNED | Không | AI |
| user_id | BIGINT UNSIGNED | Không | FK |
| ten_nguoi_nhan | VARCHAR(100) | Không | — |
| so_dien_thoai | VARCHAR(15) | Không | — |
| dia_chi_chi_tiet | VARCHAR(255) | Không | — |
| phuong_xa | VARCHAR(100) | Không | — |
| tinh_thanh | VARCHAR(100) | Không | — |
| vi_do | DECIMAL(10,7) | Có | NULL |
| kinh_do | DECIMAL(10,7) | Có | NULL |
| la_mac_dinh | BOOLEAN | Không | false |
| user_mac_dinh_id | BIGINT UNSIGNED | Có | GENERATED |
| created_at | TIMESTAMP | Có | NULL |
| updated_at | TIMESTAMP | Có | NULL |

## E03 — danh_muc

| Cột | Kiểu | NULL | DEFAULT / khóa |
|---|---|---|---|
| id | BIGINT UNSIGNED | Không | AI |
| ten | VARCHAR(100) | Không | UK |
| slug | VARCHAR(150) | Không | UK |
| mo_ta | TEXT | Có | NULL |
| trang_thai | VARCHAR(20) | Không | hoat_dong |
| created_at | TIMESTAMP | Có | NULL |
| updated_at | TIMESTAMP | Có | NULL |

## E04 — san_pham

| Cột | Kiểu | NULL | DEFAULT / khóa |
|---|---|---|---|
| id | BIGINT UNSIGNED | Không | AI |
| danh_muc_id | BIGINT UNSIGNED | Không | FK |
| ma_san_pham | VARCHAR(30) | Không | UK |
| ten | VARCHAR(255) | Không | — |
| slug | VARCHAR(255) | Không | UK |
| mo_ta | TEXT | Có | NULL |
| gia_ban | BIGINT UNSIGNED | Không | — |
| so_luong_ton | INT UNSIGNED | Không | 0 |
| hinh_anh | VARCHAR(255) | Có | NULL |
| tac_gia | VARCHAR(255) | Có | NULL |
| nha_xuat_ban | VARCHAR(150) | Có | NULL |
| trang_thai | VARCHAR(20) | Không | hoat_dong |
| created_at | TIMESTAMP | Có | NULL |
| updated_at | TIMESTAMP | Có | NULL |

## E05 — hoc_phan

| Cột | Kiểu | NULL | DEFAULT / khóa |
|---|---|---|---|
| id | BIGINT UNSIGNED | Không | AI |
| ma_hoc_phan | VARCHAR(30) | Không | UK |
| ten | VARCHAR(150) | Không | — |
| mo_ta | TEXT | Có | NULL |
| trang_thai | VARCHAR(20) | Không | hoat_dong |
| created_at | TIMESTAMP | Có | NULL |
| updated_at | TIMESTAMP | Có | NULL |

## E06 — san_pham_hoc_phan

| Cột | Kiểu | NULL | DEFAULT / khóa |
|---|---|---|---|
| san_pham_id | BIGINT UNSIGNED | Không | PK,FK |
| hoc_phan_id | BIGINT UNSIGNED | Không | PK,FK |
| created_at | TIMESTAMP | Có | NULL |
| updated_at | TIMESTAMP | Có | NULL |

E01: CHECK vai_tro, trang_thai. E02: CHECK boolean, cặp tọa độ; UNIQUE user_mac_dinh_id generated CASE WHEN la_mac_dinh=1 THEN user_id ELSE NULL END; index(user_id,la_mac_dinh). E03/E05: CHECK trạng thái. E04: CHECK gia_ban>0, tồn không âm, trạng thái; index(danh_muc_id,trang_thai,gia_ban), (trang_thai,gia_ban), (trang_thai,created_at), (so_luong_ton). E06 PK ghép và index đảo. E01–E06 cần đối chiếu nguồn nguyên văn khi có.

## E07 — gio_hang

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT | Khóa |
| --- | --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | PK |
| 2 | user_id | BIGINT UNSIGNED | Không | — | FK, UK |
| 3 | created_at | TIMESTAMP | Có | NULL | — |
| 4 | updated_at | TIMESTAMP | Có | NULL | — |

| Mã | Constraint | Loại |
| --- | --- | --- |
| GH01 | PRIMARY(id) | PK |
| GH02 | fk_gio_hang_user | FK |
| GH03 | gio_hang_user_id_unique | UNIQUE |

## E08 — chi_tiet_gio_hang

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT | Khóa |
| --- | --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | PK |
| 2 | gio_hang_id | BIGINT UNSIGNED | Không | — | FK |
| 3 | san_pham_id | BIGINT UNSIGNED | Không | — | FK |
| 4 | so_luong | INT UNSIGNED | Không | 1 | — |
| 5 | created_at | TIMESTAMP | Có | NULL | — |
| 6 | updated_at | TIMESTAMP | Có | NULL | — |

| Mã | Constraint | Loại |
| --- | --- | --- |
| CTGH01 | PRIMARY(id) | PK |
| CTGH02 | fk_ctgh_gio_hang | FK |
| CTGH03 | fk_ctgh_san_pham | FK |
| CTGH04 | UNIQUE(gio_hang_id, san_pham_id) | UNIQUE |
| CTGH05 | CHECK(so_luong > 0) | CHECK |

## E09 — ma_giam_gia

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT | Khóa |
| --- | --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | PK |
| 2 | ma | VARCHAR(30) | Không | — | UK |
| 3 | ten | VARCHAR(150) | Không | — | — |
| 4 | mo_ta | TEXT | Có | NULL | — |
| 5 | loai_giam_gia | VARCHAR(20) | Không | — | — |
| 6 | gia_tri | BIGINT UNSIGNED | Không | — | — |
| 7 | gia_tri_don_toi_thieu | BIGINT UNSIGNED | Không | 0 | — |
| 8 | giam_toi_da | BIGINT UNSIGNED | Có | NULL | — |
| 9 | gioi_han_su_dung | INT UNSIGNED | Có | NULL | — |
| 10 | bat_dau_at | DATETIME | Không | — | — |
| 11 | ket_thuc_at | DATETIME | Không | — | — |
| 12 | trang_thai | VARCHAR(20) | Không | hoat_dong | — |
| 13 | created_at | TIMESTAMP | Có | NULL | — |
| 14 | updated_at | TIMESTAMP | Có | NULL | — |

| Giá trị DB | Enum case | Ý nghĩa |
| --- | --- | --- |
| phan_tram | PHAN_TRAM | Giảm theo phần trăm |
| co_dinh | CO_DINH | Giảm số tiền cố định |

| Mã | Constraint | Loại |
| --- | --- | --- |
| MGG01 | PRIMARY(id) | PK |
| MGG02 | ma_giam_gia_ma_unique | UNIQUE |
| MGG03 | chk_mgg_loai_gia_tri | CHECK |
| MGG04 | chk_mgg_don_toi_thieu | CHECK |
| MGG05 | chk_mgg_gioi_han | CHECK |
| MGG06 | chk_mgg_thoi_gian | CHECK |
| MGG07 | chk_mgg_trang_thai | CHECK |

| Index | Cột | Mục đích |
| --- | --- | --- |
| PRIMARY | id | Định danh |
| UNIQUE | ma | Tìm mã khi áp dụng |
| idx_mgg_tt_ket_thuc | trang_thai, ket_thuc_at | Lọc mã trong quản trị |

## E10 — su_dung_ma

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT | Khóa |
| --- | --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | PK |
| 2 | ma_giam_gia_id | BIGINT UNSIGNED | Không | — | FK |
| 3 | user_id | BIGINT UNSIGNED | Không | — | FK |
| 4 | don_hang_id | BIGINT UNSIGNED | Có | NULL | FK đề xuất |
| 5 | trang_thai | VARCHAR(20) | Không | — | — |
| 6 | giu_cho_at | DATETIME | Có | NULL | — |
| 7 | su_dung_at | DATETIME | Có | NULL | — |
| 8 | giai_phong_at | DATETIME | Có | NULL | — |
| 9 | created_at | TIMESTAMP | Có | NULL | — |
| 10 | updated_at | TIMESTAMP | Có | NULL | — |

| Mã | Constraint | Loại |
| --- | --- | --- |
| SDM01 | PRIMARY(id) | PK |
| SDM02 | fk_sdm_ma_giam_gia | FK |
| SDM03 | fk_sdm_user | FK |
| SDM04 | fk_sdm_don_hang | FK đề xuất |
| SDM05 | UNIQUE(ma_giam_gia_id, user_id) | UNIQUE |
| SDM06 | chk_sdm_trang_thai | CHECK |
| SDM07 | chk_sdm_du_lieu_trang_thai | CHECK |

| Index | Cột |
| --- | --- |
| PRIMARY | id |
| UNIQUE | ma_giam_gia_id, user_id |
| idx_sdm_ma_tt | ma_giam_gia_id, trang_thai |
| idx_sdm_user | user_id |
| idx_sdm_don_hang | don_hang_id |

| Giá trị DB | Ý nghĩa |
| --- | --- |
| giu_cho | Lượt giảm giá đang gắn với đơn hàng chưa hoàn tất |
| da_su_dung | Lượt giảm giá đã được sử dụng chính thức |
| da_giai_phong | Lượt giữ đã được giải phóng hợp lệ |

| Trạng thái | don_hang_id | giu_cho_at | su_dung_at | giai_phong_at |
| --- | --- | --- | --- | --- |
| giu_cho | Có | Có | NULL | NULL |
| da_su_dung | Có | Có | Có | NULL |
| da_giai_phong | Có | Có | NULL | Có |

## E11 — don_hang_ma_giam_gia

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT | Khóa |
| --- | --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | PK |
| 2 | don_hang_id | BIGINT UNSIGNED | Không | — | FK |
| 3 | ma_giam_gia_id | BIGINT UNSIGNED | Không | — | FK |
| 4 | ma_snapshot | VARCHAR(30) | Không | — | — |
| 5 | ten_snapshot | VARCHAR(150) | Không | — | — |
| 6 | loai_giam_gia | VARCHAR(20) | Không | — | UK kết hợp |
| 7 | gia_tri_snapshot | BIGINT UNSIGNED | Không | — | — |
| 8 | don_toi_thieu_snapshot | BIGINT UNSIGNED | Không | — | — |
| 9 | giam_toi_da_snapshot | BIGINT UNSIGNED | Có | NULL | — |
| 10 | co_so_tinh_giam | BIGINT UNSIGNED | Không | — | — |
| 11 | so_tien_giam | BIGINT UNSIGNED | Không | — | — |
| 12 | created_at | TIMESTAMP | Có | NULL | — |
| 13 | updated_at | TIMESTAMP | Có | NULL | — |

| Mã | Constraint | Loại |
| --- | --- | --- |
| DHMG01 | PRIMARY(id) | PK |
| DHMG02 | fk_dhmg_don_hang | FK |
| DHMG03 | fk_dhmg_ma_giam_gia | FK |
| DHMG04 | UNIQUE(don_hang_id, loai_giam_gia) | UNIQUE |
| DHMG05 | UNIQUE(don_hang_id, ma_giam_gia_id) | UNIQUE |
| DHMG06 | chk_dhmg_loai_giam_gia | CHECK |
| DHMG07 | chk_dhmg_so_tien_giam | CHECK |
| DHMG08 | chk_dhmg_gia_tri_snapshot | CHECK |

| Mã kiểm tra | Điều kiện |
| --- | --- |
| V01 | Customer đã đăng nhập |
| V02 | Tài khoản đang hoạt động |
| V03 | Giỏ hàng không rỗng |
| V04 | Mã tồn tại |
| V05 | Mã đang hoạt động |
| V06 | Trong thời gian hiệu lực |
| V07 | Đạt giá trị đơn tối thiểu |
| V08 | Còn lượt sử dụng |
| V09 | Tài khoản chưa chiếm dụng hoặc sử dụng mã |
| V10 | Không vượt một mã mỗi loại |
| V11 | Mã tạo ra số tiền giảm dương |
| V12 | Giá và sản phẩm trong giỏ còn hợp lệ |

## E12 — don_hang

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT | Khóa |
| --- | --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | PK |
| 2 | user_id | BIGINT UNSIGNED | Không | — | FK |
| 3 | ma_don_hang | VARCHAR(32) | Không | — | UK |
| 4 | idempotency_key | CHAR(36) | Không | — | UK kết hợp |
| 5 | request_hash | CHAR(64) | Không | — | — |

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT |
| --- | --- | --- | --- | --- |
| 6 | ten_nguoi_nhan | VARCHAR(150) | Không | — |
| 7 | so_dien_thoai_nhan | VARCHAR(20) | Không | — |
| 8 | hinh_thuc_nhan_hang | VARCHAR(30) | Không | — |
| 9 | dia_chi_nhan_snapshot | VARCHAR(500) | Không | — |
| 10 | ten_khu_ky_tuc_xa_snapshot | VARCHAR(150) | Có | NULL |
| 11 | vi_do_giao_hang | DECIMAL(10,7) | Có | NULL |
| 12 | kinh_do_giao_hang | DECIMAL(10,7) | Có | NULL |
| 13 | khoang_cach_met | INT UNSIGNED | Có | NULL |
| 14 | cau_hinh_giao_hang_snapshot | JSON | Có | NULL |
| 15 | ghi_chu_khach_hang | VARCHAR(500) | Có | NULL |

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT |
| --- | --- | --- | --- | --- |
| 16 | tong_tien_hang | BIGINT UNSIGNED | Không | — |
| 17 | giam_gia_phan_tram | BIGINT UNSIGNED | Không | 0 |
| 18 | giam_gia_co_dinh | BIGINT UNSIGNED | Không | 0 |
| 19 | tong_giam_gia | BIGINT UNSIGNED | Không | 0 |
| 20 | phi_giao_hang | BIGINT UNSIGNED | Không | 0 |
| 21 | tong_thanh_toan | BIGINT UNSIGNED | Không | — |

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT |
| --- | --- | --- | --- | --- |
| 22 | trang_thai | VARCHAR(30) | Không | cho_xac_nhan |
| 23 | phuong_thuc_thanh_toan | VARCHAR(30) | Không | — |
| 24 | trang_thai_thanh_toan | VARCHAR(30) | Không | chua_thanh_toan |
| 25 | giao_dich_duoc_chap_nhan_id | BIGINT UNSIGNED | Có | NULL |

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT |
| --- | --- | --- | --- | --- |
| 26 | het_han_thanh_toan_at | DATETIME | Có | NULL |
| 27 | da_thanh_toan_at | DATETIME | Có | NULL |
| 28 | xac_nhan_at | DATETIME | Có | NULL |
| 29 | bat_dau_giao_at | DATETIME | Có | NULL |
| 30 | hoan_tat_at | DATETIME | Có | NULL |
| 31 | huy_at | DATETIME | Có | NULL |
| 32 | xac_nhan_tra_hang_at | DATETIME | Có | NULL |
| 33 | hoan_ton_at | DATETIME | Có | NULL |

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT |
| --- | --- | --- | --- | --- |
| 34 | ly_do_huy | VARCHAR(500) | Có | NULL |
| 35 | nguoi_xac_nhan_tra_hang_id | BIGINT UNSIGNED | Có | NULL |
| 36 | created_at | TIMESTAMP | Có | NULL |
| 37 | updated_at | TIMESTAMP | Có | NULL |

| Giá trị DB | Hiển thị | Ý nghĩa |
| --- | --- | --- |
| cho_xac_nhan | Chờ xác nhận | Đơn đã được tạo |
| dang_chuan_bi | Đang chuẩn bị | Admin đang chuẩn bị hàng |
| san_sang | Sẵn sàng nhận | Đơn nhận tại cửa hàng đã sẵn sàng |
| dang_giao | Đang giao | Đơn giao hàng đã xuất giao |
| hoan_tat | Hoàn tất | Đã hoàn thành nghĩa vụ giao nhận và thanh toán |
| da_huy | Đã hủy | Đơn đã bị hủy hợp lệ |

| Giá trị | Ý nghĩa |
| --- | --- |
| cod | Thanh toán khi nhận hàng |
| momo | Thanh toán trực tuyến MoMo |
| khong_can_thanh_toan | Tổng thanh toán bằng 0 |

| Giá trị | Ý nghĩa |
| --- | --- |
| chua_thanh_toan | Chưa thu tiền |
| dang_xu_ly | Đang xử lý hoặc chưa xác định kết quả |
| da_thanh_toan | Đã xác nhận thanh toán hợp lệ |
| that_bai | Thanh toán thất bại đã được xác định |
| cho_hoan_tien | Có nghĩa vụ hoàn tiền chưa hoàn tất |
| da_hoan_tien | Đã hoàn thành nghĩa vụ hoàn tiền |
| khong_can_thanh_toan | Đơn không phát sinh số tiền phải trả |

| Mã | Constraint | Loại |
| --- | --- | --- |
| DH01 | PRIMARY(id) | PK |
| DH02 | fk_dh_user | FK |
| DH03 | fk_dh_giao_dich_chap_nhan | FK đề xuất |
| DH04 | fk_dh_nguoi_xac_nhan_tra | FK đề xuất |
| DH05 | UNIQUE(ma_don_hang) | UNIQUE |
| DH06 | UNIQUE(user_id, idempotency_key) | UNIQUE |
| DH07 | UNIQUE(giao_dich_duoc_chap_nhan_id) | UNIQUE đề xuất |

| Mã | Nội dung kiểm tra |
| --- | --- |
| DH08 | Trạng thái đơn thuộc tập giá trị hợp lệ |
| DH09 | Phương thức thanh toán hợp lệ |
| DH10 | Trạng thái thanh toán hợp lệ |
| DH11 | Hình thức nhận hàng hợp lệ |
| DH12 | Tổng giảm giá bằng tổng hai loại giảm |
| DH13 | Tổng giảm giá không vượt tổng tiền hàng |
| DH14 | Tổng thanh toán đúng công thức |
| DH15 | Đơn 0 đồng sử dụng phương thức phù hợp |
| DH16 | Tọa độ hợp lệ và cùng có hoặc cùng NULL |
| DH17 | Đơn hoàn tất có thời điểm hoàn tất |
| DH18 | Đơn đã hủy có thời điểm và lý do hủy |
| DH19 | Xác nhận trả hàng có người thực hiện |
| DH20 | Hoàn tồn sau khi xuất giao phải có xác nhận trả hàng |

| Index | Cột | Mục đích |
| --- | --- | --- |
| idx_dh_user_created | user_id, created_at | Lịch sử đơn Customer |
| idx_dh_tt_created | trang_thai, created_at | Danh sách đơn Admin |
| idx_dh_tt_hoan_tat | trang_thai, hoan_tat_at | Thống kê doanh thu |
| idx_dh_tt_tt_expiry | trang_thai, trang_thai_thanh_toan, het_han_thanh_toan_at | Kiểm tra đơn hết hạn |
| idx_dh_created | created_at | Lọc đơn theo thời gian |

Hiệu chỉnh đã duyệt: thêm dia_chi_id và khu_ky_tuc_xa_id BIGINT UNSIGNED NULL DEFAULT NULL, FK R20/R21. R30 FK ghép thay FK đơn.

## E13 — chi_tiet_don

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT | Khóa |
| --- | --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | PK |
| 2 | don_hang_id | BIGINT UNSIGNED | Không | — | FK |
| 3 | san_pham_id | BIGINT UNSIGNED | Không | — | FK |
| 4 | ten_san_pham_snapshot | VARCHAR(255) | Không | — | — |
| 5 | hinh_anh_snapshot | VARCHAR(255) | Có | NULL | — |
| 6 | don_gia | BIGINT UNSIGNED | Không | — | — |
| 7 | so_luong | INT UNSIGNED | Không | — | — |
| 8 | thanh_tien | BIGINT UNSIGNED | Không | — | — |
| 9 | created_at | TIMESTAMP | Có | NULL | — |
| 10 | updated_at | TIMESTAMP | Có | NULL | — |

| Mã | Constraint |
| --- | --- |
| CTDH01 | PRIMARY(id) |
| CTDH02 | FK don_hang_id |
| CTDH03 | FK san_pham_id |
| CTDH04 | UNIQUE(don_hang_id, san_pham_id) |
| CTDH05 | CHECK(so_luong > 0) |
| CTDH06 | CHECK(don_gia > 0) |
| CTDH07 | CHECK(thanh_tien = don_gia * so_luong) |

| Index | Cột |
| --- | --- |
| UNIQUE | don_hang_id, san_pham_id |
| idx_ctdh_san_pham | san_pham_id |

RF05: UNIQUE(id,san_pham_id) hỗ trợ FK ghép E20.

## E14 — lich_su_trang_thai_don

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT | Khóa |
| --- | --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | PK |
| 2 | don_hang_id | BIGINT UNSIGNED | Không | — | FK |
| 3 | trang_thai_cu | VARCHAR(30) | Có | NULL | — |
| 4 | trang_thai_moi | VARCHAR(30) | Không | — | — |
| 5 | nguoi_thuc_hien_id | BIGINT UNSIGNED | Có | NULL | FK |
| 6 | nguon_thuc_hien | VARCHAR(20) | Không | — | — |
| 7 | ly_do | VARCHAR(500) | Có | NULL | — |
| 8 | ma_su_kien | VARCHAR(100) | Không | — | UK |
| 9 | created_at | TIMESTAMP | Không | CURRENT_TIMESTAMP | — |

| Giá trị đề xuất | Ý nghĩa |
| --- | --- |
| customer | Customer thực hiện |
| admin | Admin thực hiện |
| system | Service hoặc Scheduler thực hiện |

| Mã | Nội dung |
| --- | --- |
| LSD01 | PRIMARY(id) |
| LSD02 | FK don_hang_id |
| LSD03 | FK nguoi_thuc_hien_id |
| LSD04 | UNIQUE(ma_su_kien) |
| LSD05 | CHECK trạng thái cũ hợp lệ hoặc NULL |
| LSD06 | CHECK trạng thái mới hợp lệ |
| LSD07 | CHECK trạng thái mới khác trạng thái cũ |
| LSD08 | CHECK nguồn và người thực hiện phù hợp |

## E15 — bien_dong_ton_kho

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT | Khóa |
| --- | --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | PK |
| 2 | san_pham_id | BIGINT UNSIGNED | Không | — | FK |
| 3 | chi_tiet_don_hang_id | BIGINT UNSIGNED | Có | NULL | FK |
| 4 | loai_bien_dong | VARCHAR(30) | Không | — | — |
| 5 | so_luong_thay_doi | BIGINT SIGNED | Không | — | — |
| 6 | ton_truoc | INT UNSIGNED | Không | — | — |
| 7 | ton_sau | INT UNSIGNED | Không | — | — |
| 8 | ly_do | VARCHAR(500) | Không | — | — |
| 9 | nguoi_thuc_hien_id | BIGINT UNSIGNED | Có | NULL | FK |
| 10 | ma_nghiep_vu | VARCHAR(100) | Không | — | UK |
| 11 | created_at | TIMESTAMP | Không | CURRENT_TIMESTAMP | — |

| Giá trị | Dấu thay đổi | Ý nghĩa |
| --- | --- | --- |
| khoi_tao | Dương | Tồn kho ban đầu |
| ban_hang | Âm | Trừ tồn khi tạo đơn |
| hoan_ton | Dương | Hoàn tồn khi hủy hợp lệ |
| dieu_chinh | Âm hoặc dương | Admin điều chỉnh tồn |

| Mã | Nội dung |
| --- | --- |
| BDT01 | PRIMARY(id) |
| BDT02 | FK san_pham_id |
| BDT03 | FK chi_tiet_don_hang_id |
| BDT04 | FK nguoi_thuc_hien_id |
| BDT05 | UNIQUE(ma_nghiep_vu) |
| BDT06 | UNIQUE(chi_tiet_don_hang_id, loai_bien_dong) |
| BDT07 | CHECK loại biến động hợp lệ |
| BDT08 | CHECK số lượng thay đổi khác 0 |
| BDT09 | CHECK công thức tồn trước và tồn sau |
| BDT10 | CHECK dấu thay đổi phù hợp loại biến động |
| BDT11 | CHECK FK chi tiết đơn phù hợp loại biến động |

## E16 — khu_ky_tuc_xa

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT | Khóa |
| --- | --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | PK |
| 2 | ma_khu | VARCHAR(30) | Không | — | UK |
| 3 | ten_khu | VARCHAR(150) | Không | — | — |
| 4 | dia_chi | VARCHAR(500) | Không | — | — |
| 5 | phi_giao_hang | BIGINT UNSIGNED | Không | — | — |
| 6 | ghi_chu | VARCHAR(500) | Có | NULL | — |
| 7 | trang_thai | TINYINT UNSIGNED | Không | 1 | — |
| 8 | created_at | TIMESTAMP | Có | NULL | — |
| 9 | updated_at | TIMESTAMP | Có | NULL | — |

| Giá trị | Hiển thị | Hành vi |
| --- | --- | --- |
| 1 | Đang hỗ trợ | Customer có thể lựa chọn |
| 0 | Ngừng hỗ trợ | Không cho phép lựa chọn khi đặt đơn mới |

| Mã | Ràng buộc |
| --- | --- |
| KTX01 | PRIMARY KEY(id) |
| KTX02 | UNIQUE(ma_khu) |
| KTX03 | CHECK(phi_giao_hang >= 0) |
| KTX04 | CHECK(trang_thai IN (0, 1)) |

| Index | Cột | Mục đích |
| --- | --- | --- |
| PRIMARY | id | Truy vấn theo ID |
| uq_ktx_ma_khu | ma_khu | Chống trùng mã |
| idx_ktx_tt_ten | trang_thai, ten_khu | Lấy danh sách đang hỗ trợ |

## E17 — cau_hinh_giao_hang

| STT | Tên cột | Kiểu dữ liệu | NULL | DEFAULT |
| --- | --- | --- | --- | --- |
| 1 | id | TINYINT UNSIGNED | Không | 1 |
| 2 | ten_cua_hang | VARCHAR(150) | Không | — |
| 3 | dia_chi_cua_hang | VARCHAR(500) | Không | — |
| 4 | vi_do_cua_hang | DECIMAL(10,7) | Có | NULL |
| 5 | kinh_do_cua_hang | DECIMAL(10,7) | Có | NULL |
| 6 | phi_co_ban | BIGINT UNSIGNED | Không | 5000 |
| 7 | don_gia_moi_km | BIGINT UNSIGNED | Không | 3000 |
| 8 | phi_toi_thieu | BIGINT UNSIGNED | Không | 10000 |
| 9 | khoang_cach_toi_da_met | INT UNSIGNED | Không | 10000 |
| 10 | bat_giao_hang_ngoai | TINYINT UNSIGNED | Không | 0 |
| 11 | phien_ban | BIGINT UNSIGNED | Không | 1 |
| 12 | created_at | TIMESTAMP | Có | NULL |
| 13 | updated_at | TIMESTAMP | Có | NULL |

| Mã | Ràng buộc |
| --- | --- |
| CHGH01 | PRIMARY KEY(id) |
| CHGH02 | CHECK(id = 1) |
| CHGH03 | Vĩ độ thuộc khoảng −90 đến 90 |
| CHGH04 | Kinh độ thuộc khoảng −180 đến 180 |
| CHGH05 | Hai tọa độ cùng có giá trị hoặc cùng NULL |
| CHGH06 | Phí cơ bản không âm |
| CHGH07 | Đơn giá mỗi km lớn hơn 0 |
| CHGH08 | Phí tối thiểu không âm |
| CHGH09 | Khoảng cách tối đa lớn hơn 0 |
| CHGH10 | bat_giao_hang_ngoai thuộc 0 hoặc 1 |
| CHGH11 | Bật giao hàng ngoài phải có tọa độ cửa hàng |
| CHGH12 | Phiên bản lớn hơn hoặc bằng 1 |

## E18 — giao_dich_thanh_toan

| STT | Tên cột | Kiểu dữ liệu | NULL | Khóa |
| --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | PK |
| 2 | don_hang_id | BIGINT UNSIGNED | Không | FK |
| 3 | ma_giao_dich | VARCHAR(64) | Không | UK |
| 4 | phuong_thuc | VARCHAR(30) | Không | — |
| 5 | ma_yeu_cau | VARCHAR(64) | Không | UK |
| 6 | ma_don_cong_thanh_toan | VARCHAR(64) | Có | UK |
| 7 | ma_giao_dich_doi_tac | VARCHAR(100) | Có | — |
| 8 | so_tien_yeu_cau | BIGINT UNSIGNED | Không | — |
| 9 | so_tien_thuc_thu | BIGINT UNSIGNED | Không | — |
| 10 | trang_thai | VARCHAR(30) | Không | — |
| 11 | ma_ket_qua | VARCHAR(50) | Có | — |
| 12 | thong_diep_ket_qua | VARCHAR(500) | Có | — |
| 13 | url_thanh_toan | TEXT | Có | — |
| 14 | het_han_luc | DATETIME | Có | — |
| 15 | thanh_cong_luc | DATETIME | Có | — |
| 16 | xac_minh_luc | DATETIME | Có | — |
| 17 | nguon_xac_minh | VARCHAR(30) | Có | — |
| 18 | nguoi_xac_nhan_id | BIGINT UNSIGNED | Có | FK |
| 19 | du_lieu_doi_tac | JSON | Có | — |
| 20 | doi_soat_lan_cuoi_luc | DATETIME | Có | — |
| 21 | so_lan_doi_soat | INT UNSIGNED | Không | — |
| 22 | ly_do_bat_thuong | VARCHAR(500) | Có | — |
| 23 | created_at | TIMESTAMP | Có | — |
| 24 | updated_at | TIMESTAMP | Có | — |

| Thuộc tính | DEFAULT |
| --- | --- |
| id | AUTO_INCREMENT |
| so_tien_thuc_thu | 0 |
| trang_thai | khoi_tao |
| so_lan_doi_soat | 0 |
| Các cột nullable | NULL |
| Các cột bắt buộc còn lại | Service cung cấp |

| Giá trị | Ý nghĩa |
| --- | --- |
| khoi_tao | Đã tạo giao dịch nội bộ |
| dang_xu_ly | Đang chờ kết quả |
| thanh_cong | Đã xác minh thu tiền thành công |
| that_bai | Đã xác minh giao dịch thất bại |
| het_han | Đã hết thời hạn xử lý và có căn cứ xác định không thu tiền |
| can_doi_soat | Kết quả chưa rõ hoặc có mâu thuẫn |

| Constraint | Cột | Tham chiếu | ON DELETE |
| --- | --- | --- | --- |
| PRIMARY | id | — | — |
| fk_gd_don_hang | don_hang_id | E12.id | RESTRICT |
| fk_gd_nguoi_xac_nhan | nguoi_xac_nhan_id | E01.id | RESTRICT |

| Constraint | Cột |
| --- | --- |
| uq_gd_ma | ma_giao_dich |
| uq_gd_yeu_cau | ma_yeu_cau |
| uq_gd_ma_don_cong | ma_don_cong_thanh_toan |
| uq_gd_doi_tac | phuong_thuc, ma_giao_dich_doi_tac |

| Mã | Điều kiện |
| --- | --- |
| GD-C01 | Số tiền yêu cầu lớn hơn 0 |
| GD-C02 | Số tiền thực thu không âm |
| GD-C03 | Phương thức thuộc COD hoặc MoMo |
| GD-C04 | Trạng thái thuộc Enum hợp lệ |
| GD-C05 | Giao dịch thành công phải có số tiền thực thu lớn hơn 0 |
| GD-C06 | Giao dịch thành công phải có thời điểm xác minh |
| GD-C07 | Giao dịch thành công phải có nguồn xác minh |
| GD-C08 | COD thành công phải có người xác nhận |
| GD-C09 | MoMo thành công phải có định danh giao dịch đối tác |
| GD-C10 | Số lần đối soát không âm |

| Index | Cột | Mục đích |
| --- | --- | --- |
| idx_gd_don_tt | don_hang_id, trang_thai | Lấy giao dịch của đơn hàng |
| idx_gd_tt_het_han | trang_thai, het_han_luc | Tìm giao dịch cần kiểm tra |
| idx_gd_tt_doi_soat | trang_thai, doi_soat_lan_cuoi_luc | Scheduler đối soát |
| idx_gd_tao_luc | created_at | Danh sách giao dịch Admin |

RF03: UNIQUE(don_hang_id,id) hỗ trợ FK ghép E12. Nguồn xác minh admin/ipn/doi_soat là đề xuất chưa khóa.

## E19 — hoan_tien

| STT | Tên cột | Kiểu dữ liệu | NULL | Khóa |
| --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | PK |
| 2 | giao_dich_thanh_toan_id | BIGINT UNSIGNED | Không | FK |
| 3 | ma_hoan_tien | VARCHAR(64) | Không | UK |
| 4 | khoa_nghiep_vu | VARCHAR(100) | Không | UK |
| 5 | ma_yeu_cau | VARCHAR(64) | Không | UK |
| 6 | ma_hoan_tien_doi_tac | VARCHAR(100) | Có | UK |
| 7 | so_tien_yeu_cau | BIGINT UNSIGNED | Không | — |
| 8 | so_tien_da_hoan | BIGINT UNSIGNED | Không | — |
| 9 | ly_do | VARCHAR(500) | Không | — |
| 10 | loai_ly_do | VARCHAR(30) | Không | — |
| 11 | trang_thai | VARCHAR(30) | Không | — |
| 12 | nguoi_yeu_cau_id | BIGINT UNSIGNED | Có | FK |
| 13 | nguoi_xac_nhan_id | BIGINT UNSIGNED | Có | FK |
| 14 | ma_ket_qua | VARCHAR(50) | Có | — |
| 15 | thong_diep_ket_qua | VARCHAR(500) | Có | — |
| 16 | du_lieu_doi_tac | JSON | Có | — |
| 17 | yeu_cau_luc | DATETIME | Không | — |
| 18 | gui_doi_tac_luc | DATETIME | Có | — |
| 19 | hoan_thanh_luc | DATETIME | Có | — |
| 20 | xac_minh_luc | DATETIME | Có | — |
| 21 | doi_soat_lan_cuoi_luc | DATETIME | Có | — |
| 22 | so_lan_doi_soat | INT UNSIGNED | Không | — |
| 23 | created_at | TIMESTAMP | Có | — |
| 24 | updated_at | TIMESTAMP | Có | — |

| Thuộc tính | DEFAULT |
| --- | --- |
| id | AUTO_INCREMENT |
| so_tien_da_hoan | 0 |
| trang_thai | cho_xu_ly |
| so_lan_doi_soat | 0 |
| Các cột nullable | NULL |
| Các cột bắt buộc còn lại | Service cung cấp |

| Giá trị | Ý nghĩa |
| --- | --- |
| huy_don | Đơn hàng bị hủy sau khi đã thu tiền |
| thanh_toan_trung | Có thêm giao dịch thu tiền ngoài giao dịch được chấp nhận |
| thanh_cong_muon | Thanh toán thành công sau khi đơn hàng đã hủy |
| sai_so_tien | Số tiền thực thu không phù hợp nghĩa vụ thanh toán |

| Giá trị | Ý nghĩa |
| --- | --- |
| cho_xu_ly | Nghĩa vụ hoặc yêu cầu hoàn đã được ghi nhận |
| dang_xu_ly | Đã bắt đầu xử lý, chưa có kết quả cuối |
| can_doi_soat | Chưa xác định chắc chắn kết quả |
| thanh_cong | Đã xác minh hoàn tiền thành công |
| that_bai | Đã xác minh yêu cầu hoàn thất bại |

| Constraint | Cột | Tham chiếu |
| --- | --- | --- |
| fk_ht_giao_dich | giao_dich_thanh_toan_id | E18.id |
| fk_ht_nguoi_yeu_cau | nguoi_yeu_cau_id | E01.id |
| fk_ht_nguoi_xac_nhan | nguoi_xac_nhan_id | E01.id |

| Constraint | Cột |
| --- | --- |
| uq_ht_ma | ma_hoan_tien |
| uq_ht_nghiep_vu | khoa_nghiep_vu |
| uq_ht_yeu_cau | ma_yeu_cau |
| uq_ht_doi_tac | ma_hoan_tien_doi_tac |

| Mã | Điều kiện |
| --- | --- |
| HT-C01 | Số tiền yêu cầu hoàn lớn hơn 0 |
| HT-C02 | Số tiền đã hoàn không âm |
| HT-C03 | Số tiền đã hoàn không vượt số tiền yêu cầu |
| HT-C04 | Trạng thái thuộc Enum hợp lệ |
| HT-C05 | Loại lý do thuộc Enum hợp lệ |
| HT-C06 | Hoàn thành công phải có số tiền đã hoàn bằng số tiền yêu cầu |
| HT-C07 | Hoàn thành công phải có thời điểm xác minh |
| HT-C08 | Hoàn thành công phải có thời điểm hoàn thành |
| HT-C09 | Số lần đối soát không âm |

| Index | Cột |
| --- | --- |
| idx_ht_gd_tt | giao_dich_thanh_toan_id, trang_thai |
| idx_ht_tt_doi_soat | trang_thai, doi_soat_lan_cuoi_luc |
| idx_ht_tao_luc | created_at |

## E20 — danh_gia

| STT | Tên cột | Kiểu dữ liệu | NULL | Khóa |
| --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | PK |
| 2 | user_id | BIGINT UNSIGNED | Không | FK |
| 3 | san_pham_id | BIGINT UNSIGNED | Không | FK |
| 4 | chi_tiet_don_id | BIGINT UNSIGNED | Không | FK, UK |
| 5 | so_sao | TINYINT UNSIGNED | Không | — |
| 6 | noi_dung | TEXT | Có | — |
| 7 | created_at | TIMESTAMP | Có | — |
| 8 | updated_at | TIMESTAMP | Có | — |

| Thuộc tính | DEFAULT |
| --- | --- |
| id | AUTO_INCREMENT |
| noi_dung | NULL |
| created_at | Laravel quản lý |
| updated_at | Laravel quản lý |
| Các trường còn lại | Service cung cấp |

| Constraint | Cột | Tham chiếu | ON DELETE |
| --- | --- | --- | --- |
| PRIMARY | id | — | — |
| fk_dg_user | user_id | users.id | RESTRICT |
| fk_dg_san_pham | san_pham_id | san_pham.id | RESTRICT |
| fk_dg_chi_tiet_don | chi_tiet_don_id | chi_tiet_don.id | RESTRICT |

| Constraint | Cột |
| --- | --- |
| uq_dg_user_sp | user_id, san_pham_id |
| uq_dg_chi_tiet_don | chi_tiet_don_id |

| Mã | Điều kiện |
| --- | --- |
| DG-C01 | so_sao BETWEEN 1 AND 5 |

| Index | Cột | Mục đích |
| --- | --- | --- |
| idx_dg_sp_tao_luc | san_pham_id, created_at, id | Danh sách đánh giá sản phẩm |
| idx_dg_sp_sao | san_pham_id, so_sao | Tổng hợp điểm đánh giá |

RF05 thay FK đơn chi_tiet_don_id bằng FK ghép; giữ UNIQUE nghiệp vụ.

## E21 — lien_he

| STT | Tên cột | Kiểu dữ liệu | NULL | Khóa |
| --- | --- | --- | --- | --- |
| 1 | id | BIGINT UNSIGNED | Không | PK |
| 2 | user_id | BIGINT UNSIGNED | Có | FK |
| 3 | ho_ten | VARCHAR(100) | Không | — |
| 4 | email | VARCHAR(255) | Không | — |
| 5 | so_dien_thoai | VARCHAR(20) | Có | — |
| 6 | tieu_de | VARCHAR(200) | Không | — |
| 7 | noi_dung | TEXT | Không | — |
| 8 | trang_thai | VARCHAR(30) | Không | — |
| 9 | created_at | TIMESTAMP | Có | — |
| 10 | updated_at | TIMESTAMP | Có | — |

| Thuộc tính | DEFAULT |
| --- | --- |
| id | AUTO_INCREMENT |
| user_id | NULL |
| so_dien_thoai | NULL |
| trang_thai | moi |
| created_at | Laravel quản lý |
| updated_at | Laravel quản lý |

| Giá trị | Ý nghĩa |
| --- | --- |
| moi | Vừa tiếp nhận |
| dang_xu_ly | Đang xử lý |
| da_xu_ly | Đã xử lý |

| Constraint | Cột | Tham chiếu | ON DELETE |
| --- | --- | --- | --- |
| PRIMARY | id | — | — |
| fk_lh_user | user_id | users.id | SET NULL |

| Mã | Điều kiện |
| --- | --- |
| LH-C01 | trang_thai thuộc Enum hợp lệ |

| Index | Cột | Mục đích |
| --- | --- | --- |
| idx_lh_user | user_id | Truy xuất theo tài khoản |
| idx_lh_tt_tao_luc | trang_thai, created_at | Tra cứu dữ liệu theo trạng thái |

## Đối chiếu và triển khai

SDM07: theo ma trận trạng thái E10 ở trên; kiểm tra tái sử dụng và timestamp. Các CHECK mô tả cần chuyển SQL và chạy test. Không ép tổng CHECK 78 khi chưa đối chiếu. Không coi UNIQUE nullable là khóa ứng viên toàn phần. Snapshot, tổng tiền, tồn kho và generated column là ngoại lệ chuẩn hóa có kiểm soát.

## Phụ lục nguồn tổng hợp 5.2.6.11

Nội dung dưới đây giữ nguyên để truy vết DB256–290, RVK, DBX và transaction. Nếu mâu thuẫn, ưu tiên bảng chi tiết và hiệu chỉnh ở trên; không dùng số 258 hay 27 FK cũ làm baseline cuối.

# **BƯỚC 5.2.6.11 – RÀ SOÁT VÀ CHUẨN HÓA TOÀN BỘ DATABASE SCHEMA**

Chính thức hoàn thành **5.2.6.10 – Thiết kế Database Schema nhóm đánh giá và liên hệ E20–E21** về mặt thiết kế.

Như vậy, chúng ta đã thống nhất thiết kế sơ bộ toàn bộ 21 Entity của đồ án **LTW01 – Website bán sách và văn phòng phẩm cho sinh viên**, cùng các quyết định DB01–DB255.

Đây là bước kiểm tra chéo toàn bộ cơ sở dữ liệu trước khi xây dựng hai tài liệu thiết kế chính thức và chuẩn bị triển khai Migration trên Laravel.

Tiến độ 5.2.6

# **83,33%**

10/12 bước hoàn thành

Entity nghiệp vụ

# **21/21**

Đã thiết kế sơ bộ

Thuộc tính dự kiến

# **258**

Trước rà soát cuối

Test Case đề xuất

# **326**

Chưa thực thi

## **1. Mục tiêu và nguyên tắc rà soát**

Bước này không đơn thuần tổng hợp lại những nội dung đã thống nhất mà phải phát hiện và xử lý những điểm chưa nhất quán giữa các nhóm Entity.

Trọng tâm gồm:

- Chuẩn hóa 1NF, 2NF, 3NF và xác định khóa ứng viên.
- Kiểm tra quan hệ, Cardinality, PK, FK, UNIQUE và CHECK.
- Kiểm tra Snapshot, dữ liệu dẫn xuất và các Generated Column.
- Kiểm tra Enum, State Machine và tính nhất quán liên bảng.
- Kiểm tra Transaction, Concurrency, Idempotency và thứ tự khóa.
- Kiểm tra Index, Migration, rollback và Seeder.
- Tổng hợp các vấn đề cần kiểm chứng trước khi lập trình.

**Nguyên tắc:** Không tăng phạm vi chức năng, không bổ sung bảng nghiệp vụ tùy tiện, không thay đổi phân công thành viên và không tuyên bố kiểm thử thành công khi chưa chạy trên MariaDB thực tế.

# **2. Rà soát danh mục 21 Entity**

## **2.1. Danh mục bảng nghiệp vụ**

| Entity | Tên bảng                 | Phụ trách | Khóa chính |
| ------ | ------------------------ | --------- | ---------- |
| E01    | `users`                  | Trâm      | id         |
| E02    | `dia_chi`                | Trâm      | id         |
| E03    | `danh_muc`               | Lũy       | id         |
| E04    | `san_pham`               | Lũy       | id         |
| E05    | `hoc_phan`               | Lũy       | id         |
| E06    | `san_pham_hoc_phan`      | Lũy       | PK ghép    |
| E07    | `gio_hang`               | Linh      | id         |
| E08    | `chi_tiet_gio_hang`      | Linh      | id         |
| E09    | `ma_giam_gia`            | Linh      | id         |
| E10    | `su_dung_ma`             | Linh      | id         |
| E11    | `don_hang_ma_giam_gia`   | Linh      | id         |
| E12    | `don_hang`               | Linh      | id         |
| E13    | `chi_tiet_don`           | Linh      | id         |
| E14    | `lich_su_trang_thai_don` | Linh      | id         |
| E15    | `bien_dong_ton_kho`      | Linh      | id         |
| E16    | `khu_ky_tuc_xa`          | Trâm      | id         |
| E17    | `cau_hinh_giao_hang`     | Trâm      | id cố định |
| E18    | `giao_dich_thanh_toan`   | Lũy       | id         |
| E19    | `hoan_tien`              | Lũy       | id         |
| E20    | `danh_gia`               | Trâm      | id         |
| E21    | `lien_he`                | Trâm      | id         |

## **2.2. Đối chiếu số lượng thuộc tính**

Tài khoản và địa chỉ

E01–E02

24

Sản phẩm, danh mục, học phần

E03–E06

32

Giỏ hàng và mã giảm giá

E07–E11

47

Đơn hàng và tồn kho

E12–E15

67

Giao hàng

E16–E17

22

Thanh toán và hoàn tiền

E18–E19

48

Đánh giá và liên hệ

E20–E21

18

Tổng thuộc tính trước rà soát

# **258**

Phép cộng số lượng thuộc tính của bảy nhóm là chính xác:

\\[ 24+32+47+67+22+48+18=258 \\]

Tuy nhiên, đây mới là đối chiếu số lượng đã phê duyệt. Tôi chưa truy xuất lại được đầy đủ từng dòng Data Dictionary của tất cả các bước trước, nên chưa thể xác nhận rằng cả 258 thuộc tính đều đã được kiểm tra chính xác về tên cột, kiểu dữ liệu, NULL và DEFAULT.

Cần thực hiện đối chiếu cấp thuộc tính trước khi nghiệm thu hai tài liệu chính thức tại 5.2.6.12.

## **2.3. Phân công trách nhiệm**

Lũy

6 bảng

28,57%

Linh

9 bảng

42,86%

Trâm

6 bảng

28,57%

**Sang:** Review Migration, Constraint, Seeder tích hợp, quản trị dữ liệu và kiểm thử các chức năng Admin.

Không thay đổi phân công 6–9–6, 96 nhiệm vụ và tổng thời lượng 190,5 giờ.

# **3. Rà soát chuẩn hóa cơ sở dữ liệu**

## **3.1. Tiêu chuẩn áp dụng**

| Dạng chuẩn | Điều kiện kiểm tra                                                                     |
| ---------- | -------------------------------------------------------------------------------------- |
| 1NF        | Thuộc tính có giá trị nguyên tử, không chứa nhóm lặp                                   |
| 2NF        | Đạt 1NF và không có phụ thuộc bộ phận của thuộc tính không khóa vào khóa ứng viên      |
| 3NF        | Với mỗi phụ thuộc hàm không tầm thường X → A, X là siêu khóa hoặc A là thuộc tính khóa |

Không thể kết luận một bảng đạt 3NF chỉ vì bảng đó có khóa chính `id`.

Cần xem xét cả khóa ứng viên, quy tắc nghiệp vụ và các phụ thuộc hàm thực tế.

## **3.2. Rà soát từng Entity**

| Entity | Nội dung chuẩn hóa                    | Đánh giá sơ bộ                   |
| ------ | ------------------------------------- | -------------------------------- |
| E01    | Hồ sơ và thông tin xác thực           | Phù hợp                          |
| E02    | Tách địa chỉ khỏi tài khoản           | Phù hợp                          |
| E03    | Tách danh mục sản phẩm                | Phù hợp                          |
| E04    | Tồn kho hiện tại và dữ liệu tìm kiếm  | Cần kiểm soát dẫn xuất           |
| E05    | Tách học phần                         | Phù hợp                          |
| E06    | Quan hệ N–N, PK ghép                  | Phù hợp                          |
| E07    | Một giỏ hàng mỗi Customer             | Phù hợp                          |
| E08    | Chi tiết giỏ hàng                     | Phù hợp                          |
| E09    | Quy tắc mã giảm giá và bộ đếm         | Cần kiểm soát dẫn xuất           |
| E10    | Lượt sử dụng mã                       | Cần kiểm tra phụ thuộc liên bảng |
| E11    | Snapshot mã giảm giá                  | Cần kiểm tra loại mã và khóa     |
| E12    | Snapshot và tổng tiền đơn hàng        | Phi chuẩn hóa có kiểm soát       |
| E13    | Snapshot sản phẩm và thành tiền       | Cần kiểm soát dẫn xuất           |
| E14    | Lịch sử trạng thái                    | Phù hợp sơ bộ                    |
| E15    | Nhật ký biến động tồn kho             | Cần kiểm soát số dư              |
| E16    | Khu ký túc xá                         | Phù hợp                          |
| E17    | Cấu hình Singleton                    | Phù hợp sơ bộ                    |
| E18    | Giao dịch và giao dịch được chấp nhận | Cần kiểm tra khóa bổ sung        |
| E19    | Hoàn tiền và hạn mức                  | Cần kiểm tra liên bảng           |
| E20    | Đánh giá và bằng chứng mua hàng       | Cần kiểm tra FK ghép             |
| E21    | Snapshot liên hệ                      | Phù hợp sơ bộ                    |

Đây là đánh giá ở mức cấu trúc và nghiệp vụ, chưa phải chứng minh đầy đủ 3NF cho từng bảng.

# **4. Rà soát 1NF**

Các quyết định thiết kế hiện tại phù hợp với mục tiêu 1NF.

| Dữ liệu                     | Phương án đúng    |
| --------------------------- | ----------------- |
| Nhiều địa chỉ của Customer  | Nhiều bản ghi E02 |
| Nhiều học phần của sản phẩm | Nhiều bản ghi E06 |
| Nhiều sản phẩm trong giỏ    | Nhiều bản ghi E08 |
| Nhiều mã giảm giá trong đơn | Nhiều bản ghi E11 |
| Nhiều sản phẩm trong đơn    | Nhiều bản ghi E13 |
| Nhiều lần đổi trạng thái    | Nhiều bản ghi E14 |
| Nhiều lần biến động kho     | Nhiều bản ghi E15 |
| Nhiều lần thanh toán        | Nhiều bản ghi E18 |
| Nhiều lần hoàn tiền         | Nhiều bản ghi E19 |
| Nhiều đánh giá sản phẩm     | Nhiều bản ghi E20 |

Không lưu danh sách ID dưới dạng chuỗi phân cách bằng dấu phẩy để thay thế quan hệ.

Ví dụ không phù hợp:

```
san_pham.hoc_phan_ids = "1,3,5,7"
```

Phương án đã thống nhất:

E04 – Sản phẩmid = 12

E05 – Học phầnid = 1, 3, 5, 7

**E06 – san_pham_hoc_phan**

| san_pham_id | hoc_phan_id |
| ----------- | ----------- |
| 12          | 1           |
| 12          | 3           |
| 12          | 5           |
| 12          | 7           |

Khóa chính ghép bảo đảm không trùng cặp sản phẩm – học phần.

# **5. Rà soát 2NF và khóa ứng viên**

Các khóa ứng viên quan trọng cần bảo toàn khi triển khai.

| Entity | Khóa ứng viên hoặc khóa nghiệp vụ dự kiến              |
| ------ | ------------------------------------------------------ |
| E01    | id; email                                              |
| E03    | id; slug                                               |
| E04    | id; slug                                               |
| E05    | id; mã học phần                                        |
| E06    | san_pham_id + hoc_phan_id                              |
| E07    | id; user_id                                            |
| E08    | id; gio_hang_id + san_pham_id                          |
| E09    | id; mã giảm giá                                        |
| E10    | id; ma_giam_gia_id + user_id                           |
| E11    | id; don_hang_id + loại giảm giá                        |
| E12    | id; mã đơn hàng; khóa idempotency theo phạm vi đã chọn |
| E13    | id; don_hang_id + san_pham_id                          |
| E15    | id; khóa nghiệp vụ biến động                           |
| E18    | id; định danh yêu cầu thanh toán                       |
| E19    | id; định danh yêu cầu hoàn tiền                        |
| E20    | id; user_id + san_pham_id; chi_tiet_don_id             |

Một UNIQUE chỉ được xem là khóa ứng viên khi thỏa mãn tính duy nhất, tối thiểu và không chứa NULL.

Generated Column có thể nhận NULL dùng để bảo đảm tính duy nhất có điều kiện không được xem là khóa ứng viên thông thường.

# **6. Rà soát 3NF, Snapshot và dữ liệu dẫn xuất**

Đây là nội dung cần phân biệt rõ trong báo cáo đồ án.

## **6.1. Snapshot không đồng nghĩa sao chép dữ liệu sai thiết kế**

Ví dụ E04 và E13:

### **Kiểm tra Snapshot giá bán**

E04 – Giá hiện tại

# **120.000 đ**

Có thể thay đổi

E13 – Giá lúc mua

# **100.000 đ**

Snapshot cố định

Thay đổi giá bán hiện tại

Đơn hàng cũ – 2 sản phẩm

**200.000 đ**

Nếu mua mới – 2 sản phẩm

**240.000 đ**

Thay đổi giá sản phẩm không được làm thay đổi giá trị đơn hàng đã đặt.

Các Snapshot có lý do nghiệp vụ chính đáng:

| Nhóm | Snapshot cần bảo toàn                                   |
| ---- | ------------------------------------------------------- |
| E11  | Mã, loại và giá trị giảm tại thời điểm áp dụng          |
| E12  | Người nhận, địa chỉ, phí giao hàng, thông tin giao hàng |
| E13  | Tên sản phẩm, đơn giá tại thời điểm mua                 |
| E18  | Số tiền yêu cầu và thông tin giao dịch                  |
| E19  | Số tiền và thông tin yêu cầu hoàn tiền                  |
| E21  | Họ tên, email, số điện thoại tại thời điểm liên hệ      |

Snapshot mô tả một sự kiện lịch sử, không nhất thiết có cùng phụ thuộc hàm với dữ liệu hiện hành.

## **6.2. Dữ liệu dẫn xuất**

| Dữ liệu                 | Nguồn                  | Phương án                      |
| ----------------------- | ---------------------- | ------------------------------ |
| Thành tiền chi tiết đơn | Đơn giá × số lượng     | Tính nhất quán                 |
| Tổng tiền hàng          | SUM chi tiết đơn       | Lưu Snapshot có kiểm soát      |
| Tổng tiền giảm          | E11                    | Lưu Snapshot có kiểm soát      |
| Tổng thanh toán         | Tiền hàng − giảm + phí | Kiểm tra công thức             |
| Tồn kho hiện tại        | Biến động tồn kho      | Cập nhật cùng Transaction      |
| Số lượt dùng mã         | E10 và quy tắc giữ chỗ | Kiểm tra trong Transaction     |
| Điểm trung bình         | AVG E20                | Không lưu tại E04              |
| Số đánh giá             | COUNT E20              | Không lưu tại E04              |
| Tổng hoàn tiền          | E19                    | Tổng hợp và khóa giao dịch cha |

Đề xuất phân biệt ba nhóm trong tài liệu chính thức:

- **N:** Thuộc tính thông thường.
- **S:** Snapshot lịch sử.
- **D:** Dữ liệu dẫn xuất hoặc dữ liệu phi chuẩn hóa có kiểm soát.

Không tuyên bố toàn bộ Schema đạt 3NF tuyệt đối nếu vẫn chủ động lưu các thuộc tính dẫn xuất có phụ thuộc hàm vi phạm 3NF. Báo cáo cần giải thích trung thực các ngoại lệ và cơ chế bảo đảm nhất quán.

# **7. Rà soát toàn bộ 27 quan hệ ban đầu**

| Mã  | Bảng cha | Bảng con | FK                      | ON DELETE |
| --- | -------- | -------- | ----------------------- | --------- |
| R01 | E01      | E02      | user_id                 | RESTRICT  |
| R02 | E01      | E07      | user_id                 | RESTRICT  |
| R03 | E03      | E04      | danh_muc_id             | RESTRICT  |
| R04 | E04      | E06      | san_pham_id             | CASCADE   |
| R05 | E05      | E06      | hoc_phan_id             | CASCADE   |
| R06 | E07      | E08      | gio_hang_id             | CASCADE   |
| R07 | E04      | E08      | san_pham_id             | RESTRICT  |
| R08 | E01      | E10      | user_id                 | RESTRICT  |
| R09 | E09      | E10      | ma_giam_gia_id          | RESTRICT  |
| R10 | E12      | E11      | don_hang_id             | RESTRICT  |
| R11 | E09      | E11      | ma_giam_gia_id          | RESTRICT  |
| R12 | E01      | E12      | user_id                 | RESTRICT  |
| R13 | E12      | E13      | don_hang_id             | RESTRICT  |
| R14 | E04      | E13      | san_pham_id             | RESTRICT  |
| R15 | E12      | E14      | don_hang_id             | RESTRICT  |
| R16 | E01      | E14      | nguoi_thuc_hien_id      | RESTRICT  |
| R17 | E04      | E15      | san_pham_id             | RESTRICT  |
| R18 | E12      | E15      | don_hang_id             | RESTRICT  |
| R19 | E01      | E15      | nguoi_thuc_hien_id      | RESTRICT  |
| R20 | E02      | E12      | dia_chi_id              | SET NULL  |
| R21 | E16      | E12      | khu_ky_tuc_xa_id        | RESTRICT  |
| R22 | E12      | E18      | don_hang_id             | RESTRICT  |
| R23 | E18      | E19      | giao_dich_thanh_toan_id | RESTRICT  |
| R24 | E01      | E20      | user_id                 | RESTRICT  |
| R25 | E04      | E20      | san_pham_id             | RESTRICT  |
| R26 | E13      | E20      | chi_tiet_don_id         | RESTRICT  |
| R27 | E01      | E21      | user_id                 | SET NULL  |

RESTRICT

# **22**

CASCADE

# **3**

SET NULL

# **2**

Tất cả 27 FK ban đầu sử dụng ON UPDATE RESTRICT.

Đây là danh sách quan hệ nền tảng, chưa tính các FK bổ sung được xem xét trong thiết kế chi tiết.

# **8. ERD tổng thể sau rà soát cấu trúc**

\#chatgpt-mermaid-\_r_1ot8\_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";font-size:16px;fill:rgb(13, 13, 13);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-\_r_1ot8\_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_1ot8\_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_1ot8\_ .error-icon{fill:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_1ot8\_ .error-text{fill:rgb(13, 13, 13);stroke:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_1ot8\_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-\_r_1ot8\_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-\_r_1ot8\_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-\_r_1ot8\_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-\_r_1ot8\_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-\_r_1ot8\_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-\_r_1ot8\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_1ot8\_ .marker.cross{stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_1ot8\_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";font-size:16px;}#chatgpt-mermaid-\_r_1ot8\_ p{margin:0;}#chatgpt-mermaid-\_r_1ot8\_ .entityBox{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_1ot8\_ .relationshipLabelBox{fill:rgb(243, 243, 243);opacity:0.7;background-color:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_1ot8\_ .relationshipLabelBox rect{opacity:0.5;}#chatgpt-mermaid-\_r_1ot8\_ .labelBkg{background-color:rgba(243, 243, 243, 0.5);}#chatgpt-mermaid-\_r_1ot8\_ .edgeLabel{background-color:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_1ot8\_ .edgeLabel .label rect{fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_1ot8\_ .edgeLabel .label text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_1ot8\_ .edgeLabel .label{fill:rgb(83, 154, 248);font-size:14px;}#chatgpt-mermaid-\_r_1ot8\_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_1ot8\_ .edge-pattern-dashed{stroke-dasharray:8,8;}#chatgpt-mermaid-\_r_1ot8\_ .node rect,#chatgpt-mermaid-\_r_1ot8\_ .node circle,#chatgpt-mermaid-\_r_1ot8\_ .node ellipse,#chatgpt-mermaid-\_r_1ot8\_ .node polygon{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-\_r_1ot8\_ .relationshipLine{stroke:rgb(143, 143, 143);stroke-width:1px;fill:none;}#chatgpt-mermaid-\_r_1ot8\_ .marker{fill:none!important;stroke:rgb(143, 143, 143)!important;stroke-width:1;}#chatgpt-mermaid-\_r_1ot8\_ [data-look=neo].labelBkg{background-color:rgba(243, 243, 243, 0.5);}#chatgpt-mermaid-\_r_1ot8\_ .node .neo-node{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_1ot8\_ [data-look="neo"].node rect,#chatgpt-mermaid-\_r_1ot8\_ [data-look="neo"].cluster rect,#chatgpt-mermaid-\_r_1ot8\_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-\_r_1ot8\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_1ot8\_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-\_r_1ot8\_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-\_r_1ot8\_-gradient);stroke-width:1px;}#chatgpt-mermaid-\_r_1ot8\_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_1ot8\_ [data-look="neo"].node .neo-line path{stroke:rgb(83, 154, 248);filter:none;}#chatgpt-mermaid-\_r_1ot8\_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-\_r_1ot8\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_1ot8\_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-\_r_1ot8\_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-\_r_1ot8\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_1ot8\_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-\_r_1ot8\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_1ot8\_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";}usersdia_chigio_hangdanh_mucsan_phamsan_pham_hoc_phanhoc_phanchi_tiet_gio_hangsu_dung_mama_giam_giadon_hangdon_hang_ma_giam_giachi_tiet_donlich_su_trang_thai_donbien_dong_ton_khokhu_ky_tuc_xagiao_dich_thanh_toanhoan_tiendanh_gialien_hecau_hinh_giao_hangtinyintidPKownsownscontainsmapsmapscontainsreferencesusestracksappliesreferencesplacescontainsreferencestracksperformstracksrelatesperformssourcedestinationpaymentsrefundswritesreceivesevidencesends

Lưu ý:

E17 độc lập về FK. E12 sử dụng Snapshot cấu hình giao hàng thay vì phụ thuộc trực tiếp vào cấu hình hiện tại.

Cardinality tối thiểu một chi tiết đơn và một lịch sử trạng thái được bảo đảm bởi Service và Transaction. FK thông thường không thể tự bảo đảm mỗi đơn hàng luôn có ít nhất một bản ghi con.

Tương tự, R10 có tối đa hai mã giảm giá theo nghiệp vụ, dù ký hiệu Crow's Foot trong Mermaid thể hiện nhiều bản ghi.

# **9. Giải quyết các Foreign Key bổ sung**

Đề xuất sử dụng mã RF01–RF06 để theo dõi các phương án ràng buộc bổ sung, tránh thay đổi mã R01–R27 đã thống nhất.

| Mã   | Phương án                                   | Đề xuất                                  |
| ---- | ------------------------------------------- | ---------------------------------------- |
| RF01 | E10 → E12: đơn hàng giữ hoặc sử dụng mã     | Chấp nhận                                |
| RF02 | E11 → E09: FK ghép mã và loại giảm giá      | Chưa bổ sung                             |
| RF03 | E12 → E18: FK ghép giao dịch được chấp nhận | Cần đối chiếu phương án .9               |
| RF04 | E19 → E01: người yêu cầu hoàn tiền          | Chấp nhận nếu đã có thuộc tính tương ứng |
| RF05 | E20 → E13: FK ghép bằng chứng và sản phẩm   | Chấp nhận thay thế R26                   |
| RF06 | E12 → E02: FK ghép địa chỉ và chủ sở hữu    | Không áp dụng                            |

## **9.1. RF01 – E10 tham chiếu đơn hàng**

E10 quản lý trạng thái sử dụng mã của Customer.

Khi một mã được giữ chỗ hoặc đã sử dụng cho đơn hàng, cần xác định đơn hàng tương ứng.

Đề xuất FK:

```
FOREIGN KEY (don_hang_id)
REFERENCES don_hang (id)
ON DELETE RESTRICT
ON UPDATE RESTRICT
```

Tên cột cần đối chiếu lại với Data Dictionary E10 đã phê duyệt.

Quy tắc nghiệp vụ:

| Trạng thái E10 | Đơn hàng liên quan            |
| -------------- | ----------------------------- |
| giu_cho        | Bắt buộc                      |
| da_su_dung     | Bắt buộc                      |
| da_giai_phong  | Có thể giữ tham chiếu lịch sử |

Khi tái sử dụng mã hợp lệ, E10 được cập nhật trong Transaction; E11 tiếp tục bảo toàn lịch sử áp dụng mã của từng đơn hàng.

Cần kiểm tra `E10.user_id` khớp chủ sở hữu E12.

## **9.2. RF02 – Mã giảm giá và loại mã**

E11 lưu loại mã tại thời điểm đặt hàng.

Không nên dùng FK ghép bắt buộc loại mã Snapshot phải luôn bằng loại mã hiện tại trong E09, nếu loại mã có thể thay đổi.

Đề xuất quy tắc đơn giản hơn:

**Không cho thay đổi loại mã của mã giảm giá đã phát sinh lịch sử sử dụng.** Admin có thể vô hiệu hóa mã cũ và tạo mã mới.

Quy tắc này cần được bổ sung vào Validation và Service quản trị mã giảm giá.

## **9.3. RF03 – Giao dịch được chấp nhận**

Đây là điểm quan trọng vì có thể tạo vòng phụ thuộc E12–E18.

Có hai phương án:

| Tiêu chí                           | A: E12 lưu FK giao dịch | B: E18 đánh dấu được chấp nhận |
| ---------------------------------- | ----------------------- | ------------------------------ |
| FK vòng                            | Có thể phát sinh        | Không                          |
| Xác định giao dịch chính           | Trực tiếp               | Truy vấn E18                   |
| Chống hai giao dịch được chấp nhận | Cần kiểm soát thêm      | UNIQUE có điều kiện            |
| Migration                          | Phức tạp hơn            | Đơn giản hơn                   |

Tại 5.2.6.9, FK ghép E12–E18 đã được đưa vào nội dung phê duyệt. Vì chưa khôi phục được đầy đủ định nghĩa cột của phương án đó, không được tự ý xóa hoặc thay thế quyết định đã duyệt.

Về mặt kỹ thuật, nếu E12 lưu ID giao dịch được chấp nhận, FK ghép cần bảo đảm giao dịch đó thuộc đúng đơn hàng. FK này được tạo sau khi cả E12 và E18 tồn tại.

Đồng thời cần tránh duy trì hai nguồn dữ liệu độc lập cùng xác định giao dịch được chấp nhận mà không có cơ chế đồng bộ.

**RF03 là điểm bắt buộc đối chiếu trước khi khóa Schema.**

## **9.4. RF04 – Người yêu cầu hoàn tiền**

Nếu E19 đã có thuộc tính người thực hiện hoặc người yêu cầu hoàn tiền:

- FK tham chiếu E01.
- Cho phép NULL đối với tác vụ tự động.
- ON DELETE RESTRICT.
- ON UPDATE RESTRICT.

Không thêm thuộc tính mới nếu Data Dictionary E19 đã có trường tương đương.

## **9.5. RF05 – Bằng chứng đánh giá đúng sản phẩm**

Đề xuất thay thế FK đơn R26 bằng FK ghép:

```
-- E13
UNIQUE (id, san_pham_id)

-- E20
FOREIGN KEY (chi_tiet_don_id, san_pham_id)
REFERENCES chi_tiet_don (id, san_pham_id)
ON DELETE RESTRICT
ON UPDATE RESTRICT
```

FK ghép này không yêu cầu bổ sung cột mới.

UNIQUE `(chi_tiet_don_id)` tại E20 vẫn được giữ.

Tuy nhiên, FK ghép chưa bảo đảm Customer đánh giá là chủ sở hữu đơn hàng. IC07 và DanhGiaService tiếp tục chịu trách nhiệm xác minh quyền sở hữu.

## **9.6. RF06 – Địa chỉ và chủ sở hữu đơn hàng**

Không áp dụng FK ghép `(dia_chi_id, user_id)` với ON DELETE SET NULL vì thao tác xóa địa chỉ có thể yêu cầu đặt NULL cả `user_id`, trái với quy tắc đơn hàng phải thuộc một Customer.

Giữ nguyên R20 và kiểm tra quyền sở hữu địa chỉ trong Transaction tạo đơn.

# **10. Rà soát UNIQUE và Generated Column**

## **10.1. Các nhóm UNIQUE bắt buộc**

| Entity | UNIQUE nghiệp vụ                                       |
| ------ | ------------------------------------------------------ |
| E01    | Email                                                  |
| E02    | Một địa chỉ mặc định mỗi Customer                      |
| E03    | Slug danh mục                                          |
| E04    | Slug sản phẩm                                          |
| E05    | Mã học phần                                            |
| E06    | Cặp sản phẩm – học phần                                |
| E07    | user_id                                                |
| E08    | Giỏ hàng – sản phẩm                                    |
| E09    | Mã giảm giá                                            |
| E10    | Customer – mã giảm giá                                 |
| E11    | Đơn hàng – loại mã; đơn hàng – mã                      |
| E12    | Mã đơn hàng; khóa idempotency                          |
| E13    | Đơn hàng – sản phẩm                                    |
| E15    | Khóa nghiệp vụ biến động                               |
| E18    | Định danh yêu cầu thanh toán; giao dịch được chấp nhận |
| E19    | Định danh yêu cầu hoàn tiền                            |
| E20    | Customer – sản phẩm; chi tiết đơn                      |

## **10.2. Generated Column cho địa chỉ mặc định**

Nguyên tắc:

```
CASE
    WHEN mac_dinh = 1 THEN user_id
    ELSE NULL
END
```

Đặt UNIQUE trên Generated Column tương ứng.

Tên `mac_dinh` trong ví dụ chỉ minh họa, cần sử dụng đúng tên thuộc tính E02 đã duyệt.

### **Mô phỏng địa chỉ mặc định**

Customer có user_id = 15

Địa chỉ A

Địa chỉ B

Địa chỉ C

Không có địa chỉ mặc định

| Địa chỉ   | Mặc định | Generated Key |
| --------- | -------- | ------------- |
| Địa chỉ A | 0        | NULL          |
| Địa chỉ B | 0        | NULL          |
| Địa chỉ C | 0        | NULL          |

UNIQUE bảo đảm tối đa một địa chỉ mặc định. Việc có bắt buộc một địa chỉ mặc định khi còn địa chỉ hay không phải được Service thực thi theo quy tắc đã duyệt.

## **10.3. Generated Column cho giao dịch được chấp nhận**

Nếu phương án E18 đánh dấu giao dịch được chấp nhận được giữ lại, áp dụng nguyên tắc:

```
CASE
    WHEN duoc_chap_nhan = 1 THEN don_hang_id
    ELSE NULL
END
```

UNIQUE trên kết quả này bảo đảm tối đa một giao dịch được chấp nhận cho mỗi đơn hàng.

Generated Column không tự xác minh chữ ký MoMo, số tiền hoặc trạng thái đơn hàng. Những điều kiện đó vẫn do Service kiểm tra.

Cả hai cơ chế cần được kiểm chứng trên MariaDB 10.4.32 và Laravel Migration thực tế.

# **11. Rà soát CHECK Constraint**

| Nhóm           | Điều kiện                         |
| -------------- | --------------------------------- |
| Giá bán        | Không âm, theo giới hạn nghiệp vụ |
| Tồn kho        | Không âm                          |
| Số lượng       | Số nguyên dương                   |
| Biến động kho  | Delta khác 0                      |
| Điểm đánh giá  | Từ 1 đến 5                        |
| Giảm phần trăm | Lớn hơn 0 và không vượt 100       |
| Giảm cố định   | Lớn hơn 0                         |
| Thời hạn mã    | Bắt đầu trước kết thúc            |
| Số tiền hoàn   | Lớn hơn 0                         |
| Phí giao hàng  | Không âm                          |
| Khoảng cách    | Không âm                          |
| Vĩ độ          | Từ −90 đến 90                     |
| Kinh độ        | Từ −180 đến 180                   |
| Singleton      | id = 1                            |
| Enum           | Thuộc tập giá trị hợp lệ          |

## **11.1. Những điều CHECK không thể thay thế**

| Quy tắc                            | Cơ chế chính             |
| ---------------------------------- | ------------------------ |
| Không bán vượt tồn                 | Transaction và khóa      |
| Tổng hoàn tiền không vượt thực thu | Khóa E18 và tổng hợp E19 |
| Customer đã mua sản phẩm           | IC07                     |
| Đơn hàng có ít nhất một sản phẩm   | Transaction              |
| Mã chưa vượt lượt sử dụng          | Khóa E09 và E10          |
| Trạng thái chuyển đổi hợp lệ       | State Machine            |
| Địa chỉ thuộc Customer             | Policy và Service        |
| Chữ ký IPN hợp lệ                  | Payment Service          |

CHECK thích hợp với điều kiện trên một bản ghi. Không sử dụng CHECK như một cơ chế thay thế toàn bộ nghiệp vụ liên bảng.

# **12. Rà soát kiểu dữ liệu**

| Nhóm dữ liệu       | Kiểu thống nhất                              |
| ------------------ | -------------------------------------------- |
| PK/FK thông thường | BIGINT UNSIGNED                              |
| Tiền VND           | BIGINT UNSIGNED                              |
| Số lượng           | INT UNSIGNED                                 |
| Biến động tồn kho  | INT có dấu                                   |
| Số sao             | TINYINT UNSIGNED                             |
| Phần trăm nguyên   | TINYINT UNSIGNED                             |
| Khoảng cách mét    | INT UNSIGNED                                 |
| Tọa độ             | DECIMAL(10,7)                                |
| Số điện thoại      | VARCHAR(20)                                  |
| Email              | VARCHAR(255)                                 |
| Slug               | VARCHAR(255)                                 |
| Nội dung dài       | TEXT                                         |
| Trạng thái         | VARCHAR + PHP Enum + CHECK                   |
| Thời gian          | TIMESTAMP hoặc DATETIME theo Data Dictionary |

## **12.1. Quy tắc tài chính**

Không sử dụng FLOAT hoặc DOUBLE để lưu giá bán, phí giao hàng, tiền giảm giá và số tiền hoàn.

Cần lưu ý PHP trên môi trường 64-bit sử dụng số nguyên có dấu. Miền giá trị BIGINT UNSIGNED lớn hơn giới hạn số nguyên PHP.

Vì vậy, FormRequest và Service phải đặt giới hạn nghiệp vụ hợp lý cho giá, số lượng và tổng tiền, đồng thời kiểm tra tràn số trước phép nhân hoặc cộng.

Giới hạn tối đa cụ thể cần được chốt trong Validation và không được mặc định rằng mọi giá trị BIGINT UNSIGNED đều xử lý an toàn bằng PHP.

# **13. Kiểm tra công thức tài chính xuyên suốt E09–E13**

Giữ nguyên thứ tự áp dụng mã phần trăm trước, mã cố định sau.

\\[ S=\sum\_{i=1}^{n}p_iq_i \\]

\\[ D_1=\operatorname{round}(S\times r/100) \\]

\\[ D_2=\min(F,S-D_1) \\]

\\[ T=S-D_1-D_2+H \\]

Trong đó S là tiền hàng, r là phần trăm giảm, F là giá trị giảm cố định, H là phí giao hàng và T là tổng thanh toán.

### **Kiểm tra tính nhất quán tài chính**

Tiền hàng S

**250.000 đ**

Mã phần trăm

**10%**

Mã cố định

**30.000 đ**

Phí giao hàng

**15.000 đ**

Tiền hàng

250.000 đ

Giảm phần trăm

-25.000 đ

Giảm cố định

-30.000 đ

Phí giao hàng

15.000 đ

Tổng thanh toán

# **210.000 đ**

Tổng tiền không âm

Đơn hàng có nghĩa vụ thanh toán.

Kiểm tra trường hợp giảm về 0 đồngMô phỏng công thức sau khi mã đã vượt qua kiểm tra điều kiện sử dụng; không mô phỏng toàn bộ giới hạn của từng mã.

E12, E13, E11 và E18 phải sử dụng cùng kết quả tính tiền phía server.

Không để JavaScript hoặc Controller thanh toán tự tính một công thức khác.

# **14. Rà soát Enum toàn hệ thống**

Giữ kiến trúc PHP Backed Enum kết hợp VARCHAR và CHECK.

| STT | Enum                | Phạm vi                                 |
| --- | ------------------- | --------------------------------------- |
| 1   | VaiTro              | Guest không lưu Role; Customer và Admin |
| 2   | TrangThaiTaiKhoan   | E01                                     |
| 3   | TrangThaiDonHang    | E12, E14                                |
| 4   | TrangThaiThanhToan  | E12                                     |
| 5   | TrangThaiGiaoDich   | E18                                     |
| 6   | TrangThaiHoanTien   | E19                                     |
| 7   | PhuongThucThanhToan | E12, E18 khi phù hợp                    |
| 8   | HinhThucNhanHang    | E12                                     |
| 9   | LoaiGiamGia         | E09, E11                                |
| 10  | TrangThaiSuDungMa   | E10                                     |
| 11  | LoaiBienDongTonKho  | E15                                     |
| 12  | TrangThaiLienHe     | E21                                     |

Không bổ sung Role Staff.

## **14.1. Trạng thái đơn hàng**

Hoàn thành và Đã hủy là trạng thái kết thúc. Ghi nhận trả hàng sau hủy không mở lại đơn hàng.

## **14.2. Trạng thái thanh toán**

| Giá trị              | Ý nghĩa                             |
| -------------------- | ----------------------------------- |
| chua_thanh_toan      | Chưa thu tiền                       |
| dang_xu_ly           | Đang xác minh thanh toán            |
| da_thanh_toan        | Nghĩa vụ thanh toán đã được đáp ứng |
| that_bai             | Thanh toán thất bại đã xác định     |
| cho_hoan_tien        | Còn nghĩa vụ hoàn tiền              |
| da_hoan_tien         | Đã hoàn đầy đủ nghĩa vụ cần hoàn    |
| khong_can_thanh_toan | Đơn hàng 0 đồng                     |

Không sử dụng trạng thái đơn hàng thay thế trạng thái thanh toán.

Không dùng trạng thái giao dịch thành công để mặc nhiên kết luận giao dịch được chấp nhận cho đơn hàng.

## **14.3. Trạng thái sử dụng mã**

\#chatgpt-mermaid-\_r_1oum\_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";font-size:16px;fill:rgb(13, 13, 13);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-\_r_1oum\_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_1oum\_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_1oum\_ .error-icon{fill:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_1oum\_ .error-text{fill:rgb(13, 13, 13);stroke:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_1oum\_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-\_r_1oum\_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-\_r_1oum\_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-\_r_1oum\_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-\_r_1oum\_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-\_r_1oum\_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-\_r_1oum\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_1oum\_ .marker.cross{stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_1oum\_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";font-size:16px;}#chatgpt-mermaid-\_r_1oum\_ p{margin:0;}#chatgpt-mermaid-\_r_1oum\_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_1oum\_ .cluster-label text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_1oum\_ .cluster-label span{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_1oum\_ .cluster-label span p{background-color:transparent;}#chatgpt-mermaid-\_r_1oum\_ .label text,#chatgpt-mermaid-\_r_1oum\_ span{fill:rgb(13, 13, 13);color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_1oum\_ .node rect,#chatgpt-mermaid-\_r_1oum\_ .node circle,#chatgpt-mermaid-\_r_1oum\_ .node ellipse,#chatgpt-mermaid-\_r_1oum\_ .node polygon,#chatgpt-mermaid-\_r_1oum\_ .node path{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-\_r_1oum\_ .rough-node .label text,#chatgpt-mermaid-\_r_1oum\_ .node .label text,#chatgpt-mermaid-\_r_1oum\_ .image-shape .label,#chatgpt-mermaid-\_r_1oum\_ .icon-shape .label{text-anchor:middle;}#chatgpt-mermaid-\_r_1oum\_ .node .katex path{fill:#000;stroke:#000;stroke-width:1px;}#chatgpt-mermaid-\_r_1oum\_ .rough-node .label,#chatgpt-mermaid-\_r_1oum\_ .node .label,#chatgpt-mermaid-\_r_1oum\_ .image-shape .label,#chatgpt-mermaid-\_r_1oum\_ .icon-shape .label{text-align:center;}#chatgpt-mermaid-\_r_1oum\_ .node.clickable{cursor:pointer;}#chatgpt-mermaid-\_r_1oum\_ .root .anchor path{fill:rgb(143, 143, 143)!important;stroke-width:0;stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_1oum\_ .arrowheadPath{fill:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_1oum\_ .edgePath .path{stroke:rgb(143, 143, 143);stroke-width:1px;}#chatgpt-mermaid-\_r_1oum\_ .flowchart-link{stroke:rgb(143, 143, 143);fill:none;}#chatgpt-mermaid-\_r_1oum\_ .edgeLabel{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-\_r_1oum\_ .edgeLabel p{background-color:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_1oum\_ .edgeLabel rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_1oum\_ .labelBkg{background-color:rgba(252, 252, 252, 0.5);}#chatgpt-mermaid-\_r_1oum\_ .cluster rect{fill:rgb(243, 243, 243);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-\_r_1oum\_ .cluster text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_1oum\_ .cluster span{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_1oum\_ div.mermaidTooltip{position:absolute;text-align:center;max-width:200px;padding:2px;font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";font-size:12px;background:rgb(243, 243, 243);border:1px solid rgba(0, 0, 0, 0.1);border-radius:2px;pointer-events:none;z-index:100;}#chatgpt-mermaid-\_r_1oum\_ .flowchartTitleText{text-anchor:middle;font-size:18px;fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_1oum\_ rect.text{fill:none;stroke-width:0;}#chatgpt-mermaid-\_r_1oum\_ .icon-shape,#chatgpt-mermaid-\_r_1oum\_ .image-shape{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-\_r_1oum\_ .icon-shape p,#chatgpt-mermaid-\_r_1oum\_ .image-shape p{background-color:rgb(252, 252, 252);padding:2px;}#chatgpt-mermaid-\_r_1oum\_ .icon-shape .label rect,#chatgpt-mermaid-\_r_1oum\_ .image-shape .label rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_1oum\_ .label-icon{display:inline-block;height:1em;overflow:visible;vertical-align:-0.125em;}#chatgpt-mermaid-\_r_1oum\_ .node .label-icon path{fill:currentColor;stroke:revert;stroke-width:revert;}#chatgpt-mermaid-\_r_1oum\_ .node .neo-node{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_1oum\_ [data-look="neo"].node rect,#chatgpt-mermaid-\_r_1oum\_ [data-look="neo"].cluster rect,#chatgpt-mermaid-\_r_1oum\_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-\_r_1oum\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_1oum\_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-\_r_1oum\_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-\_r_1oum\_-gradient);stroke-width:1px;}#chatgpt-mermaid-\_r_1oum\_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_1oum\_ [data-look="neo"].node .neo-line path{stroke:rgb(83, 154, 248);filter:none;}#chatgpt-mermaid-\_r_1oum\_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-\_r_1oum\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_1oum\_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-\_r_1oum\_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-\_r_1oum\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_1oum\_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-\_r_1oum\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_1oum\_ .node text{font-size:14px;font-weight:600;letter-spacing:normal;fill:rgb(0, 79, 153);}#chatgpt-mermaid-\_r_1oum\_ .edgeLabels text{font-size:13px;font-weight:600;letter-spacing:-0.08px;fill:rgb(0, 79, 153);}#chatgpt-mermaid-\_r_1oum\_ .node tspan[font-weight="normal"],#chatgpt-mermaid-\_r_1oum\_ .edgeLabels tspan[font-weight="normal"]{font-weight:600;}#chatgpt-mermaid-\_r_1oum\_ .edgeLabel .label rect{opacity:1;rx:13px;ry:13px;fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-width:1px;}#chatgpt-mermaid-\_r_1oum\_ .node rect,#chatgpt-mermaid-\_r_1oum\_ .node circle,#chatgpt-mermaid-\_r_1oum\_ .node ellipse,#chatgpt-mermaid-\_r_1oum\_ .node polygon,#chatgpt-mermaid-\_r_1oum\_ .node path{fill:rgb(229, 243, 255);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-\_r_1oum\_ .node rect{rx:16px;ry:16px;}#chatgpt-mermaid-\_r_1oum\_ .mermaid-decision .label-container{fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-dasharray:2,2;}#chatgpt-mermaid-\_r_1oum\_ .edgePaths .flowchart-link{stroke:rgb(143, 143, 143);stroke-width:1px;stroke-linecap:round;stroke-linejoin:round;}#chatgpt-mermaid-\_r_1oum\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_1oum\_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";}Giữ chỗĐã sử dụngĐã giải phóngNếu đủ điều kiện hoàn lượtLần sử dụng mới hợp lệ

Việc giải phóng lượt sử dụng phải tuân thủ Business Rule đã duyệt, không mặc nhiên hoàn lại mã trong mọi trường hợp hủy đơn.

## **14.4. Trạng thái liên hệ**

Đề xuất giữ ba giá trị `moi`, `dang_xu_ly`, `da_xu_ly` như thiết kế E21.

Trong phạm vi LTW01 hiện tại, chỉ có luồng tạo bản ghi `moi`. Không bổ sung giao diện hoặc API quản trị liên hệ.

Đây là quyết định giữ khả năng mở rộng dữ liệu, không phải bổ sung chức năng bắt buộc.

# **15. Rà soát tính nhất quán giữa đơn hàng và thanh toán**

| Tình huống                  | Quy tắc                                        |
| --------------------------- | ---------------------------------------------- |
| COD chưa thu tiền           | Chưa thanh toán                                |
| COD đã xác nhận thu tiền    | Đã thanh toán                                  |
| MoMo chưa xác minh          | Không được coi là đã thanh toán                |
| MoMo xác minh đúng số tiền  | Có thể chấp nhận                               |
| MoMo sai số tiền            | Đối soát và xử lý nghĩa vụ hoàn nếu có         |
| Đơn 0 đồng                  | Không cần thanh toán                           |
| Đơn đã hủy, chưa thu tiền   | Không tạo hoàn tiền giả                        |
| Đơn đã hủy, đã thu tiền     | Xử lý nghĩa vụ hoàn tiền                       |
| Thanh toán thành công muộn  | Ghi nhận thực thu, không mở lại đơn            |
| Hai giao dịch cùng thực thu | Tối đa một giao dịch được chấp nhận            |
| Hoàn tiền một phần          | Không đánh dấu đã hoàn đầy đủ nếu còn nghĩa vụ |

Đơn MoMo chỉ được chuyển sang chuẩn bị sau khi xác minh thanh toán hợp lệ.

Đơn COD chỉ được hoàn thành sau khi đã xác nhận thu đủ tiền hoặc đồng thời với thao tác xác nhận thu tiền trong cùng nghiệp vụ.

# **16. Rà soát Index toàn hệ thống**

Index phải xuất phát từ truy vấn thực tế, không tạo Index cho mọi cột.

| Entity | Truy vấn trọng tâm     | Index đề xuất theo nhóm cột         |
| ------ | ---------------------- | ----------------------------------- |
| E01    | Đăng nhập              | email                               |
| E02    | Địa chỉ Customer       | user_id                             |
| E03    | Truy cập danh mục      | slug                                |
| E04    | Lọc, sắp xếp sản phẩm  | danh mục, trạng thái, giá           |
| E05    | Tra cứu học phần       | mã học phần                         |
| E06    | Sản phẩm theo học phần | hoc_phan_id, san_pham_id            |
| E07    | Giỏ Customer           | user_id                             |
| E08    | Chi tiết giỏ           | gio_hang_id, san_pham_id            |
| E09    | Tra cứu mã             | mã giảm giá                         |
| E10    | Kiểm tra lượt sử dụng  | mã, Customer, trạng thái            |
| E11    | Mã của đơn             | don_hang_id                         |
| E12    | Lịch sử đơn Customer   | user_id, created_at                 |
| E12    | Admin lọc đơn          | trạng thái, created_at              |
| E12    | Đơn hết hạn            | trạng thái thanh toán, thời hạn     |
| E12    | Doanh thu              | trạng thái, thời điểm hoàn thành    |
| E13    | Sản phẩm bán chạy      | san_pham_id, don_hang_id            |
| E14    | Lịch sử trạng thái     | don_hang_id, created_at             |
| E15    | Nhật ký kho            | san_pham_id, created_at             |
| E16    | KTX đang hoạt động     | trạng thái nếu cần                  |
| E18    | Giao dịch đơn          | don_hang_id, created_at             |
| E18    | Đối soát               | trạng thái, thời điểm cần kiểm tra  |
| E19    | Hoàn tiền giao dịch    | giao_dich_thanh_toan_id, trạng thái |
| E20    | Đánh giá sản phẩm      | san_pham_id, created_at, id         |
| E21    | Liên hệ tài khoản      | user_id                             |

Các Index ghép cụ thể cần kiểm tra thứ tự cột theo WHERE, JOIN, ORDER BY và GROUP BY thực tế.

## **16.1. Tìm kiếm tiếng Việt**

Giữ yêu cầu tìm kiếm không phân biệt dấu và chữ hoa/thường.

Tuy nhiên, không mặc định rằng mọi collation Unicode đều xử lý chính xác tất cả trường hợp tiếng Việt, đặc biệt `đ` và `d`.

| Dữ liệu                  | Từ khóa cần thử |
| ------------------------ | --------------- |
| Giáo trình Lập trình Web | giao trinh      |
| Đồ họa máy tính          | do hoa          |
| Văn phòng phẩm           | VAN PHONG PHAM  |
| Cơ sở dữ liệu            | co so du lieu   |
| Bút bi Thiên Long        | but bi          |

Cần kiểm chứng tại 5.4 và LU08.

Index B-tree thông thường không bảo đảm tối ưu truy vấn `LIKE '%từ khóa%'`. Không tuyên bố đã tối ưu tìm kiếm chỉ vì đã tạo Index.

# **17. Rà soát Transaction toàn hệ thống**

| Mã   | Nghiệp vụ             | Phụ trách  |
| ---- | --------------------- | ---------- |
| TX01 | Hợp nhất giỏ Guest    | Linh, Trâm |
| TX02 | Tạo đơn hàng          | Linh       |
| TX03 | Giữ chỗ và sử dụng mã | Linh       |
| TX04 | Biến động tồn kho     | Linh, Sang |
| TX05 | Chuyển trạng thái đơn | Linh, Sang |
| TX06 | Hủy đơn và hoàn tồn   | Linh       |
| TX07 | Khởi tạo thanh toán   | Lũy        |
| TX08 | Xử lý IPN             | Lũy        |
| TX09 | Hoàn tiền             | Lũy, Linh  |
| TX10 | Xử lý đơn hết hạn     | Lũy, Linh  |
| TX11 | Tạo đánh giá          | Trâm       |
| TX12 | Địa chỉ mặc định      | Trâm       |
| TX13 | CRUD nhiều bảng       | Sang       |

## **17.1. Transaction tạo đơn hàng**

1

Kiểm tra request và Idempotency Key

Xác thực Customer, dữ liệu đầu vào

2

Xác minh Delivery Quote

Phí, khoảng cách, thời hạn, phiên bản cấu hình

3

BEGIN TRANSACTION

Bắt đầu thay đổi dữ liệu nguyên tử

4

Khóa và kiểm tra dữ liệu

Giỏ hàng, sản phẩm, mã giảm giá theo thứ tự khóa

5

Tạo E12 và E13

Lưu đơn hàng và Snapshot sản phẩm

6

Cập nhật E09–E11

Giữ chỗ hoặc sử dụng mã theo quy tắc

7

Cập nhật E04 và E15

Trừ tồn kho và ghi nhật ký

8

Tạo E14

Lịch sử trạng thái ban đầu

9

Xử lý giỏ hàng

Loại bỏ các mục đã đặt

10

COMMIT

Hoàn thành giao dịch Database

11

Khởi tạo MoMo nếu cần

Thực hiện sau COMMIT

Nếu một thao tác Database thất bại trước COMMIT, toàn bộ thay đổi thuộc Transaction phải được rollback.

Không gọi Routing API hoặc MoMo API trong khi giữ khóa Database kéo dài.

# **18. Đề xuất thứ tự khóa toàn cục**

Để hạn chế deadlock, các Service cần tuân thủ cùng một thứ tự khóa khi cùng truy cập nhiều tài nguyên.

| Thứ tự | Tài nguyên                                        |
| ------ | ------------------------------------------------- |
| 1      | Tài khoản E01 khi cần khóa                        |
| 2      | Địa chỉ, cấu hình và nguồn giao hàng cần xác minh |
| 3      | Giỏ hàng E07–E08                                  |
| 4      | Đơn hàng E12 đã tồn tại                           |
| 5      | Sản phẩm E04 theo ID tăng dần                     |
| 6      | Mã giảm giá E09 theo ID tăng dần                  |
| 7      | Lượt sử dụng mã E10                               |
| 8      | Giao dịch E18                                     |
| 9      | Hoàn tiền E19                                     |
| 10     | Ghi các bản ghi chi tiết và nhật ký liên quan     |

Đây là thứ tự khóa đề xuất, cần kiểm tra bằng call graph của các Service tại 5.2.7.

Một số thao tác tạo đơn chưa có E12 để khóa. Khi đó cần dùng khóa giỏ hàng, khóa idempotency và UNIQUE tương ứng để tuần tự hóa yêu cầu.

Không có thứ tự khóa nào bảo đảm loại bỏ tuyệt đối deadlock do InnoDB còn có khóa FK, Index và phạm vi truy vấn. Cần cơ chế retry có giới hạn cho Transaction phù hợp, không tự động lặp lại tác vụ bên ngoài Database.

# **19. Kiểm thử mô phỏng Concurrency tồn kho**

### **Hai Customer mua cùng sản phẩm**

Tồn kho ban đầu

**5**

Customer A

# **4 sản phẩm**

Customer B

# **3 sản phẩm**

Transaction lấy khóa trước

Customer ACustomer B

Transaction A

Đặt hàng thành công

1 còn lại

Transaction B

Không đủ tồn kho

1 còn lại

Tổng số lượng bán

# **4**

Tồn kho cuối

# **1**

Mô phỏng kết quả tuần tự khi khóa hoạt động đúng. Chưa phải kiểm thử đồng thời trên MariaDB.

Cơ chế bảo vệ thực tế gồm khóa dòng, kiểm tra số lượng trong Transaction, cập nhật có điều kiện và CHECK tồn kho không âm.

# **20. Rà soát hủy đơn và hoàn tồn**

| Tình huống                       | Hoàn tồn                          |
| -------------------------------- | --------------------------------- |
| Hủy trước khi xuất hàng          | Hoàn một lần                      |
| Hủy khi đang giao, hàng chưa trả | Chưa hoàn                         |
| Đã xác nhận hàng trả về kho      | Hoàn một lần                      |
| Gửi lại request hoàn tồn         | Không hoàn thêm                   |
| Đơn đã hoàn thành                | Không hủy theo luồng thông thường |

### **Kiểm tra điều kiện hoàn tồn**

Đơn hàng đã hủy

Hàng đã xuất giao

Đã xác nhận hàng thực tế trả về kho

Đã có biến động hoàn tồn trước đó

Không thực hiện hoàn tồn

Hàng chưa được xác nhận trả về kho.Mô phỏng ghi nhận hoàn tồn

E15 phải có khóa nghiệp vụ chống hoàn tồn trùng cho cùng đơn hàng và sản phẩm.

Không chuyển đơn `da_huy` trở lại `dang_giao` chỉ để ghi nhận hàng trả về.

# **21. Rà soát Idempotency**

| Nghiệp vụ          | Cơ chế                                      |
| ------------------ | ------------------------------------------- |
| Hợp nhất giỏ Guest | Khóa nhận diện lần hợp nhất và xử lý replay |
| Tạo đơn            | Idempotency Key + request hash              |
| Trừ tồn            | Khóa nghiệp vụ E15                          |
| Hoàn tồn           | Khóa nghiệp vụ E15                          |
| Giữ chỗ mã         | UNIQUE E10 và trạng thái                    |
| Khởi tạo MoMo      | Định danh yêu cầu duy nhất                  |
| IPN                | Định danh giao dịch và xử lý lặp            |
| Hoàn tiền          | Định danh yêu cầu hoàn tiền                 |
| Tạo đánh giá       | UNIQUE Customer–sản phẩm                    |

## **21.1. Tạo đơn hàng**

| Request                 | Kết quả                  |
| ----------------------- | ------------------------ |
| Key mới, dữ liệu hợp lệ | Tạo đơn                  |
| Key cũ, dữ liệu giống   | Trả kết quả đơn đã tạo   |
| Key cũ, dữ liệu khác    | HTTP 409                 |
| Hai request cùng Key    | Tối đa một đơn được tạo  |
| Lỗi trước COMMIT        | Không để lại đơn dở dang |
| Mất phản hồi sau COMMIT | Tra cứu đơn bằng Key     |

Request hash cần được tạo từ dữ liệu nghiệp vụ đã chuẩn hóa, không phụ thuộc thứ tự tùy ý của các thuộc tính JSON.

## **21.2. Hợp nhất giỏ Guest**

Đây là vấn đề CGK cần tiếp tục xử lý.

Nếu chỉ xóa giỏ Guest khỏi Session sau khi COMMIT, có thể xảy ra tình huống Database đã hợp nhất thành công nhưng Session chưa được cập nhật do lỗi giữa chừng.

Khi người dùng thử lại, số lượng sản phẩm có thể bị cộng hai lần.

Đề xuất lưu dấu vết nhận diện lần hợp nhất đã xử lý bằng cơ chế bền vững, kiểm tra cùng Transaction cập nhật giỏ hàng.

Cần đối chiếu Schema E07 và các bảng kỹ thuật Laravel hiện có trước khi chọn cách lưu cụ thể. Không tự bổ sung bảng nghiệp vụ thứ 22.

# **22. Rà soát hạn mức hoàn tiền**

Điều kiện:

\\[ R\_{\text{đã xác minh}}+ R\_{\text{đang giữ chỗ}}+ R\_{\text{yêu cầu mới}} \leq C\_{\text{thực thu}} \\]

### **Kiểm tra giới hạn hoàn tiền E18–E19**

Số tiền thực thu

**200.000 đ**

Đã hoàn được xác minh

**50.000 đ**

Đang giữ chỗ hoàn tiền

**70.000 đ**

Yêu cầu hoàn mới

**100.000 đ**

Hạn mức còn lại

# **80.000 đ**

Từ chối yêu cầu hoàn tiền mới

Giới hạn dựa trên số tiền thực thu đã xác minh, không dựa riêng vào số tiền yêu cầu thanh toán.

Khi tạo yêu cầu hoàn tiền, khóa E18 trước khi tổng hợp các yêu cầu E19 liên quan. Mọi luồng tạo hoặc giải phóng giữ chỗ hoàn tiền phải tuân thủ cùng quy tắc khóa.

Không giải phóng hạn mức chỉ vì gọi API bị timeout. Timeout có thể là kết quả chưa xác định, không phải bằng chứng hoàn tiền thất bại.

# **23. Rà soát Migration và vòng phụ thuộc**

Giữ nguyên năm đợt Migration nghiệp vụ, bổ sung một pha hoàn thiện Constraint sau khi tất cả bảng cần thiết đã tồn tại.

&#x20;1&#x20;

**Đợt 1 – Bảng gốc**

E01

E03

E05

E09

E16

E17

&#x20;2&#x20;

**Đợt 2 – Bảng phụ thuộc cấp 1**

E02

E04

E07

E12

E21

&#x20;3&#x20;

**Đợt 3 – Bảng liên kết và chi tiết**

E06

E08

E10

E11

E13

&#x20;4&#x20;

**Đợt 4 – Lịch sử, giao dịch và đánh giá**

E14

E15

E18

E20

&#x20;5&#x20;

**Đợt 5 – Hoàn tiền**

E19

**Pha hoàn thiện Constraint**

Tạo các FK bổ sung cần cả hai bảng tồn tại, đặc biệt nếu giữ FK E12 → E18.

## **23.1. Thứ tự trong cùng đợt**

Không được hiểu rằng các bảng trong cùng một đợt có thể tạo theo thứ tự bất kỳ.

Ví dụ E02 phải tồn tại trước khi tạo FK địa chỉ tại E12.

## **23.2. Rollback**

Rollback theo thứ tự ngược phụ thuộc:

1. Gỡ các FK bổ sung tạo ở pha cuối.
2. Rollback E19.
3. Rollback các bảng đợt 4.
4. Rollback các bảng đợt 3.
5. Rollback các bảng đợt 2 theo thứ tự ngược.
6. Rollback các bảng đợt 1.

Không vô hiệu hóa Foreign Key Check toàn cục để che lỗi thiết kế Migration.

MariaDB DDL có thể implicit commit. Không giả định toàn bộ quá trình Migration nhiều bảng sẽ rollback nguyên tử như một Transaction nghiệp vụ.

# **24. Rà soát bảng kỹ thuật Laravel**

21 Entity là số bảng nghiệp vụ, không phải tổng số bảng vật lý trong Database.

Các bảng kỹ thuật có thể bao gồm:

| Bảng                  | Chức năng                                  |
| --------------------- | ------------------------------------------ |
| migrations            | Theo dõi Migration                         |
| sessions              | Phiên đăng nhập                            |
| cache                 | Cache                                      |
| cache_locks           | Khóa cache                                 |
| jobs                  | Hàng đợi                                   |
| job_batches           | Nhóm tác vụ                                |
| failed_jobs           | Tác vụ thất bại                            |
| password_reset_tokens | Hạ tầng Laravel nếu giữ Migration mặc định |

Không tính các bảng này vào 21 Entity nghiệp vụ.

Sự tồn tại của bảng `password_reset_tokens` không đồng nghĩa phải triển khai chức năng quên mật khẩu qua email.

# **25. Rà soát Seeder tích hợp**

| Dữ liệu                      | Số lượng dự kiến |
| ---------------------------- | ---------------- |
| Admin                        | 1                |
| Customer                     | 5                |
| Địa chỉ                      | 10               |
| Danh mục                     | 5                |
| Sản phẩm                     | 45               |
| Học phần                     | 10               |
| Liên kết sản phẩm – học phần | 30               |
| Khu ký túc xá                | 3                |
| Cấu hình giao hàng           | 1                |
| Mã giảm giá                  | 6                |
| Đơn hàng                     | 20               |
| Đánh giá                     | 15               |
| Liên hệ                      | 5                |

## **25.1. Kiểm tra tính nhất quán**

Seeder cần bảo đảm:

- Tồn kho hiện tại khớp với lịch sử nhập, xuất và hoàn tồn.
- Đơn hàng có chi tiết và lịch sử trạng thái.
- Tổng tiền E12 khớp E11 và E13.
- Mã giảm giá đã sử dụng có lịch sử hợp lệ.
- Đánh giá có bằng chứng đơn hoàn thành.
- Dữ liệu liên hệ không sử dụng thông tin cá nhân thật.
- Không tạo giao dịch MoMo giả rồi sử dụng làm minh chứng thanh toán Sandbox thành công.

Dữ liệu mẫu dùng để kiểm thử phải được phân biệt rõ với minh chứng giao dịch thật trên môi trường Sandbox.

# **26. Rà soát 10 Integration Contract**

| IC   | Provider | Consumer | Nội dung cần bảo toàn           |
| ---- | -------- | -------- | ------------------------------- |
| IC01 | Linh     | Trâm     | Hợp nhất giỏ Guest an toàn      |
| IC02 | Trâm     | Linh     | Delivery Quote và phí giao hàng |
| IC03 | Lũy      | Linh     | Khởi tạo MoMo sau COMMIT        |
| IC04 | Lũy      | Linh     | Tạo yêu cầu hoàn tiền bền vững  |
| IC05 | Linh     | Sang     | Chuyển trạng thái đơn hợp lệ    |
| IC06 | Linh     | Sang     | Điều chỉnh kho có nhật ký       |
| IC07 | Linh     | Trâm     | Bằng chứng mua hàng             |
| IC08 | Lũy      | Trâm     | Sản phẩm liên quan              |
| IC09 | Trâm     | Lũy      | Thống kê đánh giá               |
| IC10 | Linh     | Lũy      | Hủy đơn hết hạn an toàn         |

Các Contract không được tự thực hiện thay đổi dữ liệu trái với Transaction của nghiệp vụ chính.

Đặc biệt IC03 và IC04 cần phân biệt rõ thao tác ghi nhận yêu cầu trong Database và thao tác gọi dịch vụ bên ngoài.

Chữ ký phương thức, DTO, Exception và quyền sở hữu Transaction sẽ được chốt tại 5.2.7.

# **27. Rà soát kế hoạch kiểm thử Database**

E01–E02

26

E03–E06

40

E07–E11

48

E12–E15

60

E16–E17

40

E18–E19

64

E20–E21

48

Đã đề xuất

# **326**

Đã chạy

# **0**

Đã Pass

# **0**

326 Test Case hiện là danh mục kiểm thử thiết kế, chưa loại trùng.

Không yêu cầu viết 326 Unit Test độc lập một cách máy móc. Cần phân loại thành Unit, Feature, Integration, Concurrency, Security và kiểm thử thủ công.

# **28. Test Case tích hợp xuyên nhóm Database**

Đề xuất bổ sung danh mục kiểm tra chéo DBX01–DBX30.

Các ca này dùng để liên kết và rà soát những ca kiểm thử đã đề xuất, chưa cộng thêm 30 vào tổng 326 vì có thể trùng phạm vi.

### **Kiểm thử tích hợp Database**

30 ca rà soát

Tất cả

DBX01 – Tạo Database trống và chạy toàn bộ Migration

Kỳ vọng: Không lỗi phụ thuộc

DBX02 – Rollback toàn bộ Migration nghiệp vụ

Kỳ vọng: Không lỗi FK

DBX03 – Migrate lại sau rollback

Kỳ vọng: Schema được tái tạo

DBX04 – Chạy Seeder tích hợp

Kỳ vọng: Dữ liệu hợp lệ

DBX05 – Kiểm tra CHECK trên MariaDB

Kỳ vọng: Dữ liệu sai bị từ chối

DBX06 – Kiểm tra Generated Column

Kỳ vọng: UNIQUE có điều kiện hoạt động

DBX07 – Xóa địa chỉ đã dùng trong đơn

Kỳ vọng: Giữ Snapshot đơn

DBX08 – Xóa sản phẩm có lịch sử đơn

Kỳ vọng: RESTRICT

DBX09 – Xóa giỏ hàng

Kỳ vọng: CASCADE chi tiết giỏ

DBX10 – Đánh giá bằng chứng khác sản phẩm

Kỳ vọng: Từ chối

DBX11 – Đánh giá bằng chứng khác Customer

Kỳ vọng: Từ chối

DBX12 – Hai địa chỉ mặc định cùng Customer

Kỳ vọng: Tối đa một mặc định

DBX13 – Tạo đơn lỗi khi trừ kho

Kỳ vọng: Rollback toàn bộ

DBX14 – Tạo đơn lỗi khi sử dụng mã

Kỳ vọng: Rollback toàn bộ

DBX15 – Hai Customer tranh tồn kho

Kỳ vọng: Không bán vượt tồn

DBX16 – Hai Customer tranh lượt mã cuối

Kỳ vọng: Không vượt giới hạn

DBX17 – Hai request cùng Idempotency Key

Kỳ vọng: Chỉ một đơn

DBX18 – Replay hợp nhất giỏ Guest

Kỳ vọng: Không cộng trùng

DBX19 – Đơn hàng 0 đồng

Kỳ vọng: Không tạo yêu cầu MoMo

DBX20 – IPN lặp

Kỳ vọng: Không ghi nhận thanh toán trùng

DBX21 – Hai giao dịch thực thu cùng đơn

Kỳ vọng: Tối đa một giao dịch được chấp nhận

DBX22 – Thành công muộn sau hủy

Kỳ vọng: Không mở lại đơn

DBX23 – Hai yêu cầu hoàn tiền đồng thời

Kỳ vọng: Không vượt hạn mức

DBX24 – Hoàn tiền timeout

Kỳ vọng: Giữ trạng thái chưa xác định và hạn mức phù hợp

DBX25 – Hủy đơn trước xuất hàng

Kỳ vọng: Hoàn tồn một lần

DBX26 – Hủy đơn đã xuất giao

Kỳ vọng: Chờ xác nhận trả hàng

DBX27 – Replay xác nhận trả hàng

Kỳ vọng: Không hoàn tồn trùng

DBX28 – Đổi giá sản phẩm hoặc cấu hình giao hàng

Kỳ vọng: Đơn cũ không thay đổi

DBX29 – Sửa đánh giá

Kỳ vọng: AVG và COUNT chính xác

DBX30 – Thống kê doanh thu theo ngày

Kỳ vọng: Đúng đơn đủ điều kiện và múi giờ

# **29. Tổng hợp các nhóm vấn đề cần kiểm chứng**

| Nhóm mã              | Số vấn đề |
| -------------------- | --------- |
| DBK01–DBK12          | 12        |
| EK01–EK14            | 14        |
| ERK01–ERK10          | 10        |
| UAK01–UAK09          | 9         |
| SPK01–SPK12          | 12        |
| CGK01–CGK14          | 14        |
| DHK01–DHK16          | 16        |
| GHK01–GHK14          | 14        |
| TTK01–TTK18          | 18        |
| DGLHK01–DGLHK12      | 12        |
| **Tổng mã theo dõi** | **131**   |

131 là tổng số mã vấn đề theo dõi qua các bước, không đồng nghĩa có 131 lỗi độc lập.

Nhiều vấn đề liên quan cùng một nội dung như 3NF, FK ghép, Idempotency, Routing API và MoMo Sandbox.

Không xóa các mã cũ. Khi hợp nhất vấn đề, cần giữ liên kết truy vết.

# **30. Danh mục kiểm chứng tổng hợp RVK01–RVK20**

| Mã    | Nội dung                                | Thời điểm xử lý    |
| ----- | --------------------------------------- | ------------------ |
| RVK01 | Đối chiếu đầy đủ 258 thuộc tính         | 5.2.6.12           |
| RVK02 | Phụ thuộc hàm và ngoại lệ 3NF           | 5.2.6.12           |
| RVK03 | FK E10–E12                              | 5.2.6.12, 5.6      |
| RVK04 | FK ghép E12–E18                         | 5.2.6.12, 5.6      |
| RVK05 | FK người thực hiện hoàn tiền            | 5.2.6.12           |
| RVK06 | FK ghép E20–E13                         | 5.6                |
| RVK07 | Generated Column và UNIQUE              | 5.6                |
| RVK08 | CHECK trên MariaDB                      | 5.6                |
| RVK09 | Kiểu dữ liệu và giới hạn số tiền        | 5.5, 5.6           |
| RVK10 | Tìm kiếm tiếng Việt và Collation        | 5.4, LU08          |
| RVK11 | Thứ tự khóa và quyền sở hữu Transaction | 5.2.7              |
| RVK12 | Replay hợp nhất giỏ Guest               | 5.2.7, LI07        |
| RVK13 | Concurrency tạo đơn và sử dụng mã       | LI19               |
| RVK14 | Hoàn tồn và trả hàng thực tế            | LI16, LI19         |
| RVK15 | Khả năng MoMo Sandbox                   | LU02               |
| RVK16 | Routing API, Geocoding, tọa độ          | TR02               |
| RVK17 | Retry, đối soát và hoàn tiền            | LU17, LU18         |
| RVK18 | Index và EXPLAIN                        | Triển khai Service |
| RVK19 | Migration, rollback và Seeder           | 5.6–5.8            |
| RVK20 | Truy vết yêu cầu và Test Case           | 5.2.9              |

# **31. Các quyết định DB256–DB290**

| Mã    | Quyết định đề xuất                                               |
| ----- | ---------------------------------------------------------------- |
| DB256 | Giữ nguyên 21 Entity nghiệp vụ                                   |
| DB257 | 258 thuộc tính là số liệu trước đối chiếu cuối                   |
| DB258 | Giữ nguyên phân công 6–9–6                                       |
| DB259 | Áp dụng 1NF, 2NF, 3NF theo phụ thuộc hàm                         |
| DB260 | Xác định khóa ứng viên ngoài PK                                  |
| DB261 | Phân biệt Snapshot và dữ liệu hiện hành                          |
| DB262 | Ghi rõ ngoại lệ phi chuẩn hóa có kiểm soát                       |
| DB263 | Giữ 27 mã quan hệ ban đầu                                        |
| DB264 | Theo dõi FK bổ sung bằng mã RF                                   |
| DB265 | Bổ sung FK E10–E12 sau đối chiếu cột                             |
| DB266 | Không đổi loại mã đã có lịch sử sử dụng                          |
| DB267 | Đối chiếu phương án FK ghép E12–E18                              |
| DB268 | FK người yêu cầu hoàn tiền nếu có thuộc tính tương ứng           |
| DB269 | Thay R26 bằng FK ghép E20–E13                                    |
| DB270 | Kiểm tra quyền sở hữu địa chỉ bằng Service                       |
| DB271 | UNIQUE có điều kiện cho địa chỉ mặc định                         |
| DB272 | Tối đa một giao dịch được chấp nhận                              |
| DB273 | CHECK kết hợp Validation và Service                              |
| DB274 | Tiền VND nguyên, kiểm tra tràn số                                |
| DB275 | Một công thức tài chính phía server                              |
| DB276 | Tách trạng thái đơn, thanh toán, giao dịch, hoàn tiền            |
| DB277 | Giữ 12 nhóm Enum, không mở rộng chức năng                        |
| DB278 | Index dựa trên truy vấn thực tế                                  |
| DB279 | Kiểm chứng Collation tiếng Việt                                  |
| DB280 | Giữ TX01–TX13                                                    |
| DB281 | Thống nhất thứ tự khóa toàn cục khi triển khai                   |
| DB282 | Không gọi API ngoài trong Transaction dài                        |
| DB283 | Không bán vượt tồn và không hoàn tồn trùng                       |
| DB284 | Xử lý Idempotency và replay                                      |
| DB285 | Giới hạn hoàn tiền theo thực thu                                 |
| DB286 | Năm đợt Migration và pha hoàn thiện FK                           |
| DB287 | Seeder nhất quán, không tạo minh chứng MoMo giả                  |
| DB288 | Giữ nguyên 10 Integration Contract                               |
| DB289 | 326 Test Case dự kiến, bổ sung danh mục DBX01–DBX30 để đối chiếu |
| DB290 | Theo dõi RVK01–RVK20 trước khi nghiệm thu kỹ thuật               |

# **32. Đánh giá mức độ sẵn sàng**

| Hạng mục                     | Kết quả rà soát                  |
| ---------------------------- | -------------------------------- |
| Phạm vi 21 Entity            | Thống nhất                       |
| Phân công thành viên         | Thống nhất                       |
| 27 quan hệ nền tảng          | Thống nhất                       |
| Nguyên tắc chuẩn hóa         | Thống nhất                       |
| Snapshot và dữ liệu dẫn xuất | Có phương án kiểm soát           |
| Tổng số thuộc tính           | Cần đối chiếu cấp cột            |
| FK bổ sung                   | Có phương án, còn điểm chưa chốt |
| PK, UNIQUE, CHECK            | Có thiết kế                      |
| Generated Column             | Chưa kiểm chứng thực tế          |
| Enum và State Machine        | Có thiết kế                      |
| Transaction và Concurrency   | Có phương án                     |
| Thứ tự khóa                  | Cần kiểm tra Service             |
| Migration                    | Chưa chạy                        |
| Seeder                       | Chưa chạy                        |
| Test Case                    | Chưa chạy                        |
| MoMo và Routing API          | Chưa xác minh đầy đủ             |

**Kết luận:** Schema đủ cơ sở để tiếp tục hoàn thiện tài liệu thiết kế, nhưng chưa đủ cơ sở để tuyên bố Database đã đạt nghiệm thu kỹ thuật hoặc chứng minh toàn bộ 21 bảng đạt 3NF.

Các quyết định mới RF01–RF06, DB256–DB290, thứ tự khóa và quy tắc không đổi loại mã đã sử dụng là đề xuất trong lần rà soát này, cần được phê duyệt.

# **33. Checklist nghiệm thu bước 5.2.6.11**

### **Nghiệm thu rà soát Database**

15/15

Thống nhất danh mục 21 Entity và phân công 6–9–6.

Thống nhất 258 thuộc tính là số liệu dự kiến, cần đối chiếu cấp cột.

Thống nhất phương pháp rà soát 1NF, 2NF, 3NF và khóa ứng viên.

Thống nhất Snapshot, dữ liệu dẫn xuất và ngoại lệ phi chuẩn hóa.

Thống nhất 27 quan hệ ban đầu và phương án RF01–RF06.

Thống nhất PK, FK, UNIQUE, CHECK và Generated Column.

Thống nhất kiểu dữ liệu, giới hạn tài chính và công thức tính tiền.

Thống nhất Enum, State Machine và tính nhất quán thanh toán.

Thống nhất Index và kiểm chứng tìm kiếm tiếng Việt.

Thống nhất TX01–TX13 và thứ tự khóa đề xuất.

Thống nhất Concurrency, Idempotency, hủy đơn và hoàn tồn.

Thống nhất cơ chế giới hạn và giữ chỗ hoàn tiền.

Thống nhất Migration, rollback, Seeder và 10 Integration Contract.

Thống nhất 326 Test Case dự kiến và DBX01–DBX30.

Thống nhất RVK01–RVK20 và DB256–DB290; không coi thiết kế là kết quả kiểm thử thực tế.

Thống nhất tất cảHoàn thành 5.2.6.11 và tiếp tục

# **34. Tiến độ tổng thể bước 5.2.6**

### **ERD và Database Schema**

# **83,33%**

5.2.6.1 – Nguyên tắc thiết kế CSDL

Hoàn thành

5.2.6.2 – Danh mục 21 Entity

Hoàn thành

5.2.6.3 – ERD và Cardinality

Hoàn thành

5.2.6.4 – Schema E01–E02

Hoàn thành

5.2.6.5 – Schema E03–E06

Hoàn thành

5.2.6.6 – Schema E07–E11

Hoàn thành

5.2.6.7 – Schema E12–E15

Hoàn thành

5.2.6.8 – Schema E16–E17

Hoàn thành

5.2.6.9 – Schema E18–E19

Hoàn thành

5.2.6.10 – Schema E20–E21

Hoàn thành

5.2.6.11 – Rà soát toàn bộ Database Schema

Chờ phê duyệt

5.2.6.12 – Hoàn thiện tài liệu và nghiệm thu

Chưa thực hiện

Sau khi phê duyệt: 11/12 bước, tương đương 91,67%.

## Phụ lục GI04B – Nhật ký kỹ thuật IC01

D09 ngày 13/12/2026 phê duyệt duy nhất bảng kỹ thuật `lich_su_hop_nhat_gio_hang` ngoài danh mục nghiệp vụ E01–E21. E07 và E08 chỉ giữ trạng thái giỏ hiện tại. Khóa E12 gắn với đơn hàng. Cache và session có thể hết hạn. Không cấu trúc nào trong số đó cung cấp lịch sử hợp nhất bền vững theo từng Customer.

| Cột | Kiểu trong Laravel Schema | Ràng buộc |
|---|---|---|
| id | id | PK tự tăng |
| user_id | foreignId | fk_lshngh_user đến users.id, RESTRICT khi xóa |
| merge_token | uuid | uq_lshngh_user_token trên cặp user_id và merge_token |
| payload_hash | char(64) | SHA-256 của bản đồ ID sản phẩm và số lượng đã chuẩn hóa, sắp theo ID |
| result_snapshot | json | cartId, changedLines, warnings, replayed |
| created_at | dateTime | Thời điểm ghi nhận |

Tất cả cột bắt buộc. Service kiểm tra vai trò Customer đang hoạt động dưới khóa user. Một transaction ghi cả E07, E08 và nhật ký. Lỗi trước commit hoàn tác đồng thời. Lặp lại sau commit đọc snapshot, không cộng số lượng. Không đặt TTL hoặc tác vụ xóa. Việc giảm thời gian lưu cần phương án bảo toàn khả năng nhận diện yêu cầu cũ và phê duyệt riêng.

Migration `2026_12_13_000001_create_lich_su_hop_nhat_gio_hang_table.php` sử dụng Schema Builder và khóa ngoại cùng kiểu với E07. SQLite kiểm tra qua CartMergeRestartTest. MariaDB chưa thực thi. Phải có bảng này trước khi bật luồng đăng nhập có giỏ khách ở môi trường đích. Hàm down chỉ tác động bảng mới nhưng làm mất chứng cứ replay. Khi cần lùi ứng dụng, ưu tiên giữ bảng và dữ liệu, không tự động chạy down.
