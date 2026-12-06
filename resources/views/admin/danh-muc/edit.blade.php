@extends('layouts.admin')

@section('title', 'Cập nhật danh mục')

@section('content')
    <h1 class="h4 fw-bold mb-3">Cập nhật danh mục #{{ $danhMuc->id }}</h1>
    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-body">
            <form action="{{ route('admin.danh-muc.update', $danhMuc) }}" method="post" novalidate>
                @csrf
                @method('PUT')
                @include('admin.danh-muc._form', ['danhMuc' => $danhMuc])
                <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                <a href="{{ route('admin.danh-muc.index') }}" class="btn btn-outline-secondary">Hủy</a>
            </form>
        </div>
    </div>
@endsection
