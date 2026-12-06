@props(['status'])

@php
    $value = $status instanceof \BackedEnum
        ? $status->value
        : (string) $status;

    [$label, $color] = match ($value) {
        'hoat_dong' => ['Hoạt động', 'success'],
        'vo_hieu_hoa' => ['Vô hiệu hóa', 'secondary'],
        'cho_xac_nhan' => ['Chờ xác nhận', 'warning'],
        'dang_chuan_bi' => ['Đang chuẩn bị', 'info'],
        'san_sang' => ['Sẵn sàng', 'primary'],
        'dang_giao' => ['Đang giao', 'info'],
        'hoan_tat' => ['Hoàn tất', 'success'],
        'da_huy' => ['Đã hủy', 'danger'],
        'chua_thanh_toan' => ['Chưa thanh toán', 'warning'],
        'dang_xu_ly' => ['Đang xử lý', 'info'],
        'da_thanh_toan' => ['Đã thanh toán', 'success'],
        'that_bai' => ['Thất bại', 'danger'],
        'cho_hoan_tien' => ['Chờ hoàn tiền', 'warning'],
        'da_hoan_tien' => ['Đã hoàn tiền', 'success'],
        'khong_can_thanh_toan' => ['Không cần thanh toán', 'secondary'],
        'khoi_tao' => ['Khởi tạo', 'secondary'],
        'thanh_cong' => ['Thành công', 'success'],
        'het_han' => ['Hết hạn', 'secondary'],
        'can_doi_soat' => ['Cần đối soát', 'warning'],
        'cho_xu_ly' => ['Chờ xử lý', 'warning'],
        'giu_cho' => ['Giữ chỗ', 'warning'],
        'da_su_dung' => ['Đã sử dụng', 'success'],
        'da_giai_phong' => ['Đã giải phóng', 'secondary'],
        'moi' => ['Mới', 'primary'],
        'da_xu_ly' => ['Đã xử lý', 'success'],
        default => ['Không xác định', 'secondary'],
    };
@endphp

<span {{ $attributes->class([
    'badge rounded-pill text-wrap',
    'text-bg-'.$color,
]) }}>
    {{ $label }}
</span>
