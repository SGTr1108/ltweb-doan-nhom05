@extends('layouts.app')

@section('title', 'Sổ địa chỉ nhận hàng')

@section('content')
<h1 class="visually-hidden">@yield('title')</h1>
<div class="row g-4 my-2">
    <div class="col-12 col-md-3">
        <div class="list-group shadow-sm">
            <a href="{{ route('account.profile') }}" class="list-group-item list-group-item-action">
                Thông tin cá nhân
            </a>
            <a href="{{ route('account.addresses.index') }}" class="list-group-item list-group-item-action active" style="background-color: #5D4037; border-color: #5D4037;">
                Sổ địa chỉ nhận hàng
            </a>
        </div>
    </div>

    <div class="col-12 col-md-9">
        {{-- ===== Form thêm địa chỉ mới ===== --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3" style="color: #5D4037;">Thêm địa chỉ mới</h2>
                <form method="POST" action="{{ route('account.addresses.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="field-ten_nguoi_nhan" class="form-label">Tên người nhận <span class="text-danger">*</span></label>
                            <input id="field-ten_nguoi_nhan" type="text" name="ten_nguoi_nhan" class="form-control @error('ten_nguoi_nhan') is-invalid @enderror" value="{{ old('ten_nguoi_nhan') }}" required>
                            @error('ten_nguoi_nhan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="field-so_dien_thoai" class="form-label">Số điện thoại <span class="text-danger">*</span></label>
                            <input id="field-so_dien_thoai" type="text" name="so_dien_thoai" class="form-control @error('so_dien_thoai') is-invalid @enderror" value="{{ old('so_dien_thoai') }}" required>
                            @error('so_dien_thoai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="field-dia_chi_chi_tiet" class="form-label">Địa chỉ chi tiết (Số nhà, tên đường) <span class="text-danger">*</span></label>
                            <input id="field-dia_chi_chi_tiet" type="text" name="dia_chi_chi_tiet" class="form-control @error('dia_chi_chi_tiet') is-invalid @enderror" value="{{ old('dia_chi_chi_tiet') }}" required>
                            @error('dia_chi_chi_tiet') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="field-phuong_xa" class="form-label">Phường / Xã <span class="text-danger">*</span></label>
                            <input id="field-phuong_xa" type="text" name="phuong_xa" class="form-control @error('phuong_xa') is-invalid @enderror" value="{{ old('phuong_xa') }}" required>
                            @error('phuong_xa') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="field-tinh_thanh" class="form-label">Tỉnh / Thành phố <span class="text-danger">*</span></label>
                            <input id="field-tinh_thanh" type="text" name="tinh_thanh" class="form-control @error('tinh_thanh') is-invalid @enderror" value="{{ old('tinh_thanh', 'Đà Nẵng') }}" required>
                            @error('tinh_thanh') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="field-vi_do" class="form-label">Vĩ độ (tùy chọn - dùng tính phí ngoài KTX)</label>
                            <input id="field-vi_do" type="text" name="vi_do" class="form-control @error('vi_do') is-invalid @enderror" value="{{ old('vi_do') }}" placeholder="Ví dụ: 16.061234">
                            @error('vi_do') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="field-kinh_do" class="form-label">Kinh độ (tùy chọn - dùng tính phí ngoài KTX)</label>
                            <input id="field-kinh_do" type="text" name="kinh_do" class="form-control @error('kinh_do') is-invalid @enderror" value="{{ old('kinh_do') }}" placeholder="Ví dụ: 108.151234">
                            @error('kinh_do') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="la_mac_dinh" value="1" id="la_mac_dinh">
                                <label class="form-check-label" for="la_mac_dinh">Đặt làm địa chỉ mặc định</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn text-white mt-3" style="background-color: #5D4037;">Thêm địa chỉ</button>
                </form>
            </div>
        </div>

        {{-- ===== Danh sách địa chỉ ===== --}}
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3" style="color: #5D4037;">Danh sách địa chỉ đã lưu</h2>

                @forelse($addresses as $addr)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                                <div class="fw-bold">
                                    {{ $addr->ten_nguoi_nhan }} — {{ $addr->so_dien_thoai }}
                                    @if($addr->la_mac_dinh)
                                        <span class="badge bg-success ms-2">Mặc định</span>
                                    @endif
                                </div>
                                <div class="text-muted small mt-1">
                                    {{ $addr->dia_chi_chi_tiet }}, {{ $addr->phuong_xa }}, {{ $addr->tinh_thanh }}
                                    @if($addr->vi_do && $addr->kinh_do)
                                        <span class="ms-2 text-secondary">({{ $addr->vi_do }}, {{ $addr->kinh_do }})</span>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" aria-expanded="false" aria-controls="editAddress{{ $addr->id }}" data-bs-toggle="collapse" data-bs-target="#editAddress{{ $addr->id }}">
                                    Sửa
                                </button>
                                @if(!$addr->la_mac_dinh)
                                    <form method="POST" action="{{ route('account.addresses.default', $addr) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Đặt mặc định</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('account.addresses.destroy', $addr) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                </form>
                            </div>
                        </div>

                        {{-- Form sửa địa chỉ (collapse) --}}
                        <div class="collapse mt-3 pt-3 border-top" id="editAddress{{ $addr->id }}">
                            <form method="POST" action="{{ route('account.addresses.update', $addr) }}">
                                @csrf
                                @method('PUT')
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label for="edit-{{ $addr->id }}-ten_nguoi_nhan" class="form-label small">Tên người nhận</label>
                                        <input id="edit-{{ $addr->id }}-ten_nguoi_nhan" type="text" name="ten_nguoi_nhan" class="form-control form-control-sm" value="{{ $addr->ten_nguoi_nhan }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="edit-{{ $addr->id }}-so_dien_thoai" class="form-label small">Số điện thoại</label>
                                        <input id="edit-{{ $addr->id }}-so_dien_thoai" type="text" name="so_dien_thoai" class="form-control form-control-sm" value="{{ $addr->so_dien_thoai }}" required>
                                    </div>
                                    <div class="col-12">
                                        <label for="edit-{{ $addr->id }}-dia_chi_chi_tiet" class="form-label small">Địa chỉ chi tiết</label>
                                        <input id="edit-{{ $addr->id }}-dia_chi_chi_tiet" type="text" name="dia_chi_chi_tiet" class="form-control form-control-sm" value="{{ $addr->dia_chi_chi_tiet }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="edit-{{ $addr->id }}-phuong_xa" class="form-label small">Phường / Xã</label>
                                        <input id="edit-{{ $addr->id }}-phuong_xa" type="text" name="phuong_xa" class="form-control form-control-sm" value="{{ $addr->phuong_xa }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="edit-{{ $addr->id }}-tinh_thanh" class="form-label small">Tỉnh / Thành phố</label>
                                        <input id="edit-{{ $addr->id }}-tinh_thanh" type="text" name="tinh_thanh" class="form-control form-control-sm" value="{{ $addr->tinh_thanh }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="edit-{{ $addr->id }}-vi_do" class="form-label small">Vĩ độ</label>
                                        <input id="edit-{{ $addr->id }}-vi_do" type="text" name="vi_do" class="form-control form-control-sm" value="{{ $addr->vi_do }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="edit-{{ $addr->id }}-kinh_do" class="form-label small">Kinh độ</label>
                                        <input id="edit-{{ $addr->id }}-kinh_do" type="text" name="kinh_do" class="form-control form-control-sm" value="{{ $addr->kinh_do }}">
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="la_mac_dinh" value="1" id="editDefault{{ $addr->id }}" {{ $addr->la_mac_dinh ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="editDefault{{ $addr->id }}">Địa chỉ mặc định</label>
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-sm text-white mt-3" style="background-color: #5D4037;">Lưu cập nhật</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Bạn chưa có địa chỉ nhận hàng nào.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
