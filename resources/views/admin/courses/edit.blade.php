@extends('layouts.admin')

@section('title', 'Sửa học phần | BookStore SV')

@section('content')
    <h1 class="h4 fw-bold mb-3">Cập nhật học phần {{ $course->code }}</h1>

    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-body">
            <form action="{{ route('admin.courses.update', $course) }}" method="post" novalidate>
                @csrf
                @method('PUT')
                @include('admin.courses._form', ['course' => $course])
                <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                <a href="{{ route('admin.courses.index') }}" class="btn btn-outline-secondary">Hủy</a>
            </form>
        </div>
    </div>
@endsection
