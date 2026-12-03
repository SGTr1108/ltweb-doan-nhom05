<div class="row g-3">
    <div class="col-md-4">
        <label for="code" class="form-label">Mã giảm giá * (VD: SINHVIEN10)</label>
        <input type="text" id="code" name="code" value="{{ old('code', $coupon->code ?? '') }}" class="form-control @error('code') is-invalid @enderror" required>
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-8">
        <label for="name" class="form-label">Tên chương trình *</label>
        <input type="text" id="name" name="name" value="{{ old('name', $coupon->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="discount_type" class="form-label">Loại giảm *</label>
        <select id="discount_type" name="discount_type" class="form-select @error('discount_type') is-invalid @enderror" required>
            <option value="percent" @selected(old('discount_type', $coupon->discount_type ?? 'percent') === 'percent')>Phần trăm (%)</option>
            <option value="fixed" @selected(old('discount_type', $coupon->discount_type ?? '') === 'fixed')>Số tiền cố định (VNĐ)</option>
        </select>
        @error('discount_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="discount_value" class="form-label">Giá trị giảm *</label>
        <input type="number" id="discount_value" name="discount_value" min="1" value="{{ old('discount_value', $coupon->discount_value ?? 10) }}" class="form-control @error('discount_value') is-invalid @enderror" required>
        @error('discount_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="min_order_amount" class="form-label">Đơn tối thiểu (VNĐ) *</label>
        <input type="number" id="min_order_amount" name="min_order_amount" min="0" step="1000" value="{{ old('min_order_amount', $coupon->min_order_amount ?? 0) }}" class="form-control @error('min_order_amount') is-invalid @enderror" required>
        @error('min_order_amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="max_uses" class="form-label">Giới hạn lượt dùng</label>
        <input type="number" id="max_uses" name="max_uses" min="1" value="{{ old('max_uses', $coupon->max_uses ?? '') }}" class="form-control @error('max_uses') is-invalid @enderror" placeholder="Để trống nếu không giới hạn">
        @error('max_uses') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="starts_at" class="form-label">Ngày bắt đầu</label>
        <input type="date" id="starts_at" name="starts_at" value="{{ old('starts_at', isset($coupon?->starts_at) ? $coupon->starts_at->format('Y-m-d') : '') }}" class="form-control @error('starts_at') is-invalid @enderror">
        @error('starts_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="expires_at" class="form-label">Ngày kết thúc</label>
        <input type="date" id="expires_at" name="expires_at" value="{{ old('expires_at', isset($coupon?->expires_at) ? $coupon->expires_at->format('Y-m-d') : '') }}" class="form-control @error('expires_at') is-invalid @enderror">
        @error('expires_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" @checked(old('is_active', $coupon->is_active ?? true))>
            <label class="form-check-label" for="is_active">Kích hoạt mã giảm giá</label>
        </div>
    </div>
</div>
