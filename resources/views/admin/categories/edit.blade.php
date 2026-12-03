@extends('layouts.admin')

@section('title', 'Sửa danh mục | BookStore SV')

@section('content')
    <h1 class="h4 fw-bold mb-3">Cập nhật danh mục #{{ $category->id }}</h1>

    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-body">
            <form action="{{ route('admin.categories.update', $category) }}" method="post" novalidate>
                @csrf
                @method('PUT')
                @include('admin.categories._form', ['category' => $category])
                <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Hủy</a>
            </form>
        </div>
    </div>
@endsection
