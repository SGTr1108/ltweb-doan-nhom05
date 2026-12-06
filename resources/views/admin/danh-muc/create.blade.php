@extends('layouts.admin')

@section('title', 'Thêm danh mục')

@section('content')
    <h1 class="h4 fw-bold mb-3">Thêm danh mục mới</h1>
    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-body">
            <form action="{{ route('admin.danh-muc.store') }}" method="post" novalidate>
                @csrf
                @include('admin.danh-muc._form')
                <button type="submit" class="btn btn-primary">Lưu danh mục</button>
                <a href="{{ route('admin.danh-muc.index') }}" class="btn btn-outline-secondary">Hủy</a>
            </form>
        </div>
    </div>
@endsection
