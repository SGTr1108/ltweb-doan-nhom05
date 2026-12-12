@extends('layouts.app')

@section('title', 'Đơn hàng của tôi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Đơn hàng của tôi</h1>
        <p class="text-muted mb-0">Theo dõi tiến trình xử lý và lịch sử mua sách</p>
    </div>
    <a href="{{ url('/san-pham') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Đặt thêm sách
    </a>
</div>

@php
    $statusLabels = [
        '' => 'Tất cả',
        'cho_xac_nhan' => 'Chờ xác nhận',
        'dang_chuan_bi' => 'Đang chuẩn bị',
        'san_sang' => 'Sẵn sàng nhận',
        'dang_giao' => 'Đang giao',
        'hoan_tat' => 'Hoàn tất',
        'da_huy' => 'Đã hủy',
    ];
    $badgeColors = [
        'cho_xac_nhan' => 'warning text-dark',
        'dang_chuan_bi' => 'info text-dark',
        'san_sang' => 'primary',
        'dang_giao' => 'primary',
        'hoan_tat' => 'success',
        'da_huy' => 'secondary',
    ];
@endphp

{{-- Bộ lọc trạng thái --}}
<ul class="nav nav-pills mb-4 gap-2">
    @foreach ($statusLabels as $key => $label)
        <li class="nav-item">
            <a class="nav-link {{ $trangThai === $key ? 'active' : 'bg-white border text-dark' }}"
               href="{{ route('don-hang.index', $key !== '' ? ['trang_thai' => $key] : []) }}">
                {{ $label }}
            </a>
        </li>
    @endforeach
</ul>

@if ($donHangs->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-receipt display-4 text-muted d-block mb-3"></i>
            <h2 class="h5 fw-bold">Chưa có đơn hàng nào</h2>
            <p class="text-muted mb-4">Bạn chưa có đơn hàng phù hợp với bộ lọc hiện tại.</p>
            <a href="{{ url('/san-pham') }}" class="btn btn-primary">Mua sắm ngay</a>
        </div>
    </div>
@else
    <div class="d-flex flex-column gap-3">
        @foreach ($donHangs as $order)
            @php
                $st = $order->trang_thai->value;
                $badge = $badgeColors[$st] ?? 'secondary';
            @endphp
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="fw-bold text-primary me-2">#{{ $order->ma_don_hang }}</span>
                        <small class="text-muted">Đặt lúc {{ $order->created_at?->format('d/m/Y H:i') }}</small>
                    </div>
                    <span class="badge bg-{{ $badge }}">{{ $statusLabels[$st] ?? $st }}</span>
                </div>
                <div class="card-body">
                    <div class="row align-items-center g-3">
                        <div class="col-md-8">
                            <ul class="list-unstyled mb-0 small">
                                @foreach ($order->chiTiets->take(3) as $ct)
                                    <li class="mb-1">
                                        <span class="fw-semibold">{{ $ct->ten_san_pham_snapshot }}</span>
                                        <span class="text-muted">× {{ $ct->so_luong }}</span>
                                    </li>
                                @endforeach
                                @if ($order->chiTiets->count() > 3)
                                    <li class="text-muted">... và {{ $order->chiTiets->count() - 3 }} sản phẩm khác</li>
                                @endif
                            </ul>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="small text-muted">Tổng thanh toán</div>
                            <div class="h5 fw-bold text-primary mb-2">
                                {{ number_format((int) $order->tong_thanh_toan, 0, ',', '.') }}đ
                            </div>
                            <a href="{{ route('don-hang.show', ['ma' => $order->ma_don_hang]) }}" class="btn btn-sm btn-outline-primary">
                                Xem chi tiết
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $donHangs->links() }}
    </div>
@endif
@endsection