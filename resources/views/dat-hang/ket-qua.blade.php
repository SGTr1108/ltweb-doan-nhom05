@extends('layouts.app')

@section('title', 'Kết quả đặt hàng')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5 text-center">
                @if ($donHang->trang_thai->value === 'da_huy')
                    <div class="text-danger mb-3">
                        <i class="bi bi-x-circle-fill display-3"></i>
                    </div>
                    <h1 class="h3 fw-bold mb-2">Đơn hàng đã bị hủy</h1>
                    <p class="text-muted mb-4">
                        Mã đơn hàng <strong>{{ $donHang->ma_don_hang }}</strong> đã được hủy.
                        @if ($donHang->ly_do_huy)
                            Lý do: {{ $donHang->ly_do_huy }}
                        @endif
                    </p>
                @else
                    <div class="text-success mb-3">
                        <i class="bi bi-check-circle-fill display-3"></i>
                    </div>
                    <h1 class="h3 fw-bold mb-2">Đặt hàng thành công!</h1>
                    <p class="text-muted mb-4">
                        Cảm ơn bạn đã đặt sách tại Nhà sách Sinh viên. Mã đơn hàng của bạn là
                        <strong class="text-primary">{{ $donHang->ma_don_hang }}</strong>.
                    </p>
                @endif

                <div class="border rounded p-3 bg-light text-start mb-4">
                    <div class="row g-2 small">
                        <div class="col-sm-6">
                            <span class="text-muted">Người nhận:</span>
                            <strong class="d-block">{{ $donHang->ten_nguoi_nhan }} ({{ $donHang->so_dien_thoai_nhan }})</strong>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted">Phương thức thanh toán:</span>
                            <strong class="d-block text-uppercase">{{ $donHang->phuong_thuc_thanh_toan->value }}</strong>
                        </div>
                        <div class="col-12">
                            <span class="text-muted">Địa điểm nhận hàng:</span>
                            <strong class="d-block">{{ $donHang->dia_chi_nhan_snapshot }}</strong>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted">Tổng thanh toán:</span>
                            <strong class="text-primary fs-6 d-block">{{ number_format((int) $donHang->tong_thanh_toan, 0, ',', '.') }}đ</strong>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted">Trạng thái thanh toán:</span>
                            <strong data-payment-label class="d-block">{{ match ($donHang->trang_thai_thanh_toan->value) {
                                'chua_thanh_toan' => 'Chưa thanh toán',
                                'da_thanh_toan' => 'Đã thanh toán',
                                'cho_hoan_tien' => 'Chờ hoàn tiền',
                                'da_hoan_tien' => 'Đã hoàn tiền',
                                'dang_xu_ly' => 'Đang xử lý',
                                'that_bai' => 'Thanh toán thất bại',
                                'khong_can_thanh_toan' => 'Không cần thanh toán',
                                default => $donHang->trang_thai_thanh_toan->value,
                            } }}</strong>
                        </div>
                    </div>
                </div>

                @include('dat-hang.vietqr')
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('don-hang.show', ['ma' => $donHang->ma_don_hang]) }}" class="btn btn-primary px-4">
                        Xem chi tiết đơn hàng
                    </a>
                    <a href="{{ route('don-hang.index') }}" class="btn btn-outline-primary px-4">
                        Danh sách đơn hàng
                    </a>
                    <a href="{{ url('/san-pham') }}" class="btn btn-outline-secondary px-4">
                        Tiếp tục mua sắm
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection