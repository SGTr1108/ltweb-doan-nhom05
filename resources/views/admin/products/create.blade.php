@extends('layouts.admin')

@section('title', 'Thêm sản phẩm | BookStore SV')

@section('content')
    <h1 class="h4 fw-bold mb-3">Thêm sản phẩm mới</h1>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.products.store') }}" method="post" enctype="multipart/form-data" novalidate>
                @csrf
                @include('admin.products._form')
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Lưu sản phẩm</button>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Hủy</a>
                </div>
            </form>
        </div>
    </div>
@endsection
