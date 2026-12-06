@extends('layouts.admin')

@section('title', 'Cập nhật khu ký túc xá')

@section('content')
    <h1 class="h4 fw-bold mb-3">Cập nhật khu KTX {{ $khuKyTucXa->ma_khu }}</h1>
    <div class="card shadow-sm" style="max-width: 720px;">
        <div class="card-body">
            <form action="{{ route('admin.khu-ky-tuc-xa.update', $khuKyTucXa) }}" method="post" novalidate>
                @csrf
                @method('PUT')
                @include('admin.khu-ky-tuc-xa._form', ['khuKyTucXa' => $khuKyTucXa])
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                    <a href="{{ route('admin.khu-ky-tuc-xa.index') }}" class="btn btn-outline-secondary">Hủy</a>
                </div>
            </form>
        </div>
    </div>
@endsection
