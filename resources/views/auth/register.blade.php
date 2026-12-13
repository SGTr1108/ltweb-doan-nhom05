@extends('layouts.app')

@section('title', 'Đăng ký tài khoản')

@section('content')
<div class="row justify-content-center my-4">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <img class="brand-image auth-logo" src="{{ asset('css/brand/student-bookstore.webp') }}"
                         width="132" height="99" alt="Student Bookstore">
                    <h1 class="h3 fw-bold text-brand">Đăng ký tài khoản</h1>
                    <p class="text-muted small">Tạo tài khoản sinh viên để đặt sách và theo dõi đơn hàng</p>
                </div>

                <form method="POST" action="{{ route('register.submit') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label fw-medium">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text"
                               class="form-control @error('name') is-invalid @enderror"
                               id="name"
                               name="name"
                               value="{{ old('name') }}"
                               placeholder="Nguyễn Văn A"
                               required
                               autofocus>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                        <input type="email"
                               class="form-control @error('email') is-invalid @enderror"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               placeholder="sinhvien@example.edu.vn"
                               required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="so_dien_thoai" class="form-label fw-medium">Số điện thoại</label>
                        <input type="text"
                               class="form-control @error('so_dien_thoai') is-invalid @enderror"
                               id="so_dien_thoai"
                               name="so_dien_thoai"
                               value="{{ old('so_dien_thoai') }}"
                               placeholder="0901234567">
                        @error('so_dien_thoai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-medium">Mật khẩu <span class="text-danger">*</span></label>
                        <input type="password"
                               class="form-control @error('password') is-invalid @enderror"
                               id="password"
                               name="password"
                               placeholder="Tối thiểu 8 ký tự"
                               required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label fw-medium">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                        <input type="password"
                               class="form-control"
                               id="password_confirmation"
                               name="password_confirmation"
                               placeholder="Nhập lại mật khẩu"
                               required>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn text-white fw-semibold py-2" style="background-color: #5D4037;">
                            Đăng ký tài khoản
                        </button>
                    </div>
                </form>

                <hr class="my-4">

                <p class="text-center small mb-0">
                    Đã có tài khoản?
                    <a href="{{ route('login') }}" class="fw-semibold text-decoration-none" style="color: #5D4037;">
                        Đăng nhập
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
