@extends('layouts.admin')

@section('title', 'Quản lý học phần | BookStore SV')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Quản lý học phần</h1>
        <a href="{{ route('admin.courses.create') }}" class="btn btn-primary btn-sm">+ Thêm học phần</a>
    </div>

    <form method="get" action="{{ route('admin.courses.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Tìm theo mã, tên học phần, khoa...">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Tìm</button>
            @if ($q !== '')
                <a href="{{ route('admin.courses.index') }}" class="btn btn-link btn-sm">Xóa lọc</a>
            @endif
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã học phần</th>
                        <th>Tên học phần</th>
                        <th>Khoa / Bộ môn</th>
                        <th class="text-center">Số sản phẩm</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($courses as $course)
                        <tr>
                            <td><span class="badge bg-primary">{{ $course->code }}</span></td>
                            <td class="fw-medium">{{ $course->name }}</td>
                            <td>{{ $course->department ?: '-' }}</td>
                            <td class="text-center">{{ $course->products_count }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.courses.edit', $course) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                <form action="{{ route('admin.courses.destroy', $course) }}" method="post" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn xóa học phần này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Chưa có học phần nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $courses->links() }}</div>
@endsection
