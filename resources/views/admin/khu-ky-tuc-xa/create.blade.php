@extends('layouts.admin')

@section('title', 'Thêm khu ký túc xá')

@section('content')
    <h1 class="h4 fw-bold mb-3">Thêm khu ký túc xá mới</h1>
    <div class="card shadow-sm" style="max-width: 720px;">
        <div class="card-body">
            <form action="{{ route('admin.khu-ky-tuc-xa.store') }}" method="post" novalidate>
                @csrf
                @include('admin.khu-ky-tuc-xa._form')
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Lưu khu KTX</button>
                    <a href="{{ route('admin.khu-ky-tuc-xa.index') }}" class="btn btn-outline-secondary">Hủy</a>
                </div>
            </form>
        </div>
    </div>
@endsection
