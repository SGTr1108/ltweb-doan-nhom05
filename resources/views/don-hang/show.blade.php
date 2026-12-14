@extends('layouts.app')

@section('title', 'Chi tiết đơn hàng ' . $donHang->ma_don_hang)

@section('content')
@include('dat-hang.vietqr')
@php
    $statusLabels = [
        'cho_xac_nhan' => 'Chờ xác nhận',
        'dang_chuan_bi' => 'Đang chuẩn bị',
        'san_sang' => 'Sẵn sàng nhận',
        'dang_giao' => 'Đang giao',
        'hoan_tat' => 'Hoàn tất',
        'da_huy' => 'Đã hủy',
    ];
    $payStatusLabels = [
        'chua_thanh_toan' => 'Chưa thanh toán',
        'dang_xu_ly' => 'Đang xử lý',
        'da_thanh_toan' => 'Đã thanh toán',
        'that_bai' => 'Thanh toán thất bại',
        'cho_hoan_tien' => 'Chờ hoàn tiền',
        'da_hoan_tien' => 'Đã hoàn tiền',
        'khong_can_thanh_toan' => 'Không cần thanh toán (0đ)',
    ];
    $canCancel = $donHang->trang_thai->value === 'cho_xac_nhan';
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Đơn hàng #{{ $donHang->ma_don_hang }}</h1>
        <p class="text-muted mb-0">Ngày đặt: {{ $donHang->created_at?->format('d/m/Y H:i') }}</p>
    </div>
    <a href="{{ route('don-hang.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Danh sách đơn hàng
    </a>
</div>

<div class="row g-4">
    {{-- Cột trái: Sản phẩm & Lịch sử trạng thái --}}
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold">Sản phẩm đã đặt</span>
                <span class="badge bg-primary">{{ $statusLabels[$donHang->trang_thai->value] ?? $donHang->trang_thai->value }}</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Sản phẩm</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-center">SL</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($donHang->chiTiets as $ct)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $ct->ten_san_pham_snapshot }}</div>
                                    @if ($donHang->trang_thai->value === 'hoan_tat' && $ct->sanPham)
                                        @if ($ct->danhGia)
                                            <span class="badge bg-success-subtle text-success mt-1">Đã đánh giá</span>
                                        @else
                                            <a href="{{ url('/san-pham/' . $ct->sanPham->slug . '#danh-gia') }}" class="small text-decoration-none">
                                                Viết đánh giá sản phẩm
                                            </a>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">{{ number_format((int) $ct->don_gia, 0, ',', '.') }}đ</td>
                                <td class="text-center">{{ $ct->so_luong }}</td>
                                <td class="text-end fw-semibold text-nowrap">{{ number_format((int) $ct->thanh_tien, 0, ',', '.') }}đ</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Lịch sử trạng thái --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-bold">
                Lịch sử xử lý đơn hàng
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    @foreach ($donHang->lichSuTrangThais as $ls)
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-semibold">
                                    {{ $statusLabels[$ls->trang_thai_moi->value] ?? $ls->trang_thai_moi->value }}
                                </div>
                                @if ($ls->ly_do)
                                    <small class="text-muted d-block">{{ $ls->ly_do }}</small>
                                @endif
                            </div>
                            <small class="text-muted text-nowrap">
                                {{ $ls->created_at?->format('d/m/Y H:i') }}
                            </small>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    {{-- Cột phải: Thông tin nhận hàng, Thanh toán & Hủy đơn --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 fw-bold">
                Thông tin nhận hàng
            </div>
            <div class="card-body small">
                <p class="mb-2"><span class="text-muted">Người nhận:</span> <strong>{{ $donHang->ten_nguoi_nhan }}</strong></p>
                <p class="mb-2"><span class="text-muted">Điện thoại:</span> <strong>{{ $donHang->so_dien_thoai_nhan }}</strong></p>
                <p class="mb-2"><span class="text-muted">Địa chỉ nhận:</span> <strong>{{ $donHang->dia_chi_nhan_snapshot }}</strong></p>
                @if ($donHang->ghi_chu_khach_hang)
                    <p class="mb-0"><span class="text-muted">Ghi chú:</span> {{ $donHang->ghi_chu_khach_hang }}</p>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 fw-bold">
                Thanh toán
            </div>
            <div class="card-body small">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Hình thức:</span>
                    <strong class="text-uppercase">{{ $donHang->phuong_thuc_thanh_toan->value }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span class="text-muted">Trạng thái:</span>
                    <strong data-payment-label>{{ $payStatusLabels[$donHang->trang_thai_thanh_toan->value] ?? $donHang->trang_thai_thanh_toan->value }}</strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Tiền hàng:</span>
                    <span>{{ number_format((int) $donHang->tong_tien_hang, 0, ',', '.') }}đ</span>
                </div>
                @if ((int) $donHang->tong_giam_gia > 0)
                    <div class="d-flex justify-content-between mb-2 text-success">
                        <span>Giảm giá:</span>
                        <span>-{{ number_format((int) $donHang->tong_giam_gia, 0, ',', '.') }}đ</span>
                    </div>
                @endif
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Phí giao hàng:</span>
                    <span>{{ number_format((int) $donHang->phi_giao_hang, 0, ',', '.') }}đ</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold">Tổng cộng:</span>
                    <span class="h5 fw-bold text-primary mb-0">{{ number_format((int) $donHang->tong_thanh_toan, 0, ',', '.') }}đ</span>
                </div>
            </div>
        </div>

        @if ($canCancel)
            <div class="card border-danger border-opacity-25 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold text-danger mb-2">Hủy đơn hàng</h2>
                    <p class="small text-muted mb-3">
                        Bạn có thể hủy đơn khi đơn chưa chuyển sang giai đoạn giao hàng.
                    </p>
                    <form action="{{ route('don-hang.cancel', ['ma' => $donHang->ma_don_hang]) }}" method="POST">
                        @csrf
                        <div class="mb-2">
                            <textarea name="ly_do_huy"
                                      rows="2"
                                      class="form-control form-control-sm @error('ly_do_huy') is-invalid @enderror"
                                      placeholder="Nhập lý do hủy đơn..."
                                      required>{{ old('ly_do_huy') }}</textarea>
                            @error('ly_do_huy')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit"
                                class="btn btn-outline-danger btn-sm w-100"
                                data-confirm-cancel>
                            Xác nhận hủy đơn
                        </button>
                    </form>
                </div>
            </div>
        @elseif ($donHang->trang_thai->value === 'da_huy' && $donHang->ly_do_huy)
            <div class="alert alert-secondary small mb-0">
                <strong>Lý do hủy:</strong> {{ $donHang->ly_do_huy }}
            </div>
        @endif
    </div>
</div>
@if(config('momo.enabled') && $donHang->trang_thai->value==='cho_xac_nhan' && $donHang->phuong_thuc_thanh_toan->value==='momo' && !$donHang->giao_dich_duoc_chap_nhan_id && $donHang->het_han_thanh_toan_at?->isFuture())
<form data-submit-once action="{{ route('momo.create') }}" method="post">
@csrf
<input type="hidden" name="ma_don_hang" value="{{ $donHang->ma_don_hang }}">
<button class="btn btn-primary">Tiếp tục thanh toán MoMo</button>
</form>
@endif
@endsection