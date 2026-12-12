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

<div id="cart-alert-box">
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
                                                    <span class="badge bg-danger d-block mt-1" style="width: fit-content;">Vượt tồn kho</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        {{ number_format($item['don_gia'], 0, ',', '.') }}đ
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm justify-content-center">
                                            <button type="button" class="btn btn-outline-secondary btn-qty-minus" aria-label="Giảm số lượng">
                                                <i class="bi bi-dash"></i>
                                            </button>
                                            <input type="number"
                                                   class="form-control text-center input-line-qty"
                                                   value="{{ $item['so_luong'] }}"
                                                   min="1"
                                                   max="{{ max(1, $item['so_luong_ton']) }}"
                                                   aria-label="Số lượng">
                                            <button type="button" class="btn btn-outline-secondary btn-qty-plus" aria-label="Tăng số lượng">
                                                <i class="bi bi-plus"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="text-end fw-semibold text-nowrap line-subtotal">
                                        {{ number_format($item['thanh_tien'], 0, ',', '.') }}đ
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-line" title="Xóa khỏi giỏ">
                                            <i class="bi bi-trash"></i>
                                        </button>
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
                        <form id="apply-coupon-form" class="d-flex gap-2 mb-3">
                            <input type="text"
                                   id="coupon-code-input"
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
                                    <button type="button"
                                            class="btn btn-sm btn-link text-danger text-decoration-none btn-remove-coupon"
                                            data-coupon-id="{{ $coupon['id'] }}"
                                            title="Gỡ mã">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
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
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const alertBox = document.getElementById('cart-alert-box');

    const formatMoney = (value) => new Intl.NumberFormat('vi-VN').format(Number(value || 0)) + 'đ';

    const showAlert = (message, type = 'danger') => {
        if (!alertBox) return;
        alertBox.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>`;
    };

    const syncSummary = (cartData) => {
        if (!cartData) return;
        if (!cartData.items || cartData.items.length === 0) {
            window.location.reload();
            return;
        }

        const totalQtyEl = document.getElementById('cart-total-qty');
        const subtotalEl = document.getElementById('summary-subtotal');
        const pctEl = document.getElementById('summary-percent-discount');
        const fixEl = document.getElementById('summary-fixed-discount');
        const afterEl = document.getElementById('summary-after-discount');

        if (totalQtyEl) totalQtyEl.textContent = cartData.tong_so_luong;
        if (subtotalEl) subtotalEl.textContent = formatMoney(cartData.tong_tien_hang);
        if (pctEl) pctEl.textContent = '-' + formatMoney(cartData.giam_gia_phan_tram);
        if (fixEl) fixEl.textContent = '-' + formatMoney(cartData.giam_gia_co_dinh);
        if (afterEl) afterEl.textContent = formatMoney(cartData.tam_tinh_sau_giam);

        cartData.items.forEach((item) => {
            const row = document.querySelector(`tr[data-line-id="${item.id}"]`);
            if (!row) return;
            const qtyInput = row.querySelector('.input-line-qty');
            const subEl = row.querySelector('.line-subtotal');
            if (qtyInput) qtyInput.value = item.so_luong;
            if (subEl) subEl.textContent = formatMoney(item.thanh_tien);
        });

        const couponListEl = document.getElementById('applied-coupons-list');
        if (couponListEl && Array.isArray(cartData.coupons)) {
            couponListEl.innerHTML = cartData.coupons.map((c) => `
                <div class="d-flex justify-content-between align-items-center p-2 rounded border bg-light" data-coupon-id="${c.id}">
                    <div>
                        <span class="badge bg-success me-1">${c.ma}</span>
                        <small class="fw-semibold">${c.ten}</small>
                        <div class="small text-success">Giảm: -${formatMoney(c.so_tien_giam)}</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-link text-danger text-decoration-none btn-remove-coupon" data-coupon-id="${c.id}" title="Gỡ mã">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            `).join('');
        }
    };

    const callApi = async (url, method, body = null) => {
        const options = {
            method,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        };
        if (body !== null) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }
        const res = await fetch(url, options);
        if (res.status === 204) {
            return { success: true, noContent: true };
        }
        const json = await res.json();
        if (!res.ok || !json.success) {
            throw new Error(json.message || 'Có lỗi xảy ra khi cập nhật giỏ hàng.');
        }
        return json;
    };

    const itemsBody = document.getElementById('cart-items-body');
    if (itemsBody) {
        itemsBody.addEventListener('click', async (e) => {
            const row = e.target.closest('tr[data-line-id]');
            if (!row) return;
            const lineId = row.dataset.lineId;
            const input = row.querySelector('.input-line-qty');
            const currentQty = parseInt(input?.value || '1', 10);

            try {
                if (e.target.closest('.btn-qty-minus')) {
                    if (currentQty <= 1) return;
                    const res = await callApi(`/api/v1/gio-hang/${lineId}`, 'PATCH', { so_luong: currentQty - 1 });
                    syncSummary(res.data);
                } else if (e.target.closest('.btn-qty-plus')) {
                    const res = await callApi(`/api/v1/gio-hang/${lineId}`, 'PATCH', { so_luong: currentQty + 1 });
                    syncSummary(res.data);
                } else if (e.target.closest('.btn-remove-line')) {
                    await callApi(`/api/v1/gio-hang/${lineId}`, 'DELETE');
                    row.remove();
                    const fresh = await callApi('/api/v1/gio-hang', 'GET');
                    syncSummary(fresh.data);
                }
            } catch (err) {
                showAlert(err.message, 'danger');
            }
        });

        itemsBody.addEventListener('change', async (e) => {
            const input = e.target.closest('.input-line-qty');
            if (!input) return;
            const row = input.closest('tr[data-line-id]');
            const lineId = row.dataset.lineId;
            const newQty = Math.max(1, parseInt(input.value || '1', 10));
            try {
                const res = await callApi(`/api/v1/gio-hang/${lineId}`, 'PATCH', { so_luong: newQty });
                syncSummary(res.data);
            } catch (err) {
                showAlert(err.message, 'danger');
            }
        });
    }

    const couponForm = document.getElementById('apply-coupon-form');
    if (couponForm) {
        couponForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = document.getElementById('coupon-code-input');
            const code = (input?.value || '').trim();
            if (!code) return;
            try {
                const res = await callApi('/api/v1/ma-giam-gia/ap-dung', 'POST', { ma: code });
                input.value = '';
                syncSummary(res.data);
                showAlert('Áp dụng mã giảm giá thành công.', 'success');
            } catch (err) {
                showAlert(err.message, 'danger');
            }
        });
    }

    const couponList = document.getElementById('applied-coupons-list');
    if (couponList) {
        couponList.addEventListener('click', async (e) => {
            const btn = e.target.closest('.btn-remove-coupon');
            if (!btn) return;
            const couponId = btn.dataset.couponId;
            try {
                await callApi(`/api/v1/ma-giam-gia/${couponId}`, 'DELETE');
                const fresh = await callApi('/api/v1/gio-hang', 'GET');
                syncSummary(fresh.data);
                showAlert('Đã gỡ mã giảm giá.', 'info');
            } catch (err) {
                showAlert(err.message, 'danger');
            }
        });
    }
});
</script>
@endpush