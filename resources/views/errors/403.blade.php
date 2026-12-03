@extends('layouts.app')

@section('title', '403 - Không có quyền truy cập')

@section('content')
    <div class="card border-danger shadow-sm mx-auto" style="max-width: 560px;">
        <div class="card-body text-center p-4">
            <h1 class="display-5 fw-bold text-danger">403</h1>
            <h2 class="h5 mb-3">Bạn không có quyền truy cập trang này</h2>
            <p class="text-muted">Khu vực quản trị chỉ dành cho tài khoản có vai trò Quản trị viên (<code>admin</code>).</p>
            <a href="{{ route('home') }}" class="btn btn-primary">Quay lại trang chủ</a>
        </div>
    </div>
@endsection
