@extends('layouts.admin')

@section('title', 'Quản lý khu ký túc xá')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Quản lý khu ký túc xá</h1>
        <a href="{{ route('admin.khu-ky-tuc-xa.create') }}" class="btn btn-primary btn-sm">+ Thêm khu KTX</a>
    </div>

    <form method="get" action="{{ route('admin.khu-ky-tuc-xa.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Tìm theo mã khu hoặc tên khu...">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-primary btn-sm">Tìm</button>
            @if ($q !== '')
                <a href="{{ route('admin.khu-ky-tuc-xa.index') }}" class="btn btn-link btn-sm">Xóa lọc</a>
            @endif
        </div>
    </form>

    @if ($khuKyTucXas->isEmpty())
        <x-empty-state title="Chưa có khu KTX" message="Không tìm thấy khu ký túc xá phù hợp." />
    @else
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Mã khu</th>
                            <th>Tên khu</th>
                            <th>Địa chỉ</th>
                            <th class="text-end">Phí giao hàng</th>
                            <th class="text-center">Đơn hàng</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($khuKyTucXas as $khu)
                            <tr>
                                <td><code>{{ $khu->ma_khu }}</code></td>
                                <td class="fw-medium">{{ $khu->ten_khu }}</td>
                                <td class="small">{{ $khu->dia_chi }}</td>
                                <td class="text-end fw-semibold">{{ number_format($khu->phi_giao_hang, 0, ',', '.') }} đ</td>
                                <td class="text-center">{{ $khu->don_hangs_count }}</td>
                                <td><x-status-badge :status="$khu->trang_thai ? 'hoat_dong' : 'vo_hieu_hoa'" /></td>
                                <td class="text-end">
                                    <a href="{{ route('admin.khu-ky-tuc-xa.edit', $khu) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                    <form action="{{ route('admin.khu-ky-tuc-xa.destroy', $khu) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa khu KTX này?')">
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
        <x-pagination :paginator="$khuKyTucXas" />
    @endif
@endsection
