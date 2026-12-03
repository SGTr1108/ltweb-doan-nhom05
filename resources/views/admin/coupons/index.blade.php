@extends('layouts.admin')

@section('title', 'Quản lý mã giảm giá | BookStore SV')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Quản lý mã giảm giá</h1>
        <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary btn-sm">+ Tạo mã giảm giá</a>
    </div>

    <form method="get" action="{{ route('admin.coupons.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Tìm theo mã hoặc tên chương trình...">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Tìm</button>
            @if ($q !== '')
                <a href="{{ route('admin.coupons.index') }}" class="btn btn-link btn-sm">Xóa lọc</a>
            @endif
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã</th>
                        <th>Tên chương trình</th>
                        <th>Mức giảm</th>
                        <th>Đơn tối thiểu</th>
                        <th class="text-center">Lượt dùng</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        <tr>
                            <td><code class="fw-bold">{{ $coupon->code }}</code></td>
                            <td>
                                <div class="fw-medium">{{ $coupon->name }}</div>
                                <div class="small text-muted">
                                    {{ $coupon->starts_at?->format('d/m/Y') ?? 'Ngay lập tức' }}
                                    → {{ $coupon->expires_at?->format('d/m/Y') ?? 'Không giới hạn' }}
                                </div>
                            </td>
                            <td class="fw-semibold">
                                @if ($coupon->discount_type === \App\Models\Coupon::TYPE_PERCENT)
                                    {{ $coupon->discount_value }}%
                                @else
                                    {{ number_format($coupon->discount_value, 0, ',', '.') }} đ
                                @endif
                            </td>
                            <td>{{ number_format($coupon->min_order_amount, 0, ',', '.') }} đ</td>
                            <td class="text-center">
                                {{ $coupon->used_count }} / {{ $coupon->max_uses ?? '∞' }}
                            </td>
                            <td>
                                @php($label = $coupon->statusLabel())
                                <span class="badge {{ $label === 'Đang hoạt động' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $label }}
                                </span>
                            </td>
                            <td class="text-end">
                                <form action="{{ route('admin.coupons.toggle', $coupon) }}" method="post" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        {{ $coupon->is_active ? 'Khóa' : 'Mở' }}
                                    </button>
                                </form>
                                <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="post" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn xóa mã giảm giá này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Chưa có mã giảm giá nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $coupons->links() }}</div>
@endsection
