<div class="row g-3">
    <div class="col-md-8">
        <label for="name" class="form-label">Tên sản phẩm *</label>
        <input type="text" id="name" name="name" value="{{ old('name', $product->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="sku" class="form-label">Mã SKU</label>
        <input type="text" id="sku" name="sku" value="{{ old('sku', $product->sku ?? '') }}" class="form-control @error('sku') is-invalid @enderror" placeholder="VD: GT-WEB-01">
        @error('sku') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="category_id" class="form-label">Danh mục *</label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">-- Chọn danh mục --</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $cat->id)>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>
        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="course_id" class="form-label">Học phần (nếu là giáo trình / sách theo môn)</label>
        <select id="course_id" name="course_id" class="form-select @error('course_id') is-invalid @enderror">
            <option value="">-- Không gắn học phần --</option>
            @foreach ($courses as $course)
                <option value="{{ $course->id }}" @selected((string) old('course_id', $product->course_id ?? '') === (string) $course->id)>
                    {{ $course->code }} - {{ $course->name }}
                </option>
            @endforeach
        </select>
        @error('course_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="author" class="form-label">Tác giả / Biên soạn</label>
        <input type="text" id="author" name="author" value="{{ old('author', $product->author ?? '') }}" class="form-control @error('author') is-invalid @enderror">
        @error('author') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="publisher" class="form-label">Nhà xuất bản / Thương hiệu</label>
        <input type="text" id="publisher" name="publisher" value="{{ old('publisher', $product->publisher ?? '') }}" class="form-control @error('publisher') is-invalid @enderror">
        @error('publisher') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="price" class="form-label">Giá bán (VNĐ) *</label>
        <input type="number" id="price" name="price" min="1000" step="500" value="{{ old('price', $product->price ?? 10000) }}" class="form-control @error('price') is-invalid @enderror" required>
        @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="stock" class="form-label">Số lượng tồn kho *</label>
        <input type="number" id="stock" name="stock" min="0" value="{{ old('stock', $product->stock ?? 0) }}" class="form-control @error('stock') is-invalid @enderror" required>
        @error('stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="low_stock_threshold" class="form-label">Ngưỡng cảnh báo tồn *</label>
        <input type="number" id="low_stock_threshold" name="low_stock_threshold" min="0" value="{{ old('low_stock_threshold', $product->low_stock_threshold ?? 10) }}" class="form-control @error('low_stock_threshold') is-invalid @enderror" required>
        @error('low_stock_threshold') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="image" class="form-label">Ảnh đại diện (JPG, PNG, WebP tối đa 2MB)</label>
        @if (! empty($product?->image))
            <div class="mb-2">
                <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" class="product-thumb">
            </div>
        @endif
        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" class="form-control @error('image') is-invalid @enderror">
        @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Mô tả sản phẩm</label>
        <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $product->description ?? '') }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))>
            <label class="form-check-label" for="is_active">Đang mở bán trên cửa hàng</label>
        </div>
    </div>
</div>
