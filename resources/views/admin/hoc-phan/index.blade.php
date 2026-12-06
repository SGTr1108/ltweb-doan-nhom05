@extends('layouts.admin')

@section('title', 'Quản lý học phần')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Quản lý học phần</h1>
        <a href="{{ route('admin.hoc-phan.create') }}" class="btn btn-primary btn-sm">+ Thêm học phần</a>
    </div>

    <form method="get" action="{{ route('admin.hoc-phan.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Tìm theo mã hoặc tên học phần...">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-primary btn-sm">Tìm</button>
            @if ($q !== '')
                <a href="{{ route('admin.hoc-phan.index') }}" class="btn btn-link btn-sm">Xóa lọc</a>
            @endif
        </div>
    </form>

    @if ($hocPhans->isEmpty())
        <x-empty-state title="Chưa có học phần" message="Không tìm thấy học phần phù hợp." />
    @else
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Mã học phần</th>
                            <th>Tên học phần</th>
                            <th class="text-center">Số sản phẩm</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hocPhans as $hp)
                            <tr>
                                <td><code>{{ $hp->ma_hoc_phan }}</code></td>
                                <td class="fw-medium">{{ $hp->ten }}</td>
                                <td class="text-center">{{ $hp->san_phams_count }}</td>
                                <td><x-status-badge :status="$hp->trang_thai" /></td>
                                <td class="text-end">
                                    <a href="{{ route('admin.hoc-phan.edit', $hp) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                    <form action="{{ route('admin.hoc-phan.destroy', $hp) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa học phần này?')">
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
        <x-pagination :paginator="$hocPhans" />
    @endif
@endsection
