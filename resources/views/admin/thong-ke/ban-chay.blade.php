@extends('layouts.admin')

@section('title', 'Sản phẩm bán chạy')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Sản phẩm bán chạy</h1>
            <p class="text-muted small mb-0">Tổng hợp từ đơn hoàn tất ({{ $from }} → {{ $to }})</p>
        </div>

        <form method="get" action="{{ route('admin.thong-ke.ban-chay') }}" class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label for="tu_ngay" class="form-label small mb-1">Từ ngày</label>
                <input type="date" id="tu_ngay" name="tu_ngay" value="{{ $from }}" class="form-control form-control-sm">
            </div>
            <div>
                <label for="den_ngay" class="form-label small mb-1">Đến ngày</label>
                <input type="date" id="den_ngay" name="den_ngay" value="{{ $to }}" class="form-control form-control-sm">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
        </form>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Mã SP</th>
                        <th>Tên sản phẩm</th>
                        <th class="text-center">Tồn hiện tại</th>
                        <th class="text-end">Số lượng đã bán</th>
                        <th class="text-end">Doanh thu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bestSellers as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td><code>{{ $item->ma_san_pham }}</code></td>
                            <td>
                                <a href="{{ route('admin.san-pham.edit', $item->id) }}" class="text-decoration-none fw-medium">
                                    {{ $item->ten }}
                                </a>
                            </td>
                            <td class="text-center">{{ $item->so_luong_ton }}</td>
                            <td class="text-end fw-bold">{{ $item->tong_so_luong }}</td>
                            <td class="text-end fw-semibold">{{ number_format((int) $item->tong_doanh_thu, 0, ',', '.') }} đ</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Chưa có dữ liệu sản phẩm bán chạy.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
