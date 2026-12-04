@extends('layouts.app')

@section('title', 'Đăng nhập | BookStore SV')

@section('content')
    <div class="card shadow-sm mx-auto" style="max-width: 440px;">
        <div class="card-body p-4">
            <h1 class="h4 fw-bold mb-3">Đăng nhập</h1>

            <form action="{{ route('login') }}" method="post" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Mật khẩu</label>
                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                    <label class="form-check-label" for="remember">Ghi nhớ đăng nhập</label>
                </div>

                <button type="submit" class="btn btn-primary w-100">Đăng nhập</button>
            </form>

            <hr>
            <div class="small text-muted">
                Tài khoản thử nghiệm (mật khẩu <code>matkhau123</code>):<br>
                • Admin: <code>admin@ltw01.vn</code><br>
                • Sinh viên: <code>sinhvien@ltw01.vn</code>
            </div>
        </div>
    </div>
@endsection
