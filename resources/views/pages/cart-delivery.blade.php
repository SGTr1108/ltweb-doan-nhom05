@extends('layouts.app')

@section('title', 'Giỏ hàng & Tính phí giao hàng')

@section('content')
<div class="row g-4 my-2">
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 fw-bold mb-3" style="color: #5D4037;">Giỏ hàng sinh viên</h1>
                <div class="border rounded p-3 d-flex justify-content-between align-items-center bg-light">
                    <div>
                        <div class="fw-bold">Giáo trình Nhập môn lập trình C (Sản phẩm mẫu)</div>
                        <small class="text-muted">Số lượng: 1 × 65.000 đ</small>
                    </div>
                    <div class="fw-bold text-danger">65.000 đ</div>
                </div>
                <p class="text-muted small mt-3 mb-0">
                    * Chọn hình thức nhận hàng ở khung bên phải để hệ thống tính và xác minh phí giao hàng tự động (TR15 – TR17).
                </p>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3" style="color: #5D4037;">Tính & Xác minh phí giao hàng</h2>

                @guest
                    <div class="alert alert-warning small">
                        Vui lòng <a href="{{ route('login') }}" class="fw-bold">đăng nhập</a> để sử dụng tính năng tính phí giao hàng theo tài khoản.
                    </div>
                @else
                    <div class="mb-3">
                        <label class="form-label fw-medium">Hình thức nhận hàng</label>
                        <select id="deliveryMethod" class="form-select">
                            <option value="nhan_tai_cua_hang">1. Nhận tại quầy cửa hàng (TR15 - Miễn phí)</option>
                            <option value="giao_ky_tuc_xa">2. Giao tận Ký túc xá (TR15)</option>
                            <option value="giao_ngoai_ky_tuc_xa">3. Giao ngoài Ký túc xá theo tọa độ (TR16)</option>
                        </select>
                    </div>

                    <div id="ktxBox" class="mb-3 d-none">
                        <label class="form-label fw-medium">Chọn khu Ký túc xá</label>
                        <select id="ktxId" class="form-select">
                            @foreach($ktxList as $ktx)
                                <option value="{{ $ktx->id }}">{{ $ktx->ten_khu }} ({{ number_format($ktx->phi_giao_hang, 0, ',', '.') }} đ)</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="outsideBox" class="mb-3 d-none">
                        <label class="form-label fw-medium">Chọn địa chỉ nhận hàng (có tọa độ)</label>
                        <select id="addressId" class="form-select">
                            @forelse($addresses as $addr)
                                <option value="{{ $addr->id }}">
                                    {{ $addr->ten_nguoi_nhan }} - {{ $addr->dia_chi_chi_tiet }}
                                    {{ ($addr->vi_do && $addr->kinh_do) ? "({$addr->vi_do}, {$addr->kinh_do})" : '(Chưa có tọa độ)' }}
                                </option>
                            @empty
                                <option value="">Bạn chưa có địa chỉ nào</option>
                            @endforelse
                        </select>
                        <div class="form-text">
                            Quản lý tọa độ địa chỉ tại <a href="{{ route('account.addresses.index') }}">Sổ địa chỉ</a>.
                        </div>
                    </div>

                    <button type="button" id="btnCalculateFee" class="btn text-white w-100 fw-semibold" style="background-color: #5D4037;">
                        Tính & Xác minh phí giao hàng
                    </button>

                    <div id="quoteResult" class="mt-3 p-3 rounded border bg-light d-none"></div>
                @endguest
            </div>
        </div>
    </div>
</div>

@auth
<script>
document.addEventListener('DOMContentLoaded', function () {
    const methodSelect = document.getElementById('deliveryMethod');
    const ktxBox = document.getElementById('ktxBox');
    const outsideBox = document.getElementById('outsideBox');
    const btnCalc = document.getElementById('btnCalculateFee');
    const resultBox = document.getElementById('quoteResult');

    methodSelect.addEventListener('change', function () {
        ktxBox.classList.toggle('d-none', this.value !== 'giao_ky_tuc_xa');
        outsideBox.classList.toggle('d-none', this.value !== 'giao_ngoai_ky_tuc_xa');
        resultBox.classList.add('d-none');
    });

    btnCalc.addEventListener('click', async function () {
        const payload = {
            hinh_thuc_nhan_hang: methodSelect.value,
            khu_ky_tuc_xa_id: document.getElementById('ktxId')?.value || null,
            dia_chi_id: document.getElementById('addressId')?.value || null,
        };

        resultBox.classList.remove('d-none');
        resultBox.innerHTML = '<span class="text-muted small">Đang xác minh phí giao hàng...</span>';

        try {
            const response = await fetch('{{ route("api.delivery.quote") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            });

            const json = await response.json();

            if (!response.ok || !json.success) {
                resultBox.innerHTML = `<div class="text-danger small fw-semibold">Không thể giao hàng: ${json.message || 'Dữ liệu không hợp lệ.'}</div>`;
                return;
            }

            const d = json.data;
            const feeFormatted = new Intl.NumberFormat('vi-VN').format(d.phi_giao_hang) + ' đ';
            const distText = d.khoang_cach_met !== null ? `${(d.khoang_cach_met / 1000).toFixed(2)} km` : 'Áp dụng bảng giá KTX';

            resultBox.innerHTML = `
                <div class="text-success fw-bold mb-1">✓ Xác minh phí giao hàng hợp lệ</div>
                <div class="small"><strong>Phí giao hàng:</strong> <span class="text-danger fw-bold">${feeFormatted}</span></div>
                <div class="small"><strong>Khoảng cách:</strong> ${distText}</div>
                <div class="small"><strong>Địa chỉ áp dụng:</strong> ${d.dia_chi_snapshot}</div>
                <div class="small text-muted"><strong>Hiệu lực báo giá đến:</strong> ${new Date(d.het_han_luc).toLocaleTimeString('vi-VN')}</div>
            `;
        } catch (err) {
            resultBox.innerHTML = '<div class="text-danger small">Lỗi kết nối máy chủ khi tính phí.</div>';
        }
    });
});
</script>
@endauth
@endsection