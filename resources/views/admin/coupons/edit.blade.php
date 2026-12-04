@extends('layouts.admin')

@section('title', 'Sửa mã giảm giá | BookStore SV')

@section('content')
    <h1 class="h4 fw-bold mb-3">Cập nhật mã giảm giá {{ $coupon->code }}</h1>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.coupons.update', $coupon) }}" method="post" novalidate>
                @csrf
                @method('PUT')
                @include('admin.coupons._form', ['coupon' => $coupon])
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                    <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary">Hủy</a>
                </div>
            </form>
        </div>
    </div>
@endsection
