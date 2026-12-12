@extends('layouts.app')

@section('title', 'Đặt hàng')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Xác nhận đặt hàng</h1>
        <p class="text-muted mb-0">Điền thông tin nhận hàng và phương thức thanh toán</p>
    </div>
    <a href="{{ route('gio-hang.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Quay lại giỏ hàng
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('dat-hang.store') }}" method="POST" id="checkout-form">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

    <div class="row g-4">
        {{-- Cột trái: Thông tin nhận hàng & Thanh toán --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 fw-bold">
                    <i class="bi bi-person-lines-fill me-1 text-primary"></i> 1. Thông tin người nhận
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="ten_nguoi_nhan" class="form-label fw-semibold">Họ tên người nhận <span class="text-danger">*</span></label>
                            <input type="text"
                                   id="ten_nguoi_nhan"
                                   name="ten_nguoi_nhan"
                                   class="form-control @error('ten_nguoi_nhan') is-invalid @enderror"
                                   value="{{ old('ten_nguoi_nhan', $user->name) }}"
                                   required>
                            @error('ten_nguoi_nhan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="so_dien_thoai_nhan" class="form-label fw-semibold">Số điện thoại <span class="text-danger">*</span></label>
                            <input type="tel"
                                   id="so_dien_thoai_nhan"
                                   name="so_dien_thoai_nhan"
                                   class="form-control @error('so_dien_thoai_nhan') is-invalid @enderror"
                                   value="{{ old('so_dien_thoai_nhan', $user->so_dien_thoai ?? '') }}"
                                   placeholder="09xxxxxxxx"
                                   required>
                            @error('so_dien_thoai_nhan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <label for="ghi_chu_khach_hang" class="form-label fw-semibold">Ghi chú cho cửa hàng (tùy chọn)</label>
                            <textarea id="ghi_chu_khach_hang"
                                      name="ghi_chu_khach_hang"
                                      rows="2"
                                      maxlength="500"
                                      class="form-control"
                                      placeholder="Ví dụ: Giao giờ hành chính, gọi trước khi đến...">{{ old('ghi_chu_khach_hang') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Hình thức nhận hàng --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 fw-bold">
                    <i class="bi bi-truck me-1 text-primary"></i> 2. Hình thức nhận hàng
                </div>
                <div class="card-body">
                    @php
                        $selectedMethod = old('hinh_thuc_nhan_hang', 'nhan_tai_cua_hang');
                    @endphp

                    <div class="d-flex flex-column gap-2 mb-3">
                        <label class="border rounded p-3 d-flex align-items-start gap-2 cursor-pointer">
                            <input type="radio"
                                   name="hinh_thuc_nhan_hang"
                                   value="nhan_tai_cua_hang"
                                   class="form-check-input mt-1 delivery-method-radio"
                                   data-fee="0"
                                   {{ $selectedMethod === 'nhan_tai_cua_hang' ? 'checked' : '' }}>
                            <div>
                                <div class="fw-semibold">Nhận trực tiếp tại Nhà sách Sinh viên</div>
                                <small class="text-muted">Miễn phí vận chuyển · Nhận sách ngay tại quầy thư viện/cửa hàng trường</small>
                            </div>
                        </label>

                        <label class="border rounded p-3 d-flex align-items-start gap-2 cursor-pointer">
                            <input type="radio"
                                   name="hinh_thuc_nhan_hang"
                                   value="giao_ky_tuc_xa"
                                   class="form-check-input mt-1 delivery-method-radio"
                                   {{ $selectedMethod === 'giao_ky_tuc_xa' ? 'checked' : '' }}>
                            <div>
                                <div class="fw-semibold">Giao nội khu Ký túc xá</div>
                                <small class="text-muted">Áp dụng bảng phí cố định theo từng khu KTX</small>
                            </div>
                        </label>

                        <label class="border rounded p-3 d-flex align-items-start gap-2 cursor-pointer">
                            <input type="radio"
                                   name="hinh_thuc_nhan_hang"
                                   value="giao_ngoai_ky_tuc_xa"
                                   class="form-check-input mt-1 delivery-method-radio"
                                   data-fee="{{ max((int) ($cauHinhGiaoHang->phi_toi_thieu ?? 10000), (int) ($cauHinhGiaoHang->phi_co_ban ?? 5000)) }}"
                                   {{ $selectedMethod === 'giao_ngoai_ky_tuc_xa' ? 'checked' : '' }}>
                            <div>
                                <div class="fw-semibold">Giao địa chỉ ngoài Ký túc xá</div>
                                <small class="text-muted">Giao tận nơi theo sổ địa chỉ của bạn</small>
                            </div>
                        </label>
                    </div>

                    {{-- Khu vực chọn KTX --}}
                    <div id="dorm-selector-box" class="{{ $selectedMethod === 'giao_ky_tuc_xa' ? '' : 'd-none' }}">
                        <label for="khu_ky_tuc_xa_id" class="form-label fw-semibold">Chọn khu Ký túc xá <span class="text-danger">*</span></label>
                        <select name="khu_ky_tuc_xa_id" id="khu_ky_tuc_xa_id" class="form-select">
                            <option value="" data-fee="0">-- Chọn khu ký túc xá --</option>
                            @foreach ($khuKyTucXas as $ktx)
                                <option value="{{ $ktx->id }}"
                                        data-fee="{{ (int) $ktx->phi_giao_hang }}"
                                        {{ (string) old('khu_ky_tuc_xa_id') === (string) $ktx->id ? 'selected' : '' }}>
                                    {{ $ktx->ten_khu }} (Phí giao: {{ number_format((int) $ktx->phi_giao_hang, 0, ',', '.') }}đ)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Khu vực chọn Địa chỉ ngoài KTX --}}
                    <div id="address-selector-box" class="{{ $selectedMethod === 'giao_ngoai_ky_tuc_xa' ? '' : 'd-none' }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="dia_chi_id" class="form-label fw-semibold mb-0">Chọn địa chỉ giao hàng <span class="text-danger">*</span></label>
                            <a href="{{ url('/tai-khoan/dia-chi') }}" class="small text-decoration-none">+ Quản lý sổ địa chỉ</a>
                        </div>
                        @if ($diaChis->isEmpty())
                            <div class="alert alert-warning small mb-0">
                                Bạn chưa có địa chỉ giao hàng nào. Vui lòng thêm địa chỉ tại mục <a href="{{ url('/tai-khoan/dia-chi') }}">Sổ địa chỉ</a> trước khi đặt giao ngoài KTX.
                            </div>
                        @else
                            <select name="dia_chi_id" id="dia_chi_id" class="form-select">
                                <option value="">-- Chọn địa chỉ nhận hàng --</option>
                                @foreach ($diaChis as $dc)
                                    <option value="{{ $dc->id }}"
                                            {{ (string) old('dia_chi_id', $dc->la_mac_dinh ? $dc->id : '') === (string) $dc->id ? 'selected' : '' }}>
                                        {{ $dc->ten_nguoi_nhan }} - {{ $dc->dia_chi_chi_tiet }}, {{ $dc->phuong_xa }}, {{ $dc->tinh_thanh }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Phương thức thanh toán --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold">
                    <i class="bi bi-wallet2 me-1 text-primary"></i> 3. Phương thức thanh toán
                </div>
                <div class="card-body">
                    @php
                        $selectedPay = old('phuong_thuc_thanh_toan', 'cod');
                    @endphp
                    <div class="d-flex flex-column gap-2">
                        <label class="border rounded p-3 d-flex align-items-start gap-2">
                            <input type="radio"
                                   name="phuong_thuc_thanh_toan"
                                   value="cod"
                                   class="form-check-input mt-1"
                                   {{ $selectedPay === 'cod' ? 'checked' : '' }}>
                            <div>
                                <div class="fw-semibold">Thanh toán tiền mặt khi nhận hàng (COD)</div>
                                <small class="text-muted">Thanh toán trực tiếp bằng tiền mặt khi nhận sách</small>
                            </div>
                        </label>

                        <label class="border rounded p-3 d-flex align-items-start gap-2">
                            <input type="radio"
                                   name="phuong_thuc_thanh_toan"
                                   value="momo"
                                   class="form-check-input mt-1"
                                   {{ $selectedPay === 'momo' ? 'checked' : '' }}>
                            <div>
                                <div class="fw-semibold">Ví điện tử MoMo</div>
                                <small class="text-muted">Chuyển hướng sang cổng thanh toán MoMo (hiệu lực trong 15 phút)</small>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        {{-- Cột phải: Chi tiết đơn hàng --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold">
                    Đơn hàng của bạn ({{ $cart['tong_so_luong'] }} sản phẩm)
                </div>
                <div class="card-body">
                    <div class="d-flex flex-column gap-3 mb-3">
                        @foreach ($cart['items'] as $item)
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold small">{{ $item['ten'] }}</div>
                                    <small class="text-muted">{{ number_format($item['don_gia'], 0, ',', '.') }}đ × {{ $item['so_luong'] }}</small>
                                </div>
                                <span class="fw-semibold small text-nowrap">
                                    {{ number_format($item['thanh_tien'], 0, ',', '.') }}đ
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Tổng tiền hàng:</span>
                        <span>{{ number_format($cart['tong_tien_hang'], 0, ',', '.') }}đ</span>
                    </div>

                    @if ($cart['tong_giam_gia'] > 0)
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span>Tổng giảm giá:</span>
                            <span>-{{ number_format($cart['tong_giam_gia'], 0, ',', '.') }}đ</span>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Phí giao hàng (tạm tính):</span>
                        <span id="checkout-shipping-fee">0đ</span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold">Tổng thanh toán:</span>
                        <span class="h4 fw-bold text-primary mb-0"
                              id="checkout-grand-total"
                              data-after-discount="{{ $cart['tam_tinh_sau_giam'] }}">
                            {{ number_format($cart['tam_tinh_sau_giam'], 0, ',', '.') }}đ
                        </span>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold" id="btn-submit-order">
                        Hoàn tất đặt hàng
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const radios = document.querySelectorAll('.delivery-method-radio');
    const dormBox = document.getElementById('dorm-selector-box');
    const addrBox = document.getElementById('address-selector-box');
    const dormSelect = document.getElementById('khu_ky_tuc_xa_id');
    const feeEl = document.getElementById('checkout-shipping-fee');
    const totalEl = document.getElementById('checkout-grand-total');
    const afterDiscount = parseInt(totalEl?.dataset.afterDiscount || '0', 10);

    const formatMoney = (v) => new Intl.NumberFormat('vi-VN').format(Number(v || 0)) + 'đ';

    const updateShipping = () => {
        const checked = document.querySelector('.delivery-method-radio:checked');
        const method = checked?.value || 'nhan_tai_cua_hang';

        dormBox?.classList.toggle('d-none', method !== 'giao_ky_tuc_xa');
        addrBox?.classList.toggle('d-none', method !== 'giao_ngoai_ky_tuc_xa');

        let fee = 0;
        if (method === 'giao_ky_tuc_xa' && dormSelect) {
            const opt = dormSelect.options[dormSelect.selectedIndex];
            fee = parseInt(opt?.dataset.fee || '0', 10);
        } else if (method === 'giao_ngoai_ky_tuc_xa') {
            fee = parseInt(checked?.dataset.fee || '0', 10);
        }

        if (feeEl) feeEl.textContent = formatMoney(fee);
        if (totalEl) totalEl.textContent = formatMoney(afterDiscount + fee);
    };

    radios.forEach((r) => r.addEventListener('change', updateShipping));
    dormSelect?.addEventListener('change', updateShipping);
    updateShipping();

    const form = document.getElementById('checkout-form');
    const submitBtn = document.getElementById('btn-submit-order');
    form?.addEventListener('submit', () => {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Đang xử lý đơn hàng...';
        }
    });
});
</script>
@endpush