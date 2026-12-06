@extends('layouts.admin')

@section('title', 'Cập nhật mã giảm giá')

@section('content')
    <h1 class="h4 fw-bold mb-3">Cập nhật mã giảm giá {{ $maGiamGia->ma }}</h1>
    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.ma-giam-gia.update', $maGiamGia) }}" method="post" novalidate>
                @csrf
                @method('PUT')
                @include('admin.ma-giam-gia._form', ['maGiamGia' => $maGiamGia])
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                    <a href="{{ route('admin.ma-giam-gia.index') }}" class="btn btn-outline-secondary">Hủy</a>
                </div>
            </form>
        </div>
    </div>
@endsection
