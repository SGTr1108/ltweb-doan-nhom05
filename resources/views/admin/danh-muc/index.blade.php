@extends('layouts.admin')

@section('title', 'Quản lý danh mục')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Quản lý danh mục</h1>
        <a href="{{ route('admin.danh-muc.create') }}" class="btn btn-primary btn-sm">+ Thêm danh mục</a>
    </div>

    <form method="get" action="{{ route('admin.danh-muc.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Tìm theo tên hoặc slug...">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-primary btn-sm">Tìm</button>
            @if ($q !== '')
                <a href="{{ route('admin.danh-muc.index') }}" class="btn btn-link btn-sm">Xóa lọc</a>
            @endif
        </div>
    </form>

    @if ($danhMucs->isEmpty())
        <x-empty-state title="Chưa có danh mục" message="Không tìm thấy danh mục phù hợp." />
    @else
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Tên danh mục</th>
                            <th>Slug</th>
                            <th class="text-center">Số sản phẩm</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($danhMucs as $dm)
                            <tr>
                                <td>#{{ $dm->id }}</td>
                                <td class="fw-medium">{{ $dm->ten }}</td>
                                <td><code>{{ $dm->slug }}</code></td>
                                <td class="text-center">{{ $dm->san_phams_count }}</td>
                                <td><x-status-badge :status="$dm->trang_thai" /></td>
                                <td class="text-end">
                                    <a href="{{ route('admin.danh-muc.edit', $dm) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                    <form action="{{ route('admin.danh-muc.destroy', $dm) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa danh mục này?')">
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
        <x-pagination :paginator="$danhMucs" />
    @endif
@endsection
