@extends('layouts.admin')

@section('title', 'Cảnh báo tồn kho thấp')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1">Cảnh báo tồn kho thấp</h1>
            <p class="text-muted small mb-0">Danh sách sản phẩm có tồn kho ≤ {{ $threshold }}</p>
        </div>
        <a href="{{ route('admin.san-pham.index') }}" class="btn btn-outline-primary btn-sm">Tất cả sản phẩm</a>
    </div>

    @if ($lowStock->isEmpty())
        <x-empty-state title="Tồn kho an toàn" message="Không có sản phẩm nào dưới ngưỡng cảnh báo." icon="check-circle" />
    @else
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Mã SP</th>
                            <th>Tên sản phẩm</th>
                            <th>Danh mục</th>
                            <th class="text-center">Tồn kho</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lowStock as $sp)
                            <tr>
                                <td><code>{{ $sp->ma_san_pham }}</code></td>
                                <td class="fw-medium">{{ $sp->ten }}</td>
                                <td>{{ $sp->danhMuc->ten }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $sp->so_luong_ton === 0 ? 'text-bg-danger' : 'text-bg-warning' }}">
                                        {{ $sp->so_luong_ton }}
                                    </span>
                                </td>
                                <td><x-status-badge :status="$sp->trang_thai" /></td>
                                <td class="text-end">
                                    <a href="{{ route('admin.san-pham.edit', $sp) }}" class="btn btn-sm btn-outline-primary">Nhập / Điều chỉnh</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
