<div class="row g-3">
    <div class="col-md-4">
        <label for="ma_khu" class="form-label">Mã khu *</label>
        <input type="text" id="ma_khu" name="ma_khu" value="{{ old('ma_khu', $khuKyTucXa->ma_khu ?? '') }}" class="form-control @error('ma_khu') is-invalid @enderror" required>
        @error('ma_khu') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-8">
        <label for="ten_khu" class="form-label">Tên khu ký túc xá *</label>
        <input type="text" id="ten_khu" name="ten_khu" value="{{ old('ten_khu', $khuKyTucXa->ten_khu ?? '') }}" class="form-control @error('ten_khu') is-invalid @enderror" required>
        @error('ten_khu') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-8">
        <label for="dia_chi" class="form-label">Địa chỉ *</label>
        <input type="text" id="dia_chi" name="dia_chi" value="{{ old('dia_chi', $khuKyTucXa->dia_chi ?? '') }}" class="form-control @error('dia_chi') is-invalid @enderror" required>
        @error('dia_chi') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="phi_giao_hang" class="form-label">Phí giao hàng (VNĐ) *</label>
        <input type="number" id="phi_giao_hang" name="phi_giao_hang" min="0" value="{{ old('phi_giao_hang', $khuKyTucXa->phi_giao_hang ?? 5000) }}" class="form-control @error('phi_giao_hang') is-invalid @enderror" required>
        @error('phi_giao_hang') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="ghi_chu" class="form-label">Ghi chú</label>
        <input type="text" id="ghi_chu" name="ghi_chu" value="{{ old('ghi_chu', $khuKyTucXa->ghi_chu ?? '') }}" class="form-control @error('ghi_chu') is-invalid @enderror">
        @error('ghi_chu') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="trang_thai" name="trang_thai" value="1" @checked(old('trang_thai', $khuKyTucXa->trang_thai ?? true))>
            <label class="form-check-label" for="trang_thai">Đang mở giao hàng đến khu này</label>
        </div>
    </div>
</div>
