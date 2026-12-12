@extends('layouts.app')

@section('title', 'Liên hệ hỗ trợ')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 fw-bold mb-3" style="color: #5D4037;">Liên hệ & Góp ý</h1>
                <form method="POST" action="{{ url('/lien-he') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="field-ho_ten" class="form-label">Họ và tên <span class="text-danger">*</span></label>
                        <input id="field-ho_ten" type="text" name="ho_ten" class="form-control @error('ho_ten') is-invalid @enderror" value="{{ old('ho_ten', auth()->user()?->name) }}" required>
                        @error('ho_ten') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="field-email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input id="field-email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', auth()->user()?->email) }}" required>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="field-so_dien_thoai" class="form-label">Số điện thoại</label>
                            <input id="field-so_dien_thoai" type="text" name="so_dien_thoai" class="form-control" value="{{ old('so_dien_thoai', auth()->user()?->so_dien_thoai) }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="field-tieu_de" class="form-label">Tiêu đề <span class="text-danger">*</span></label>
                        <input id="field-tieu_de" type="text" name="tieu_de" class="form-control @error('tieu_de') is-invalid @enderror" value="{{ old('tieu_de') }}" required>
                        @error('tieu_de') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="field-noi_dung" class="form-label">Nội dung <span class="text-danger">*</span></label>
                        <textarea id="field-noi_dung" name="noi_dung" rows="4" class="form-control @error('noi_dung') is-invalid @enderror" required>{{ old('noi_dung') }}</textarea>
                        @error('noi_dung') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="btn text-white" style="background-color: #5D4037;">Gửi liên hệ</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
