@extends('layouts.admin')

@section('title', 'Quản lý sản phẩm | BookStore SV')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Quản lý sản phẩm & Tồn kho</h1>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm">+ Thêm sản phẩm</a>
    </div>

    <form method="get" action="{{ route('admin.products.index') }}" class="card card-body shadow-sm mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Tìm kiếm</label>
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Tên, SKU, tác giả...">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Danh mục</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $categoryId === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Học phần</label>
                <select name="course_id" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((string) $courseId === (string) $course->id)>{{ $course->code }} - {{ $course->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Tồn kho</label>
                <select name="stock_status" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    <option value="low" @selected($stockFilter === 'low')>Sắp hết / Hết</option>
                    <option value="out" @selected($stockFilter === 'out')>Đã hết hàng</option>
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-outline-primary btn-sm">Lọc</button>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Danh mục / Học phần</th>
                        <th class="text-end">Giá bán</th>
                        <th class="text-center">Tồn kho</th>
                        <th>Hiển thị</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($product->image)
                                        <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" class="product-thumb">
                                    @else
                                        <div class="product-thumb bg-light d-flex align-items-center justify-content-center text-muted small">N/A</div>
                                    @endif
                                    <div>
                                        <div class="fw-medium">{{ $product->name }}</div>
                                        <div class="small text-muted">
                                            SKU: <code>{{ $product->sku ?: '-' }}</code>
                                            @if ($product->author) · {{ $product->author }} @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>{{ $product->category->name }}</div>
                                @if ($product->course)
                                    <span class="badge bg-info-subtle text-dark">{{ $product->course->code }}</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold">{{ number_format($product->price, 0, ',', '.') }} đ</td>
                            <td class="text-center">
                                @if ($product->isOutOfStock())
                                    <span class="badge bg-danger">Hết hàng (0)</span>
                                @elseif ($product->isLowStock())
                                    <span class="badge bg-warning text-dark">Sắp hết ({{ $product->stock }})</span>
                                @else
                                    <span class="badge bg-success-subtle text-success">{{ $product->stock }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($product->is_active)
                                    <span class="badge bg-success">Đang bán</span>
                                @else
                                    <span class="badge bg-secondary">Ẩn</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                <form action="{{ route('admin.products.destroy', $product) }}" method="post" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn xóa sản phẩm này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Không có sản phẩm nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $products->links() }}</div>
@endsection
