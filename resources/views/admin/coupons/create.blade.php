@extends('layouts.admin')

@section('title', 'Tạo mã giảm giá | BookStore SV')

@section('content')
    <h1 class="h4 fw-bold mb-3">Tạo mã giảm giá mới</h1>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.coupons.store') }}" method="post" novalidate>
                @csrf
                @include('admin.coupons._form')
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Lưu mã giảm giá</button>
                    <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary">Hủy</a>
                </div>
            </form>
        </div>
    </div>
@endsection
