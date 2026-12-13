@extends('layouts.app')

@section('title', 'Giỏ hàng')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Giỏ hàng của bạn</h1>
        <p class="text-muted mb-0">Kiểm tra sản phẩm và áp dụng mã giảm giá trước khi đặt hàng</p>
    </div>
    <a href="{{ url('/san-pham') }}" class="btn btn-outline-primary">
        <i class="bi bi-arrow-left me-1"></i> Tiếp tục chọn sách
    </a>
</div>

<div id="cart-region"><div id="cart-alert-box" role="status">
    @if (!empty($cart['warnings']))
        <div class="alert alert-warning">
            <ul class="mb-0 ps-3">
                @foreach ($cart['warnings'] as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>

@if (empty($cart['items']))
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-cart-x display-4 text-muted d-block mb-3"></i>
            <h2 class="h5 fw-bold">Giỏ hàng hiện đang trống</h2>
            <p class="text-muted mb-4">Hãy khám phá giáo trình, sách tham khảo và văn phòng phẩm dành cho sinh viên.</p>
            <a href="{{ url('/san-pham') }}" class="btn btn-primary px-4">
                Khám phá sản phẩm
            </a>
        </div>
    </div>
@else
    <div class="row g-4" id="cart-workspace">
        {{-- Danh sách sản phẩm --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Danh sách sản phẩm (<span id="cart-total-qty">{{ $cart['tong_so_luong'] }}</span>)</span>
                    <small class="text-muted">Đơn giá được tính trực tiếp từ hệ thống</small>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Sản phẩm</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-center" style="width: 150px;">Số lượng</th>
                                <th class="text-end">Thành tiền</th>
                                <th class="text-end" style="width: 60px;"></th>
                            </tr>
                        </thead>
                        <tbody id="cart-items-body">
                            @foreach ($cart['items'] as $item)
                                <tr data-line-id="{{ $item['id'] }}" data-max-stock="{{ $item['so_luong_ton'] }}">
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            @if (!empty($item['hinh_anh']))
                                                <img src="{{ asset('storage/' . $item['hinh_anh']) }}"
                                                     alt="{{ $item['ten'] }}"
                                                     class="rounded border"
                                                     style="width: 56px; height: 72px; object-fit: cover;">
                                            @else
                                                <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted"
                                                     style="width: 56px; height: 72px;">
                                                    <i class="bi bi-book fs-4"></i>
                                                </div>
                                            @endif
                                            <div>
                                                <a href="{{ url('/san-pham/' . $item['slug']) }}" class="fw-semibold text-decoration-none text-dark d-block">
                                                    {{ $item['ten'] }}
                                                </a>
                                                <small class="text-muted">Mã: {{ $item['ma_san_pham'] }} · Còn {{ $item['so_luong_ton'] }} quyển</small>
                                                @if (!$item['hop_le'])
                                                    <span class="badge bg-danger d-block mt-1" style="width: fit-content;">Cần cập nhật hoặc xóa</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        {{ number_format($item['don_gia'], 0, ',', '.') }}đ
                                    </td>
                                    <td>
                                        @if($item['so_luong_ton'] > 0)
                                        <form data-cart method="post" action="{{ route('cart.update',$item['id']) }}" data-api="{{ route('api.gio-hang.update',$item['id']) }}" class="input-group input-group-sm">
                                            @csrf
                                            @method('PATCH')
                                            <input type="number" name="so_luong" class="form-control" value="{{ $item['so_luong'] }}" min="1" max="{{ min(1000,$item['so_luong_ton']) }}" aria-label="Số lượng" required>
                                            <button class="btn btn-outline-secondary">Cập nhật</button>
                                        </form>
                                        @else
                                            {{ $item['so_luong'] }}
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold text-nowrap line-subtotal">
                                        {{ number_format($item['thanh_tien'], 0, ',', '.') }}đ
                                    </td>
                                    <td class="text-end">
                                        <form data-cart method="post" action="{{ route('cart.destroy',$item['id']) }}" data-api="{{ route('api.gio-hang.destroy',$item['id']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger btn-remove-line" title="Xóa khỏi giỏ">
                                                    <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Cột tổng tiền & Mã giảm giá --}}
        <div class="col-lg-4">
            {{-- Box Mã giảm giá --}}
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-2">
                        <i class="bi bi-ticket-perforated me-1 text-primary"></i> Mã giảm giá
                    </h2>
                    <p class="small text-muted mb-3">
                        Áp dụng tối đa 2 mã khác loại (1 mã giảm theo % và 1 mã giảm trực tiếp).
                    </p>

                    @auth
                        <form data-cart method="post" action="{{ route('cart.apply') }}" data-api="{{ route('api.ma-giam-gia.ap-dung') }}" class="d-flex gap-2 mb-3">
                            @csrf
                            <input type="text"
                                   id="coupon-code-input" name="ma"
                                   class="form-control text-uppercase"
                                   placeholder="Nhập mã (VD: SINHVIEN10)"
                                   maxlength="30"
                                   required>
                            <button type="submit" class="btn btn-outline-primary text-nowrap">
                                Áp dụng
                            </button>
                        </form>

                        <div id="applied-coupons-list" class="d-flex flex-column gap-2">
                            @foreach ($cart['coupons'] as $coupon)
                                <div class="d-flex justify-content-between align-items-center p-2 rounded border bg-light" data-coupon-id="{{ $coupon['id'] }}">
                                    <div>
                                        <span class="badge bg-success me-1">{{ $coupon['ma'] }}</span>
                                        <small class="fw-semibold">{{ $coupon['ten'] }}</small>
                                        <div class="small text-success">
                                            Giảm: -{{ number_format($coupon['so_tien_giam'], 0, ',', '.') }}đ
                                        </div>
                                    </div>
                                    <form data-cart method="post" action="{{ route('cart.remove',$coupon['id']) }}" data-api="{{ route('api.ma-giam-gia.destroy',$coupon['id']) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-link text-danger text-decoration-none btn-remove-coupon"
                                            data-coupon-id="{{ $coupon['id'] }}"
                                            title="Gỡ mã">
                                        <i class="bi bi-x-lg"></i>
                                    </button></form>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="alert alert-light border small mb-0">
                            <a href="{{ url('/dang-nhap') }}" class="fw-semibold">Đăng nhập</a> bằng tài khoản sinh viên để sử dụng mã giảm giá.
                        </div>
                    @endauth
                </div>
            </div>

            {{-- Box Tóm tắt thanh toán --}}
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">Tóm tắt đơn hàng</h2>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Tạm tính tiền hàng:</span>
                        <span class="fw-semibold" id="summary-subtotal">{{ number_format($cart['tong_tien_hang'], 0, ',', '.') }}đ</span>
                    </div>

                    <div class="d-flex justify-content-between mb-2 text-success">
                        <span>Giảm giá phần trăm:</span>
                        <span id="summary-percent-discount">-{{ number_format($cart['giam_gia_phan_tram'], 0, ',', '.') }}đ</span>
                    </div>

                    <div class="d-flex justify-content-between mb-2 text-success">
                        <span>Giảm giá cố định:</span>
                        <span id="summary-fixed-discount">-{{ number_format($cart['giam_gia_co_dinh'], 0, ',', '.') }}đ</span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold">Tạm tính sau giảm:</span>
                        <span class="h5 fw-bold text-primary mb-0" id="summary-after-discount">
                            {{ number_format($cart['tam_tinh_sau_giam'], 0, ',', '.') }}đ
                        </span>
                    </div>

                    <p class="small text-muted mb-3">
                        Phí giao hàng sẽ được tính chính xác ở bước đặt hàng theo hình thức nhận.
                    </p>

                    @auth
                        <a href="{{ route('dat-hang.create') }}" class="btn btn-primary w-100 py-2 fw-semibold">
                            Tiến hành đặt hàng <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    @else
                        <a href="{{ url('/dang-nhap') }}" class="btn btn-primary w-100 py-2 fw-semibold">
                            Đăng nhập để đặt hàng
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
@endif
</div>
@endsection
