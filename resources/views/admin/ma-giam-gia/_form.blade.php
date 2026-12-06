<div class="row g-3">
    <div class="col-md-4">
        <label for="ma" class="form-label">Mã giảm giá *</label>
        <input type="text" id="ma" name="ma" value="{{ old('ma', $maGiamGia->ma ?? '') }}" class="form-control @error('ma') is-invalid @enderror" required>
        @error('ma') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-8">
        <label for="ten" class="form-label">Tên chương trình *</label>
        <input type="text" id="ten" name="ten" value="{{ old('ten', $maGiamGia->ten ?? '') }}" class="form-control @error('ten') is-invalid @enderror" required>
        @error('ten') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="loai_giam_gia" class="form-label">Loại giảm giá *</label>
        @php($currentType = old('loai_giam_gia', isset($maGiamGia) ? $maGiamGia->loai_giam_gia->value : 'phan_tram'))
        <select id="loai_giam_gia" name="loai_giam_gia" class="form-select @error('loai_giam_gia') is-invalid @enderror" required>
            <option value="phan_tram" @selected($currentType === 'phan_tram')>Phần trăm (%)</option>
            <option value="co_dinh" @selected($currentType === 'co_dinh')>Cố định (VNĐ)</option>
        </select>
        @error('loai_giam_gia') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="gia_tri" class="form-label">Giá trị giảm *</label>
        <input type="number" id="gia_tri" name="gia_tri" min="1" value="{{ old('gia_tri', $maGiamGia->gia_tri ?? 10) }}" class="form-control @error('gia_tri') is-invalid @enderror" required>
        @error('gia_tri') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="giam_toi_da" class="form-label">Giảm tối đa (chỉ cho %)</label>
        <input type="number" id="giam_toi_da" name="giam_toi_da" min="1" value="{{ old('giam_toi_da', $maGiamGia->giam_toi_da ?? '') }}" class="form-control @error('giam_toi_da') is-invalid @enderror">
        @error('giam_toi_da') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="gia_tri_don_toi_thieu" class="form-label">Đơn tối thiểu (VNĐ) *</label>
        <input type="number" id="gia_tri_don_toi_thieu" name="gia_tri_don_toi_thieu" min="0" value="{{ old('gia_tri_don_toi_thieu', $maGiamGia->gia_tri_don_toi_thieu ?? 0) }}" class="form-control @error('gia_tri_don_toi_thieu') is-invalid @enderror" required>
        @error('gia_tri_don_toi_thieu') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="gioi_han_su_dung" class="form-label">Giới hạn lượt sử dụng</label>
        <input type="number" id="gioi_han_su_dung" name="gioi_han_su_dung" min="1" value="{{ old('gioi_han_su_dung', $maGiamGia->gioi_han_su_dung ?? '') }}" class="form-control @error('gioi_han_su_dung') is-invalid @enderror">
        @error('gioi_han_su_dung') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="trang_thai" class="form-label">Trạng thái *</label>
        <select id="trang_thai" name="trang_thai" class="form-select @error('trang_thai') is-invalid @enderror" required>
            <option value="hoat_dong" @selected(old('trang_thai', $maGiamGia->trang_thai ?? 'hoat_dong') === 'hoat_dong')>Hoạt động</option>
            <option value="vo_hieu_hoa" @selected(old('trang_thai', $maGiamGia->trang_thai ?? 'hoat_dong') === 'vo_hieu_hoa')>Vô hiệu hóa</option>
        </select>
        @error('trang_thai') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="bat_dau_at" class="form-label">Thời gian bắt đầu *</label>
        <input type="datetime-local" id="bat_dau_at" name="bat_dau_at" value="{{ old('bat_dau_at', isset($maGiamGia) ? $maGiamGia->bat_dau_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}" class="form-control @error('bat_dau_at') is-invalid @enderror" required>
        @error('bat_dau_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="ket_thuc_at" class="form-label">Thời gian kết thúc *</label>
        <input type="datetime-local" id="ket_thuc_at" name="ket_thuc_at" value="{{ old('ket_thuc_at', isset($maGiamGia) ? $maGiamGia->ket_thuc_at->format('Y-m-d\TH:i') : now()->addDays(30)->format('Y-m-d\TH:i')) }}" class="form-control @error('ket_thuc_at') is-invalid @enderror" required>
        @error('ket_thuc_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="mo_ta" class="form-label">Mô tả</label>
        <textarea id="mo_ta" name="mo_ta" rows="2" class="form-control @error('mo_ta') is-invalid @enderror">{{ old('mo_ta', $maGiamGia->mo_ta ?? '') }}</textarea>
        @error('mo_ta') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
