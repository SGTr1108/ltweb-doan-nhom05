@extends('layouts.admin')

@section('title', 'Thêm học phần')

@section('content')
    <h1 class="h4 fw-bold mb-3">Thêm học phần mới</h1>
    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-body">
            <form action="{{ route('admin.hoc-phan.store') }}" method="post" novalidate>
                @csrf
                @include('admin.hoc-phan._form')
                <button type="submit" class="btn btn-primary">Lưu học phần</button>
                <a href="{{ route('admin.hoc-phan.index') }}" class="btn btn-outline-secondary">Hủy</a>
            </form>
        </div>
    </div>
@endsection
