@extends('layouts.app')

@section('title', 'Liên hệ hỗ trợ | BookStore SV')

@section('content')
    <div class="card shadow-sm mx-auto" style="max-width: 600px;">
        <div class="card-body p-4">
            <h1 class="h4 fw-bold mb-3">Liên hệ hỗ trợ cửa hàng</h1>
            <p class="text-muted small mb-4">Bạn cần tư vấn giáo trình hoặc hỗ trợ đơn hàng? Hãy gửi thông tin cho chúng tôi.</p>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <form action="{{ route('contact.store') }}" method="post" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="name" class="form-label">Họ và tên *</label>
                    <input type="text" id="name" name="name" value="{{ old('name', auth()->user()->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email liên hệ *</label>
                    <input type="email" id="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="subject" class="form-label">Tiêu đề *</label>
                    <input type="text" id="subject" name="subject" value="{{ old('subject') }}" class="form-control @error('subject') is-invalid @enderror" placeholder="VD: Hỏi về giáo trình Lập trình Web..." required>
                    @error('subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="message" class="form-label">Nội dung hỗ trợ *</label>
                    <textarea id="message" name="message" rows="4" class="form-control @error('message') is-invalid @enderror" required>{{ old('message') }}</textarea>
                    @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-primary w-100">Gửi yêu cầu hỗ trợ</button>
            </form>
        </div>
    </div>
@endsection