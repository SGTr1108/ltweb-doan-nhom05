<form method="POST" action="{{ route('account.password.update') }}">
    @csrf
    @method('PUT')
    <div class="mb-3">
        <label for="current_password" class="form-label fw-medium">Mật khẩu hiện tại <span class="text-danger">*</span></label>
        <input type="password" autocomplete="current-password" id="current_password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
        @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="mb-3">
        <label for="password" class="form-label fw-medium">Mật khẩu mới <span class="text-danger">*</span></label>
        <input type="password" autocomplete="new-password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="mb-3">
        <label for="password_confirmation" class="form-label fw-medium">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
        <input type="password" autocomplete="new-password" id="password_confirmation" name="password_confirmation" class="form-control" required>
    </div>
    <button type="submit" class="btn text-white" style="background-color: #5D4037;">Cập nhật mật khẩu</button>
</form>
