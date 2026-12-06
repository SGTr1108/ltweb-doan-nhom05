@php
    $selectedHocPhans = old('hoc_phan_ids', isset($sanPham) ? $sanPham->hocPhans->pluck('id')->all() : []);
@endphp

<div class="row g-3">
    <div class="col-md-4">
        <label for="ma_san_pham" class="form-label">Mã sản phẩm *</label>
        <input type="text" id="ma_san_pham" name="ma_san_pham" value="{{ old('ma_san_pham', $sanPham->ma_san_pham ?? '') }}" class="form-control @error('ma_san_pham') is-invalid @enderror" required>
        @error('ma_san_pham') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-8">
        <label for="ten" class="form-label">Tên sản phẩm *</label>
        <input type="text" id="ten" name="ten" value="{{ old('ten', $sanPham->ten ?? '') }}" class="form-control @error('ten') is-invalid @enderror" required>
        @error('ten') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="danh_muc_id" class="form-label">Danh mục *</label>
        <select id="danh_muc_id" name="danh_muc_id" class="form-select @error('danh_muc_id') is-invalid @enderror" required>
            <option value="">-- Chọn danh mục --</option>
            @foreach ($danhMucs as $dm)
                <option value="{{ $dm->id }}" @selected((string) old('danh_muc_id', $sanPham->danh_muc_id ?? '') === (string) $dm->id)>
                    {{ $dm->ten }}
                </option>
            @endforeach
        </select>
        @error('danh_muc_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-3">
        <label for="gia_ban" class="form-label">Giá bán (VNĐ) *</label>
        <input type="number" id="gia_ban" name="gia_ban" min="1" value="{{ old('gia_ban', $sanPham->gia_ban ?? 10000) }}" class="form-control @error('gia_ban') is-invalid @enderror" required>
        @error('gia_ban') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @if (! isset($sanPham))
        <div class="col-md-3">
            <label for="so_luong_ton" class="form-label">Tồn kho ban đầu *</label>
            <input type="number" id="so_luong_ton" name="so_luong_ton" min="0" value="{{ old('so_luong_ton', 0) }}" class="form-control @error('so_luong_ton') is-invalid @enderror" required>
            @error('so_luong_ton') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    @else
        <div class="col-md-3">
            <label for="trang_thai" class="form-label">Trạng thái *</label>
            <select id="trang_thai" name="trang_thai" class="form-select @error('trang_thai') is-invalid @enderror" required>
                <option value="hoat_dong" @selected(old('trang_thai', $sanPham->trang_thai) === 'hoat_dong')>Hoạt động</option>
                <option value="vo_hieu_hoa" @selected(old('trang_thai', $sanPham->trang_thai) === 'vo_hieu_hoa')>Vô hiệu hóa</option>
            </select>
            @error('trang_thai') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    @endif

    @if (! isset($sanPham))
        <div class="col-md-4">
            <label for="trang_thai" class="form-label">Trạng thái *</label>
            <select id="trang_thai" name="trang_thai" class="form-select @error('trang_thai') is-invalid @enderror" required>
                <option value="hoat_dong" @selected(old('trang_thai', 'hoat_dong') === 'hoat_dong')>Hoạt động</option>
                <option value="vo_hieu_hoa" @selected(old('trang_thai', 'hoat_dong') === 'vo_hieu_hoa')>Vô hiệu hóa</option>
            </select>
            @error('trang_thai') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    @endif

    <div class="col-md-4">
        <label for="tac_gia" class="form-label">Tác giả</label>
        <input type="text" id="tac_gia" name="tac_gia" value="{{ old('tac_gia', $sanPham->tac_gia ?? '') }}" class="form-control @error('tac_gia') is-invalid @enderror">
        @error('tac_gia') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="nha_xuat_ban" class="form-label">Nhà xuất bản / Thương hiệu</label>
        <input type="text" id="nha_xuat_ban" name="nha_xuat_ban" value="{{ old('nha_xuat_ban', $sanPham->nha_xuat_ban ?? '') }}" class="form-control @error('nha_xuat_ban') is-invalid @enderror">
        @error('nha_xuat_ban') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="hoc_phan_ids" class="form-label">Học phần liên quan (chọn nhiều nếu là giáo trình)</label>
        <select id="hoc_phan_ids" name="hoc_phan_ids[]" class="form-select @error('hoc_phan_ids') is-invalid @enderror" multiple size="4">
            @foreach ($hocPhans as $hp)
                <option value="{{ $hp->id }}" @selected(in_array($hp->id, $selectedHocPhans))>
                    {{ $hp->ma_hoc_phan }} - {{ $hp->ten }}
                </option>
            @endforeach
        </select>
        @error('hoc_phan_ids') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="hinh_anh" class="form-label">Hình ảnh (JPG, PNG, WebP tối đa 2MB)</label>
        @if (! empty($sanPham?->hinh_anh))
            <div class="mb-2">
                <img src="{{ asset('storage/'.$sanPham->hinh_anh) }}" alt="{{ $sanPham->ten }}" style="max-height: 90px;" class="rounded border">
            </div>
        @endif
        <input type="file" id="hinh_anh" name="hinh_anh" accept="image/jpeg,image/png,image/webp" class="form-control @error('hinh_anh') is-invalid @enderror">
        @error('hinh_anh') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="mo_ta" class="form-label">Mô tả sản phẩm</label>
        <textarea id="mo_ta" name="mo_ta" rows="4" class="form-control @error('mo_ta') is-invalid @enderror">{{ old('mo_ta', $sanPham->mo_ta ?? '') }}</textarea>
        @error('mo_ta') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
