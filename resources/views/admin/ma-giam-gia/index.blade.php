@extends('layouts.admin')

@section('title', 'Quản lý mã giảm giá')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Quản lý mã giảm giá</h1>
        <a href="{{ route('admin.ma-giam-gia.create') }}" class="btn btn-primary btn-sm">+ Tạo mã giảm giá</a>
    </div>

    <form method="get" action="{{ route('admin.ma-giam-gia.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Tìm theo mã hoặc tên...">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-primary btn-sm">Tìm</button>
            @if ($q !== '')
                <a href="{{ route('admin.ma-giam-gia.index') }}" class="btn btn-link btn-sm">Xóa lọc</a>
            @endif
        </div>
    </form>

    @if ($maGiamGias->isEmpty())
        <x-empty-state title="Chưa có mã giảm giá" message="Không tìm thấy mã giảm giá phù hợp." />
    @else
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Mã</th>
                            <th>Tên / Hiệu lực</th>
                            <th>Mức giảm</th>
                            <th>Đơn tối thiểu</th>
                            <th class="text-center">Đã dùng</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($maGiamGias as $mgg)
                            <tr>
                                <td><code class="fw-bold">{{ $mgg->ma }}</code></td>
                                <td>
                                    <div class="fw-medium">{{ $mgg->ten }}</div>
                                    <div class="small text-muted">
                                        {{ $mgg->bat_dau_at->format('d/m/Y H:i') }} → {{ $mgg->ket_thuc_at->format('d/m/Y H:i') }}
                                    </div>
                                </td>
                                <td class="fw-semibold">
                                    @if ($mgg->loai_giam_gia === \App\Enums\LoaiGiamGia::PHAN_TRAM)
                                        {{ $mgg->gia_tri }}%
                                        @if ($mgg->giam_toi_da)
                                            <div class="small text-muted">Tối đa {{ number_format($mgg->giam_toi_da, 0, ',', '.') }} đ</div>
                                        @endif
                                    @else
                                        {{ number_format($mgg->gia_tri, 0, ',', '.') }} đ
                                    @endif
                                </td>
                                <td>{{ number_format($mgg->gia_tri_don_toi_thieu, 0, ',', '.') }} đ</td>
                                <td class="text-center">{{ $mgg->su_dung_mas_count }} / {{ $mgg->gioi_han_su_dung ?? '∞' }}</td>
                                <td><x-status-badge :status="$mgg->trang_thai" /></td>
                                <td class="text-end">
                                    <form action="{{ route('admin.ma-giam-gia.toggle', $mgg) }}" method="post" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            {{ $mgg->trang_thai === 'hoat_dong' ? 'Khóa' : 'Mở' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.ma-giam-gia.edit', $mgg) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                    <form action="{{ route('admin.ma-giam-gia.destroy', $mgg) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa mã giảm giá này?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <x-pagination :paginator="$maGiamGias" />
    @endif
@endsection
