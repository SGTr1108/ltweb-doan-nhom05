@extends('layouts.admin')

@section('title', 'Đổi mật khẩu')

@section('content')
    <h1 class="h4 fw-bold">Đổi mật khẩu</h1>
    <div class="card card-body col-lg-6">
        @include('account.password-form')
    </div>
@endsection
