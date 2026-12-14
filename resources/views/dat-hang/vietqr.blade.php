@if ($donHang->phuong_thuc_thanh_toan->value === 'vietqr' && $donHang->trang_thai->value !== 'da_huy')
    @if ($donHang->trang_thai_thanh_toan->value === 'da_thanh_toan')
        <p class="alert alert-success">Thanh toán thành công. Đã nhận thanh toán VietQR. Bạn không cần chuyển thêm tiền.</p>
    @elseif ($donHang->trang_thai_thanh_toan->value === 'chua_thanh_toan' && $donHang->trang_thai->value === 'cho_xac_nhan')
        <section role="status" class="border rounded p-3 mb-4 text-center" data-vietqr="{{ route('don-hang.payment', $donHang->ma_don_hang) }}">
            @if (\App\Services\SePay::enabled())
                <h2 class="h5">VietQR · Chờ thanh toán</h2>
                <img class="img-fluid" width="280" referrerpolicy="no-referrer"
                     src="{{ \App\Services\SePay::qr($donHang) }}" alt="Mã chuyển khoản MB Bank">
                <p>MB Bank · <strong>{{ config('sepay.account') }}</strong><br>
                    Số tiền <strong>{{ number_format($donHang->tong_thanh_toan, 0, ',', '.') }} đ</strong><br>
                    Nội dung <strong>{{ $donHang->ma_don_hang }}</strong></p>
                <p class="small mb-0">Giữ nguyên số tiền và nội dung. Nếu đã chuyển tiền, vui lòng đợi xác nhận và không chuyển lại.</p>
            @else
                <p class="alert alert-warning">VietQR tạm ngừng. Vui lòng liên hệ cửa hàng để kiểm tra thanh toán.</p>
            @endif
        </section>
    @endif
@endif
