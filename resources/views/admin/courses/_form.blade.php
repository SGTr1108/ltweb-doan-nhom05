<div class="mb-3">
    <label for="code" class="form-label">Mã học phần * (VD: INT3306)</label>
    <input type="text" id="code" name="code" value="{{ old('code', $course->code ?? '') }}" class="form-control @error('code') is-invalid @enderror" required>
    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="name" class="form-label">Tên học phần *</label>
    <input type="text" id="name" name="name" value="{{ old('name', $course->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" required>
    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="department" class="form-label">Khoa / Bộ môn</label>
    <input type="text" id="department" name="department" value="{{ old('department', $course->department ?? '') }}" class="form-control @error('department') is-invalid @enderror">
    @error('department') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="slug" class="form-label">Slug (để trống sẽ tự tạo)</label>
    <input type="text" id="slug" name="slug" value="{{ old('slug', $course->slug ?? '') }}" class="form-control @error('slug') is-invalid @enderror">
    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
