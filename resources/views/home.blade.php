@extends('layouts.app')

@section('title', 'Cửa hàng sách & văn phòng phẩm sinh viên')

@section('content')
    <div class="p-4 mb-4 rounded-3 text-white" style="background: linear-gradient(120deg, #123b6d, #1f5ca8);">
        <h1 class="h3 fw-bold mb-2">Cửa hàng Giáo trình, Sách & Văn phòng phẩm Sinh viên</h1>
        <p class="mb-0 text-white-50">Tìm giáo trình theo học phần, đặt hàng nhanh, nhận tại quầy hoặc giao đến ký túc xá.</p>
    </div>

    <form method="get" action="{{ route('home') }}" class="card card-body shadow-sm mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small fw-semibold">Từ khóa</label>
                <input type="text" id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="Tên sách, tác giả, mã SKU...">
            </div>
            <div class="col-md-3">
                <label for="category" class="form-label small fw-semibold">Danh mục</label>
                <select id="category" name="category" class="form-select">
                    <option value="">-- Tất cả danh mục --</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) request('category') === (string) $cat->id)>
                            {{ $cat->name }} ({{ $cat->products_count }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="course" class="form-label small fw-semibold">Học phần</label>
                <select id="course" name="course" class="form-select">
                    <option value="">-- Tất cả học phần --</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((string) request('course') === (string) $course->id)>
                            {{ $course->code }} - {{ $course->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-primary">Tìm kiếm</button>
            </div>
        </div>
    </form>

    <div class="row g-3">
        @forelse ($products as $product)
            <div class="col-sm-6 col-lg-3">
                <div class="card h-100 shadow-sm">
                    @if ($product->image)
                        <img src="{{ asset($product->image) }}" class="card-img-top" alt="{{ $product->name }}" style="height: 180px; object-fit: cover;">
                    @else
                        <div class="bg-light d-flex align-items-center justify-content-center text-muted" style="height: 180px;">
                            Chưa có ảnh
                        </div>
                    @endif
                    <div class="card-body d-flex flex-column">
                        <div class="small text-muted mb-1">
                            {{ $product->category->name }}
                            @if ($product->course)
                                · <span class="badge bg-info-subtle text-dark">{{ $product->course->code }}</span>
                            @endif
                        </div>
                        <h2 class="h6 fw-bold">{{ $product->name }}</h2>
                        @if ($product->author)
                            <p class="small text-muted mb-2">{{ $product->author }}</p>
                        @endif
                        <div class="mt-auto d-flex justify-content-between align-items-center pt-2">
                            <span class="fw-bold text-primary">{{ number_format($product->price, 0, ',', '.') }} đ</span>
                            @if ($product->isOutOfStock())
                                <span class="badge bg-danger">Hết hàng</span>
                            @else
                                <span class="badge bg-success-subtle text-success">Còn {{ $product->stock }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-info">Chưa tìm thấy sản phẩm phù hợp.</div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $products->links() }}
    </div>
@endsection
