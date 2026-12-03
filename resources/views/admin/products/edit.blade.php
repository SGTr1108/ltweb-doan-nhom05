@extends('layouts.admin')

@section('title', 'Sửa sản phẩm | BookStore SV')

@section('content')
    <h1 class="h4 fw-bold mb-3">Cập nhật sản phẩm #{{ $product->id }}</h1>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.products.update', $product) }}" method="post" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')
                @include('admin.products._form', ['product' => $product])
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Hủy</a>
                </div>
            </form>
        </div>
    </div>
@endsection
