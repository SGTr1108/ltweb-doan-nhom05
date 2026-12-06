@extends('layouts.admin')

@section('title', 'Cấu hình giao hàng')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 fw-bold mb-0">Cấu hình giao hàng ngoài KTX</h1>
        <span class="badge text-bg-secondary">Phiên bản {{ $cauHinh->phien_ban ?? 1 }}</span>
    </div>

    <div class="card shadow-sm" style="max-width: 820px;">
        <div class="card-body">
            <form action="{{ route('admin.cau-hinh-giao-hang.update') }}" method="post" novalidate>
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="ten_cua_hang" class="form-label">Tên cửa hàng *</label>
                        <input type="text" id="ten_cua_hang" name="ten_cua_hang" value="{{ old('ten_cua_hang', $cauHinh->ten_cua_hang) }}" class="form-control @error('ten_cua_hang') is-invalid @enderror" required>
                        @error('ten_cua_hang') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="dia_chi_cua_hang" class="form-label">Địa chỉ cửa hàng *</label>
                        <input type="text" id="dia_chi_cua_hang" name="dia_chi_cua_hang" value="{{ old('dia_chi_cua_hang', $cauHinh->dia_chi_cua_hang) }}" class="form-control @error('dia_chi_cua_hang') is-invalid @enderror" required>
                        @error('dia_chi_cua_hang') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="vi_do_cua_hang" class="form-label">Vĩ độ cửa hàng</label>
                        <input type="text" id="vi_do_cua_hang" name="vi_do_cua_hang" value="{{ old('vi_do_cua_hang', $cauHinh->vi_do_cua_hang) }}" class="form-control @error('vi_do_cua_hang') is-invalid @enderror" placeholder="VD: 16.0604000">
                        @error('vi_do_cua_hang') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="kinh_do_cua_hang" class="form-label">Kinh độ cửa hàng</label>
                        <input type="text" id="kinh_do_cua_hang" name="kinh_do_cua_hang" value="{{ old('kinh_do_cua_hang', $cauHinh->kinh_do_cua_hang) }}" class="form-control @error('kinh_do_cua_hang') is-invalid @enderror" placeholder="VD: 108.1591000">
                        @error('kinh_do_cua_hang') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-3">
                        <label for="phi_co_ban" class="form-label">Phí cơ bản (VNĐ) *</label>
                        <input type="number" id="phi_co_ban" name="phi_co_ban" min="0" value="{{ old('phi_co_ban', $cauHinh->phi_co_ban ?? 5000) }}" class="form-control @error('phi_co_ban') is-invalid @enderror" required>
                        @error('phi_co_ban') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-3">
                        <label for="don_gia_moi_km" class="form-label">Đơn giá / km (VNĐ) *</label>
                        <input type="number" id="don_gia_moi_km" name="don_gia_moi_km" min="1" value="{{ old('don_gia_moi_km', $cauHinh->don_gia_moi_km ?? 3000) }}" class="form-control @error('don_gia_moi_km') is-invalid @enderror" required>
                        @error('don_gia_moi_km') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-3">
                        <label for="phi_toi_thieu" class="form-label">Phí tối thiểu (VNĐ) *</label>
                        <input type="number" id="phi_toi_thieu" name="phi_toi_thieu" min="0" value="{{ old('phi_toi_thieu', $cauHinh->phi_toi_thieu ?? 10000) }}" class="form-control @error('phi_toi_thieu') is-invalid @enderror" required>
                        @error('phi_toi_thieu') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-3">
                        <label for="khoang_cach_toi_da_met" class="form-label">Khoảng cách tối đa (m) *</label>
                        <input type="number" id="khoang_cach_toi_da_met" name="khoang_cach_toi_da_met" min="1" value="{{ old('khoang_cach_toi_da_met', $cauHinh->khoang_cach_toi_da_met ?? 10000) }}" class="form-control @error('khoang_cach_toi_da_met') is-invalid @enderror" required>
                        @error('khoang_cach_toi_da_met') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="bat_giao_hang_ngoai" name="bat_giao_hang_ngoai" value="1" @checked(old('bat_giao_hang_ngoai', $cauHinh->bat_giao_hang_ngoai ?? false))>
                            <label class="form-check-label" for="bat_giao_hang_ngoai">Bật giao hàng ngoài ký túc xá (yêu cầu đủ tọa độ cửa hàng)</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Lưu cấu hình</button>
                </div>
            </form>
        </div>
    </div>
@endsection
