<div class="mb-3">
    <label for="ma_hoc_phan" class="form-label">Mã học phần * (VD: INT3306)</label>
    <input type="text" id="ma_hoc_phan" name="ma_hoc_phan" value="{{ old('ma_hoc_phan', $hocPhan->ma_hoc_phan ?? '') }}" class="form-control @error('ma_hoc_phan') is-invalid @enderror" required>
    @error('ma_hoc_phan') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="ten" class="form-label">Tên học phần *</label>
    <input type="text" id="ten" name="ten" value="{{ old('ten', $hocPhan->ten ?? '') }}" class="form-control @error('ten') is-invalid @enderror" required>
    @error('ten') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="mo_ta" class="form-label">Mô tả</label>
    <textarea id="mo_ta" name="mo_ta" rows="3" class="form-control @error('mo_ta') is-invalid @enderror">{{ old('mo_ta', $hocPhan->mo_ta ?? '') }}</textarea>
    @error('mo_ta') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="trang_thai" class="form-label">Trạng thái *</label>
    <select id="trang_thai" name="trang_thai" class="form-select @error('trang_thai') is-invalid @enderror" required>
        <option value="hoat_dong" @selected(old('trang_thai', $hocPhan->trang_thai ?? 'hoat_dong') === 'hoat_dong')>Hoạt động</option>
        <option value="vo_hieu_hoa" @selected(old('trang_thai', $hocPhan->trang_thai ?? 'hoat_dong') === 'vo_hieu_hoa')>Vô hiệu hóa</option>
    </select>
    @error('trang_thai') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
