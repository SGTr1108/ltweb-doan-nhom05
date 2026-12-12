@extends('layouts.app')

@section('title', 'Tài khoản cá nhân')

@section('content')
<h1 class="visually-hidden">@yield('title')</h1>
<div class="row g-4 my-2">
    <div class="col-12 col-md-3">
        <div class="list-group shadow-sm">
            <a href="{{ route('account.profile') }}" class="list-group-item list-group-item-action active" style="background-color: #5D4037; border-color: #5D4037;">
                Thông tin cá nhân
            </a>
            <a href="{{ route('account.addresses.index') }}" class="list-group-item list-group-item-action">
                Sổ địa chỉ nhận hàng
            </a>
        </div>
    </div>

    <div class="col-12 col-md-9">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3" style="color: #5D4037;">Thông tin hồ sơ</h2>
                <form method="POST" action="{{ route('account.profile.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="profile-email" class="form-label fw-medium">Email</label>
                        <input id="profile-email" type="email" class="form-control bg-light" value="{{ $user->email }}" disabled>
                    </div>
                    <div class="mb-3">
                        <label for="name" class="form-label fw-medium">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="so_dien_thoai" class="form-label fw-medium">Số điện thoại</label>
                        <input type="text" id="so_dien_thoai" name="so_dien_thoai" class="form-control @error('so_dien_thoai') is-invalid @enderror" value="{{ old('so_dien_thoai', $user->so_dien_thoai) }}">
                        @error('so_dien_thoai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="btn text-white" style="background-color: #5D4037;">Lưu thay đổi</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3" style="color: #5D4037;">Đổi mật khẩu</h2>
                <form method="POST" action="{{ route('account.password.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="current_password" class="form-label fw-medium">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                        <input type="password" id="current_password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                        @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label fw-medium">Mật khẩu mới <span class="text-danger">*</span></label>
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label fw-medium">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn text-white" style="background-color: #5D4037;">Cập nhật mật khẩu</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
