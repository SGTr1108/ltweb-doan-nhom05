# ERD LTW01 — baseline triển khai

21 bảng nghiệp vụ; 33 FK dự kiến. Chưa kiểm chứng migration. E17 độc lập.

```mermaid
erDiagram
    users {
        bigint id PK
    }
    dia_chi {
        bigint id PK
    }
    danh_muc {
        bigint id PK
    }
    san_pham {
        bigint id PK
    }
    hoc_phan {
        bigint id PK
    }
    san_pham_hoc_phan {
        bigint san_pham_id PK,FK
        bigint hoc_phan_id PK,FK
    }
    gio_hang {
        bigint id PK
    }
    chi_tiet_gio_hang {
        bigint id PK
    }
    ma_giam_gia {
        bigint id PK
    }
    su_dung_ma {
        bigint id PK
    }
    don_hang_ma_giam_gia {
        bigint id PK
    }
    don_hang {
        bigint id PK
    }
    chi_tiet_don {
        bigint id PK
    }
    lich_su_trang_thai_don {
        bigint id PK
    }
    bien_dong_ton_kho {
        bigint id PK
    }
    khu_ky_tuc_xa {
        bigint id PK
    }
    cau_hinh_giao_hang {
        bigint id PK
    }
    giao_dich_thanh_toan {
        bigint id PK
    }
    hoan_tien {
        bigint id PK
    }
    danh_gia {
        bigint id PK
    }
    lien_he {
        bigint id PK
    }
    users ||--o{ dia_chi : "R01"
    users ||--o| gio_hang : "R02"
    danh_muc ||--o{ san_pham : "R03"
    san_pham ||--o{ san_pham_hoc_phan : "R04"
    hoc_phan ||--o{ san_pham_hoc_phan : "R05"
    gio_hang ||--o{ chi_tiet_gio_hang : "R06"
    san_pham ||--o{ chi_tiet_gio_hang : "R07"
    users ||--o{ su_dung_ma : "R08"
    ma_giam_gia ||--o{ su_dung_ma : "R09"
    don_hang ||--o{ don_hang_ma_giam_gia : "R10"
    ma_giam_gia ||--o{ don_hang_ma_giam_gia : "R11"
    users ||--o{ don_hang : "R12"
    don_hang ||--o{ chi_tiet_don : "R13"
    san_pham ||--o{ chi_tiet_don : "R14"
    don_hang ||--o{ lich_su_trang_thai_don : "R15"
    users |o--o{ lich_su_trang_thai_don : "R16"
    san_pham ||--o{ bien_dong_ton_kho : "R17"
    chi_tiet_don |o--o{ bien_dong_ton_kho : "R18"
    users |o--o{ bien_dong_ton_kho : "R19"
    dia_chi |o--o{ don_hang : "R20"
    khu_ky_tuc_xa |o--o{ don_hang : "R21"
    don_hang ||--o{ giao_dich_thanh_toan : "R22"
    giao_dich_thanh_toan ||--o{ hoan_tien : "R23"
    users ||--o{ danh_gia : "R24"
    san_pham ||--o{ danh_gia : "R25"
    chi_tiet_don ||--o| danh_gia : "R26"
    users |o--o{ lien_he : "R27"
    don_hang |o--o{ su_dung_ma : "R28"
    users |o--o{ don_hang : "R29"
    giao_dich_thanh_toan |o--o| don_hang : "R30"
    users |o--o{ giao_dich_thanh_toan : "R31"
    users |o--o{ hoan_tien : "R32"
    users |o--o{ hoan_tien : "R33"
```

| Mã | Cha | Con | Cột FK | ON DELETE |
|---|---|---|---|---|
| R01 | users | dia_chi | user_id | RESTRICT |
| R02 | users | gio_hang | user_id | RESTRICT |
| R03 | danh_muc | san_pham | danh_muc_id | RESTRICT |
| R04 | san_pham | san_pham_hoc_phan | san_pham_id | CASCADE |
| R05 | hoc_phan | san_pham_hoc_phan | hoc_phan_id | CASCADE |
| R06 | gio_hang | chi_tiet_gio_hang | gio_hang_id | CASCADE |
| R07 | san_pham | chi_tiet_gio_hang | san_pham_id | RESTRICT |
| R08 | users | su_dung_ma | user_id | RESTRICT |
| R09 | ma_giam_gia | su_dung_ma | ma_giam_gia_id | RESTRICT |
| R10 | don_hang | don_hang_ma_giam_gia | don_hang_id | RESTRICT |
| R11 | ma_giam_gia | don_hang_ma_giam_gia | ma_giam_gia_id | RESTRICT |
| R12 | users | don_hang | user_id | RESTRICT |
| R13 | don_hang | chi_tiet_don | don_hang_id | RESTRICT |
| R14 | san_pham | chi_tiet_don | san_pham_id | RESTRICT |
| R15 | don_hang | lich_su_trang_thai_don | don_hang_id | RESTRICT |
| R16 | users | lich_su_trang_thai_don | nguoi_thuc_hien_id | RESTRICT |
| R17 | san_pham | bien_dong_ton_kho | san_pham_id | RESTRICT |
| R18 | chi_tiet_don | bien_dong_ton_kho | chi_tiet_don_hang_id | RESTRICT |
| R19 | users | bien_dong_ton_kho | nguoi_thuc_hien_id | RESTRICT |
| R20 | dia_chi | don_hang | dia_chi_id | SET NULL |
| R21 | khu_ky_tuc_xa | don_hang | khu_ky_tuc_xa_id | RESTRICT |
| R22 | don_hang | giao_dich_thanh_toan | don_hang_id | RESTRICT |
| R23 | giao_dich_thanh_toan | hoan_tien | giao_dich_thanh_toan_id | RESTRICT |
| R24 | users | danh_gia | user_id | RESTRICT |
| R25 | san_pham | danh_gia | san_pham_id | RESTRICT |
| R26 | chi_tiet_don | danh_gia | chi_tiet_don_id, san_pham_id | RESTRICT |
| R27 | users | lien_he | user_id | SET NULL |
| R28 | don_hang | su_dung_ma | don_hang_id | RESTRICT |
| R29 | users | don_hang | nguoi_xac_nhan_tra_hang_id | RESTRICT |
| R30 | giao_dich_thanh_toan | don_hang | id, giao_dich_duoc_chap_nhan_id | RESTRICT |
| R31 | users | giao_dich_thanh_toan | nguoi_xac_nhan_id | RESTRICT |
| R32 | users | hoan_tien | nguoi_yeu_cau_id | RESTRICT |
| R33 | users | hoan_tien | nguoi_xac_nhan_id | RESTRICT |

ON UPDATE RESTRICT toàn bộ. R26 tham chiếu E13(id, san_pham_id); R30 tham chiếu E18(don_hang_id, id). Hai UNIQUE hỗ trợ cần tạo trước FK. Cardinality vật lý không bảo đảm đơn có ít nhất một dòng và lịch sử; Service bảo đảm. E11 tối đa hai loại mã qua UNIQUE và miền loại.
