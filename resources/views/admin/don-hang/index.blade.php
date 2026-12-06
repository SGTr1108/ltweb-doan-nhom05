@extends('layouts.admin')

@section('title', 'Quản lý đơn hàng')

@section('content')
    <h1 class="h4 fw-bold mb-3">Quản lý đơn hàng</h1>

    <form method="get" action="{{ route('admin.don-hang.index') }}" class="card card-body shadow-sm mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small mb-1">Tìm kiếm</label>
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Mã đơn, tên người nhận, số điện thoại...">
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">Trạng thái đơn</label>
                <select name="trang_thai" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected($trangThai === $st->value)>{{ $st->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-outline-primary btn-sm">Lọc đơn hàng</button>
            </div>
        </div>
    </form>

    @if ($donHangs->isEmpty())
        <x-empty-state title="Chưa có đơn hàng" message="Không tìm thấy đơn hàng phù hợp." />
    @else
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Mã đơn</th>
                            <th>Người nhận</th>
                            <th>Hình thức / Thanh toán</th>
                            <th class="text-end">Tổng thanh toán</th>
                            <th>Trạng thái đơn</th>
                            <th>Thanh toán</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($donHangs as $don)
                            <tr>
                                <td class="fw-semibold">{{ $don->ma_don_hang }}</td>
                                <td>
                                    <div>{{ $don->ten_nguoi_nhan }}</div>
                                    <div class="small text-muted">{{ $don->so_dien_thoai_nhan }}</div>
                                </td>
                                <td class="small">
                                    <div>{{ $don->hinh_thuc_nhan_hang->value }}</div>
                                    <div class="text-muted">{{ $don->phuong_thuc_thanh_toan->value }}</div>
                                </td>
                                <td class="text-end fw-semibold">{{ number_format($don->tong_thanh_toan, 0, ',', '.') }} đ</td>
                                <td><x-status-badge :status="$don->trang_thai" /></td>
                                <td><x-status-badge :status="$don->trang_thai_thanh_toan" /></td>
                                <td class="text-end">
                                    <a href="{{ route('admin.don-hang.show', $don) }}" class="btn btn-sm btn-outline-primary">Chi tiết</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <x-pagination :paginator="$donHangs" />
    @endif
@endsection
