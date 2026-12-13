@extends('layouts.app')

@section('title', 'Quên mật khẩu')

@section('content')
<div class="row justify-content-center my-4">
    <div class="col-12 col-md-8 col-lg-5">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <h1 class="h3 fw-bold" style="color: #5D4037;">Quên mật khẩu</h1>
                    <p class="text-muted small">Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu</p>
                </div>

                <form method="POST" action="{{ route('password.email') }}" novalidate>
                    @csrf

                    <div class="mb-4">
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

                    <div class="d-grid">
                        <button type="submit" class="btn text-white fw-semibold py-2" style="background-color: #5D4037;">
                            Gửi liên kết khôi phục
                        </button>
                    </div>
                </form>

                <hr class="my-4">

                <p class="text-center small mb-0">
                    Nhớ lại mật khẩu?
                    <a href="{{ route('login') }}" class="fw-semibold text-decoration-none" style="color: #5D4037;">
                        Quay lại đăng nhập
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
