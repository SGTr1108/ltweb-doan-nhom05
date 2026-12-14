@extends('layouts.admin')

@section('title', 'Chi tiết đơn hàng '.$donHang->ma_don_hang)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Đơn hàng {{ $donHang->ma_don_hang }}</h1>
        <a href="{{ route('admin.don-hang.index') }}" class="btn btn-outline-secondary btn-sm">Quay lại danh sách</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Sản phẩm trong đơn</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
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
                                    <td>{{ $ct->ten_san_pham_snapshot }}</td>
                                    <td class="text-end">{{ number_format($ct->don_gia, 0, ',', '.') }} đ</td>
                                    <td class="text-center">{{ $ct->so_luong }}</td>
                                    <td class="text-end fw-semibold">{{ number_format($ct->thanh_tien, 0, ',', '.') }} đ</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="3" class="text-end">Tạm tính:</td>
                                <td class="text-end">{{ number_format($donHang->tong_tien_hang, 0, ',', '.') }} đ</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end">Giảm giá:</td>
                                <td class="text-end">-{{ number_format($donHang->tong_giam_gia, 0, ',', '.') }} đ</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end">Phí giao hàng:</td>
                                <td class="text-end">{{ number_format($donHang->phi_giao_hang, 0, ',', '.') }} đ</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end fw-bold">Tổng thanh toán:</td>
                                <td class="text-end fw-bold text-primary">{{ number_format($donHang->tong_thanh_toan, 0, ',', '.') }} đ</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Lịch sử trạng thái</div>
                <ul class="list-group list-group-flush small">
                    @forelse ($donHang->lichSuTrangThais as $ls)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-semibold">{{ $ls->trang_thai_cu ?? 'Mới' }} → {{ $ls->trang_thai_moi }}</span>
                                @if ($ls->ly_do)
                                    <div class="text-muted">Lý do: {{ $ls->ly_do }}</div>
                                @endif
                            </div>
                            <span class="text-muted">{{ $ls->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Chưa có lịch sử chuyển trạng thái.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Thông tin giao nhận</div>
                <div class="card-body small">
                    <p class="mb-1"><strong>Người nhận:</strong> {{ $donHang->ten_nguoi_nhan }}</p>
                    <p class="mb-1"><strong>SĐT:</strong> {{ $donHang->so_dien_thoai_nhan }}</p>
                    <p class="mb-1"><strong>Hình thức:</strong> {{ $donHang->hinh_thuc_nhan_hang->value }}</p>
                    <p class="mb-1"><strong>Địa chỉ:</strong> {{ $donHang->dia_chi_nhan_snapshot }}</p>
                    <p class="mb-1"><strong>Trạng thái đơn:</strong> <x-status-badge :status="$donHang->trang_thai" /></p>
                    <p class="mb-0"><strong>Thanh toán ({{ strtoupper($donHang->phuong_thuc_thanh_toan->value) }}):</strong> <x-status-badge :status="$donHang->trang_thai_thanh_toan" /></p>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Chuyển trạng thái đơn (IC05)</div>
                <div class="card-body">
                    @if ($donHang->trang_thai->value==='da_huy' && $donHang->bat_dau_giao_at && !$donHang->hoan_ton_at)
                        <form method="post" action="{{ route('admin.don-hang.return', $donHang) }}">
                            @csrf
                            <button class="btn btn-primary">Xác nhận đã nhận lại hàng</button>
                        </form>
                    @endif
                    @if ($allowedNext === [])
                        <p class="text-muted small mb-0">Đơn hàng đang ở trạng thái kết thúc, không thể chuyển tiếp.</p>
                    @else
                        <form action="{{ route('admin.don-hang.trang-thai', $donHang) }}" method="post">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="operation_id" value="{{ \Illuminate\Support\Str::uuid() }}">
                            @if ($donHang->phuong_thuc_thanh_toan->value==='cod' && in_array('hoan_tat',$allowedNext))
                            <label><input type="checkbox" name="confirm_cod" value="1"> Đã thu đủ {{ number_format($donHang->tong_thanh_toan) }} đ COD</label>
                            @endif
                            <div class="mb-3">
                                <label for="trang_thai_moi" class="form-label">Trạng thái tiếp theo</label>
                                <select id="trang_thai_moi" name="trang_thai_moi" class="form-select form-select-sm" required>
                                    @foreach ($allowedNext as $next)
                                        <option value="{{ $next }}">{{ $next }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="ly_do" class="form-label">Ghi chú / Lý do</label>
                                <input type="text" id="ly_do" name="ly_do" class="form-control form-control-sm">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100">Cập nhật trạng thái</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
