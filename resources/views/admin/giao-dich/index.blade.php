@extends('layouts.admin')

@section('title', 'Quản lý giao dịch thanh toán')

@section('content')
    <h1 class="h4 fw-bold mb-3">Quản lý giao dịch & Đối soát</h1>

    <form method="get" action="{{ route('admin.giao-dich.index') }}" class="card card-body shadow-sm mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small mb-1">Tìm kiếm</label>
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Mã giao dịch nội bộ, mã đối tác, mã đơn...">
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">Trạng thái giao dịch</label>
                <select name="trang_thai" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected($trangThai === $st->value)>{{ $st->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-outline-primary btn-sm">Lọc giao dịch</button>
            </div>
        </div>
    </form>

    @if ($giaoDichs->isEmpty())
        <x-empty-state title="Chưa có giao dịch" message="Không tìm thấy giao dịch thanh toán phù hợp." />
    @else
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Mã nội bộ</th>
                            <th>Đơn hàng</th>
                            <th>Phương thức</th>
                            <th class="text-end">Yêu cầu / Thực thu</th>
                            <th>Trạng thái</th>
                            <th class="text-center">Hoàn tiền</th>
                            <th class="text-end">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($giaoDichs as $gd)
                            <tr>
                                <td><code>{{ $gd->ma_giao_dich_noi_bo }}</code></td>
                                <td>
                                    <a href="{{ route('admin.don-hang.show', $gd->don_hang_id) }}" class="text-decoration-none fw-medium">
                                        {{ $gd->donHang->ma_don_hang ?? '#'.$gd->don_hang_id }}
                                    </a>
                                </td>
                                <td>{{ $gd->phuong_thuc->value }}</td>
                                <td class="text-end">
                                    <div>{{ number_format($gd->so_tien_yeu_cau, 0, ',', '.') }} đ</div>
                                    <div class="small text-muted">Thu: {{ number_format($gd->so_tien_thuc_thu, 0, ',', '.') }} đ</div>
                                </td>
                                <td><x-status-badge :status="$gd->trang_thai" /></td>
                                <td class="text-center">{{ $gd->hoanTiens->count() }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.giao-dich.show', $gd) }}" class="btn btn-sm btn-outline-primary">Xem</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <x-pagination :paginator="$giaoDichs" />
    @endif
@endsection
