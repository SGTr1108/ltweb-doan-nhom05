@extends('layouts.app')

@section('title', 'Danh sách sản phẩm - Student Bookstore')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0" style="color: #5D4037;">Tất cả sách & Giáo trình</h1>
    <span class="text-muted small">Hiển thị {{ $products->total() }} sản phẩm</span>
</div>

<div class="row g-4">
    @forelse($products as $item)
        <div class="col-6 col-md-4 col-lg-3">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body d-flex flex-column">
                    <span class="badge bg-secondary align-self-start mb-2">{{ $item->danhMuc->ten ?? 'Sách' }}</span>
                    <h2 class="h6 fw-bold mb-2">
                        <a href="{{ url('/san-pham/' . $item->slug) }}" class="text-decoration-none text-dark">
                            {{ $item->ten }}
                        </a>
                    </h2>
                    <div class="small text-warning mb-2">
                        @if($item->danh_gias_count > 0)
                            ★ {{ number_format($item->danh_gias_avg_so_sao, 1) }}/5 ({{ $item->danh_gias_count }})
                        @else
                            <span class="text-muted">Chưa có đánh giá</span>
                        @endif
                    </div>
                    <div class="mt-auto">
                        <div class="text-danger fw-bold mb-2">{{ number_format($item->gia_ban, 0, ',', '.') }} đ</div>
                        <a href="{{ url('/san-pham/' . $item->slug) }}" class="btn btn-sm text-white w-100" style="background-color: #5D4037;">
                            Xem chi tiết
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <p class="text-muted">Hiện chưa có sản phẩm nào.</p>
        </div>
    @endforelse
</div>

<div class="mt-4">
    {{ $products->links() }}
</div>
@endsection