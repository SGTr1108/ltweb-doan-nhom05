@extends('layouts.app')

@section('title', 'Đăng nhập')

@section('content')
<div class="row justify-content-center my-4">
    <div class="col-12 col-md-8 col-lg-5">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <img class="brand-image auth-logo" src="{{ asset('css/brand/student-bookstore.webp') }}"
                         width="132" height="99" alt="Student Bookstore">
                    <h1 class="h3 fw-bold text-brand">Đăng nhập</h1>
                    <p class="text-muted small">Chào mừng bạn quay lại Student Bookstore</p>
                </div>

                <form method="POST" action="{{ route('login.submit') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                        <input type="email"
                               class="form-control @error('email') is-invalid @enderror"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               placeholder="sinhvien@example.edu.vn"
                               required
                               autofocus>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-medium">Mật khẩu <span class="text-danger">*</span></label>
                        <input type="password"
                               class="form-control @error('password') is-invalid @enderror"
                               id="password"
                               name="password"
                               placeholder="Nhập mật khẩu"
                               required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4 d-flex justify-content-between align-items-center">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label small" for="remember">
                                Ghi nhớ đăng nhập
                            </label>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn text-white fw-semibold py-2" style="background-color: #5D4037;">
                            Đăng nhập
                        </button>
                    </div>
                </form>
                <a class="d-inline-block mt-3" href="{{ route('password.request') }}">Quên mật khẩu?</a>

                <hr class="my-4">

                <p class="text-center small mb-0">
                    Chưa có tài khoản?
                    <a href="{{ route('register') }}" class="fw-semibold text-decoration-none" style="color: #5D4037;">
                        Đăng ký ngay
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
