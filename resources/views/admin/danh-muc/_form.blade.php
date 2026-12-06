<div class="mb-3">
    <label for="ten" class="form-label">Tên danh mục *</label>
    <input type="text" id="ten" name="ten" value="{{ old('ten', $danhMuc->ten ?? '') }}" class="form-control @error('ten') is-invalid @enderror" required>
    @error('ten') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="slug" class="form-label">Slug (để trống để tự tạo)</label>
    <input type="text" id="slug" name="slug" value="{{ old('slug', $danhMuc->slug ?? '') }}" class="form-control @error('slug') is-invalid @enderror">
    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="mo_ta" class="form-label">Mô tả</label>
    <textarea id="mo_ta" name="mo_ta" rows="3" class="form-control @error('mo_ta') is-invalid @enderror">{{ old('mo_ta', $danhMuc->mo_ta ?? '') }}</textarea>
    @error('mo_ta') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="trang_thai" class="form-label">Trạng thái *</label>
    <select id="trang_thai" name="trang_thai" class="form-select @error('trang_thai') is-invalid @enderror" required>
        <option value="hoat_dong" @selected(old('trang_thai', $danhMuc->trang_thai ?? 'hoat_dong') === 'hoat_dong')>Hoạt động</option>
        <option value="vo_hieu_hoa" @selected(old('trang_thai', $danhMuc->trang_thai ?? 'hoat_dong') === 'vo_hieu_hoa')>Vô hiệu hóa</option>
    </select>
    @error('trang_thai') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
