@extends('layouts.admin')

@section('title', 'Tạo mã giảm giá')

@section('content')
    <h1 class="h4 fw-bold mb-3">Tạo mã giảm giá mới</h1>
    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.ma-giam-gia.store') }}" method="post" novalidate>
                @csrf
                @include('admin.ma-giam-gia._form')
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Lưu mã giảm giá</button>
                    <a href="{{ route('admin.ma-giam-gia.index') }}" class="btn btn-outline-secondary">Hủy</a>
                </div>
            </form>
        </div>
    </div>
@endsection
