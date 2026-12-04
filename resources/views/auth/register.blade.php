@extends('layouts.app')

@section('title', 'Đăng ký tài khoản | BookStore SV')

@section('content')
    <div class="card shadow-sm mx-auto" style="max-width: 500px;">
        <div class="card-body p-4">
            <h1 class="h4 fw-bold mb-3">Đăng ký tài khoản sinh viên</h1>

            <form action="{{ route('register') }}" method="post" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="name" class="form-label">Họ và tên *</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <label for="phone" class="form-label">Số điện thoại</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-7">
                        <label for="dormitory_address" class="form-label">Phòng ký túc xá (nếu có)</label>
                        <input type="text" id="dormitory_address" name="dormitory_address" value="{{ old('dormitory_address') }}" class="form-control" placeholder="VD: KTX Khu A - P305">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Mật khẩu *</label>
                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password_confirmation" class="form-label">Nhập lại mật khẩu *</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Tạo tài khoản</button>
            </form>
        </div>
    </div>
@endsection
