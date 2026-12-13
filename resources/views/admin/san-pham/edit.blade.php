@extends('layouts.admin')

@section('title', 'Cập nhật sản phẩm')

@section('content')
    <h1 class="h4 fw-bold mb-3">Cập nhật sản phẩm #{{ $sanPham->id }}</h1>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Thông tin sản phẩm</div>
                <div class="card-body">
                    <form action="{{ route('admin.san-pham.update', $sanPham) }}" method="post" enctype="multipart/form-data" novalidate>
                        @csrf
                        @method('PUT')
                        @include('admin.san-pham._form', ['sanPham' => $sanPham])
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                            <a href="{{ route('admin.san-pham.index') }}" class="btn btn-outline-secondary">Quay lại</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">Điều chỉnh tồn kho (IC06)</div>
                <div class="card-body">
                    <p class="mb-2">Tồn kho hiện tại: <strong class="fs-5">{{ $sanPham->so_luong_ton }}</strong></p>
                    <form action="{{ route('admin.san-pham.ton-kho', $sanPham) }}" method="post" novalidate>
                        @csrf
                        <div class="mb-3">
                            <input type="hidden" name="operation_id" value="{{ \Illuminate\Support\Str::uuid() }}">
<label for="so_luong_thay_doi" class="form-label">Số lượng thay đổi (+ nhập / - xuất) *</label>
                            <input type="number" id="so_luong_thay_doi" name="so_luong_thay_doi" class="form-control @error('so_luong_thay_doi') is-invalid @enderror" required>
                            @error('so_luong_thay_doi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="ly_do" class="form-label">Lý do *</label>
                            <input type="text" id="ly_do" name="ly_do" class="form-control @error('ly_do') is-invalid @enderror" placeholder="VD: Nhập thêm sách đầu kỳ" required>
                            @error('ly_do') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <button type="submit" class="btn btn-warning w-100 fw-semibold">Cập nhật tồn kho</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Lịch sử biến động gần đây</div>
                <ul class="list-group list-group-flush small">
                    @forelse ($sanPham->bienDongTonKhos()->latest('id')->limit(5)->get() as $log)
                        <li class="list-group-item d-flex justify-content-between">
                            <div>
                                <div class="fw-medium">{{ $log->ly_do }}</div>
                                <div class="text-muted">{{ $log->ton_truoc }} → {{ $log->ton_sau }}</div>
                            </div>
                            <span class="fw-bold {{ $log->so_luong_thay_doi > 0 ? 'text-success' : 'text-danger' }}">
                                {{ $log->so_luong_thay_doi > 0 ? '+'.$log->so_luong_thay_doi : $log->so_luong_thay_doi }}
                            </span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Chưa có biến động tồn kho.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
