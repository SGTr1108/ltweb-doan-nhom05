@extends('layouts.admin')

@section('title', 'Quản lý sản phẩm')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Quản lý sản phẩm</h1>
        <a href="{{ route('admin.san-pham.create') }}" class="btn btn-primary btn-sm">+ Thêm sản phẩm</a>
    </div>

    <form method="get" action="{{ route('admin.san-pham.index') }}" class="card card-body shadow-sm mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Tìm kiếm</label>
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Tên, mã SP, tác giả...">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Danh mục</label>
                <select name="danh_muc_id" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    @foreach ($danhMucs as $dm)
                        <option value="{{ $dm->id }}" @selected((string) $danhMucId === (string) $dm->id)>{{ $dm->ten }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Trạng thái</label>
                <select name="trang_thai" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    <option value="hoat_dong" @selected($trangThai === 'hoat_dong')>Hoạt động</option>
                    <option value="vo_hieu_hoa" @selected($trangThai === 'vo_hieu_hoa')>Vô hiệu hóa</option>
                </select>
            </div>
            <div class="col-md-2">
                <div class="form-check mb-1">
                    <input type="checkbox" class="form-check-input" id="ton_thap" name="ton_thap" value="1" @checked($tonThap)>
                    <label class="form-check-label small" for="ton_thap">Tồn kho thấp</label>
                </div>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-outline-primary btn-sm">Lọc</button>
            </div>
        </div>
    </form>

    @if ($sanPhams->isEmpty())
        <x-empty-state title="Chưa có sản phẩm" message="Không tìm thấy sản phẩm phù hợp." />
    @else
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Sản phẩm</th>
                            <th>Danh mục / Học phần</th>
                            <th class="text-end">Giá bán</th>
                            <th class="text-center">Tồn kho</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sanPhams as $sp)
                            <tr>
                                <td>
                                    <div class="fw-medium">{{ $sp->ten }}</div>
                                    <div class="small text-muted">
                                        <code>{{ $sp->ma_san_pham }}</code>
                                        @if ($sp->tac_gia) · {{ $sp->tac_gia }} @endif
                                    </div>
                                </td>
                                <td>
                                    <div>{{ $sp->danhMuc->ten }}</div>
                                    @foreach ($sp->hocPhans as $hp)
                                        <span class="badge text-bg-light border">{{ $hp->ma_hoc_phan }}</span>
                                    @endforeach
                                </td>
                                <td class="text-end fw-semibold">{{ number_format($sp->gia_ban, 0, ',', '.') }} đ</td>
                                <td class="text-center">
                                    <span class="badge {{ $sp->so_luong_ton <= config('bookstore.inventory.low_stock_threshold', 5) ? 'text-bg-danger' : 'text-bg-success' }}">
                                        {{ $sp->so_luong_ton }}
                                    </span>
                                </td>
                                <td><x-status-badge :status="$sp->trang_thai" /></td>
                                <td class="text-end">
                                    <a href="{{ route('admin.san-pham.edit', $sp) }}" class="btn btn-sm btn-outline-primary">Sửa / Tồn kho</a>
                                    <form action="{{ route('admin.san-pham.destroy', $sp) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa sản phẩm này?')">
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
        <x-pagination :paginator="$sanPhams" />
    @endif
@endsection
