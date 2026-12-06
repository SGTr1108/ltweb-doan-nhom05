@extends('layouts.admin')

@section('title', 'Cập nhật học phần')

@section('content')
    <h1 class="h4 fw-bold mb-3">Cập nhật học phần {{ $hocPhan->ma_hoc_phan }}</h1>
    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-body">
            <form action="{{ route('admin.hoc-phan.update', $hocPhan) }}" method="post" novalidate>
                @csrf
                @method('PUT')
                @include('admin.hoc-phan._form', ['hocPhan' => $hocPhan])
                <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                <a href="{{ route('admin.hoc-phan.index') }}" class="btn btn-outline-secondary">Hủy</a>
            </form>
        </div>
    </div>
@endsection
