@extends('layouts.app')

@section('title', $product->ten)

@section('content')
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="row g-4">
            <div class="col-md-4 text-center">
                @if($product->hinh_anh)
                    <img src="{{ asset('storage/'.$product->hinh_anh) }}" alt="{{ $product->ten }}" class="img-fluid rounded border">
                @else
                    <div class="product-placeholder"><i class="bi bi-book" aria-hidden="true"></i> Chưa có ảnh bìa</div>
                @endif
            </div>
            <div class="col-md-8">
                <span class="badge bg-secondary mb-2">{{ $product->danhMuc->ten ?? 'Sách & VPP' }}</span>
                <h1 class="h3 fw-bold" style="color: #5D4037;">{{ $product->ten }}</h1>

                <div data-review-rating class="mb-2 text-body">
                    @if($product->danh_gias_count > 0)
                        ★ {{ number_format($product->danh_gias_avg_so_sao, 1) }}/5
                        <span class="text-muted small">({{ $product->danh_gias_count }} đánh giá)</span>
                    @else
                        <span class="text-muted small">Chưa có đánh giá</span>
                    @endif
                </div>

                <div class="h4 fw-bold text-danger my-3">{{ number_format($product->gia_ban, 0, ',', '.') }} đ</div>

                @if($product->so_luong_ton > 0 && !auth()->user()?->laAdmin())
                    <form data-submit-once method="post" action="{{ route('cart.store') }}" class="d-flex gap-2 mb-3">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                        <input type="hidden" name="san_pham_id" value="{{ $product->id }}">
                        <label>Số lượng <input class="form-control" name="so_luong" type="number" min="1" max="{{ min(1000,$product->so_luong_ton) }}" value="1" required></label>
                        <button class="btn btn-primary align-self-end">Thêm vào giỏ hàng</button>
                    </form>
                @endif
                <p class="mb-2"><strong>Mã sản phẩm:</strong> {{ $product->ma_san_pham }}</p>
                @if($product->tac_gia)
                    <p class="mb-2"><strong>Tác giả:</strong> {{ $product->tac_gia }}</p>
                @endif
                @if($product->nha_xuat_ban)
                    <p class="mb-2"><strong>Nhà xuất bản:</strong> {{ $product->nha_xuat_ban }}</p>
                @endif
                <p class="mb-3">
                    <strong>Tình trạng:</strong>
                    @if($product->so_luong_ton > 0)
                        <span class="text-success fw-semibold">Còn hàng ({{ $product->so_luong_ton }})</span>
                    @else
                        <span class="text-danger fw-semibold">Hết hàng</span>
                    @endif
                </p>

                @if($product->hocPhans->isNotEmpty())
                    <div class="mb-3">
                        <strong>Học phần liên quan:</strong>
                        @foreach($product->hocPhans as $hp)
                            <span class="badge bg-light text-dark border">{{ $hp->ma_hoc_phan }} - {{ $hp->ten }}</span>
                        @endforeach
                    </div>
                @endif

                <p class="text-muted">{{ $product->mo_ta }}</p>
            </div>
        </div>
    </div>
</div>

{{-- Khu vực Đánh giá sản phẩm --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3" style="color: #5D4037;">Đánh giá từ sinh viên đã mua</h2>

        <p data-review-status role="status"></p>
        @auth
            @if($userReview)
                <form data-review-form method="POST" action="{{ url('/api/v1/danh-gia/' . $userReview->id) }}" class="border rounded p-3 mb-4 bg-light">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    @method('PATCH')
                    <h3 class="h6 fw-bold" style="color: #5D4037;">Chỉnh sửa đánh giá của bạn</h3>
                    <div class="mb-2">
                        <label for="review-stars" class="form-label small fw-medium">Số sao (1–5)</label>
                        <select id="review-stars" name="so_sao" class="form-select form-select-sm w-auto">
                            @for($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}" {{ $userReview->so_sao == $i ? 'selected' : '' }}>{{ $i }} sao</option>
                            @endfor
                        </select>
                    </div>
                    <div class="mb-2">
                        <textarea aria-label="Nội dung đánh giá" maxlength="1000" name="noi_dung" class="form-control form-control-sm" rows="2" placeholder="Chia sẻ cảm nhận về tài liệu...">{{ old('noi_dung', $userReview->noi_dung) }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-sm text-white" style="background-color: #5D4037;">Cập nhật đánh giá</button>
                </form>
            @elseif($canReview)
                <form data-review-form method="POST" action="{{ url('/api/v1/san-pham/' . $product->id . '/danh-gia') }}" class="border rounded p-3 mb-4 bg-light">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <h3 class="h6 fw-bold" style="color: #5D4037;">Viết đánh giá của bạn</h3>
                    <div class="mb-2">
                        <label for="review-stars" class="form-label small fw-medium">Số sao (1–5)</label>
                        <select id="review-stars" name="so_sao" class="form-select form-select-sm w-auto">
                            @for($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}">{{ $i }} sao</option>
                            @endfor
                        </select>
                    </div>
                    <div class="mb-2">
                        <textarea aria-label="Nội dung đánh giá" maxlength="1000" name="noi_dung" class="form-control form-control-sm" rows="2" placeholder="Nhập nhận xét của bạn...">{{ old('noi_dung') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-sm text-white" style="background-color: #5D4037;">Gửi đánh giá</button>
                </form>
            @else
                <div class="alert alert-light border d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                    <span class="small text-muted">
                        Chỉ khách hàng đã mua và hoàn tất đơn hàng chứa sản phẩm này mới được gửi đánh giá.
                    </span>
                </div>
            @endif
        @else
            <div class="alert alert-light border small mb-4">
                Vui lòng <a href="{{ route('login') }}" class="fw-bold">đăng nhập</a> bằng tài khoản đã mua sản phẩm để gửi hoặc chỉnh sửa đánh giá.
            </div>
        @endauth

        @forelse($reviews as $rv)
            <div data-review-id="{{ $rv->id }}" class="border-bottom pb-3 mb-3">
                <div class="d-flex justify-content-between">
                    <strong>{{ $rv->user->name ?? 'Sinh viên' }}</strong>
                    <span data-stars class="text-warning">{{ str_repeat('★', $rv->so_sao) }}{{ str_repeat('☆', 5 - $rv->so_sao) }}</span>
                </div>
                <p data-comment class="mb-1 mt-1 text-break">{{ $rv->noi_dung }}</p>
                <small class="text-muted">{{ $rv->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</small>
            </div>
        @empty
            <p class="text-muted mb-0">Chưa có đánh giá nào cho sản phẩm này.</p>
        @endforelse

        {{ $reviews->links() }}
    </div>
</div>

{{-- Sản phẩm liên quan (IC08) --}}
@if($relatedProducts->isNotEmpty())
    <h2 class="h5 fw-bold mb-3" style="color: #5D4037;">Sản phẩm liên quan</h2>
    <div class="row g-3">
        @foreach($relatedProducts as $item)
            <div class="col-6 col-md-3">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h3 class="h6 fw-bold">
                            <a href="{{ url('/san-pham/' . $item->slug) }}" class="text-decoration-none text-dark">{{ $item->ten }}</a>
                        </h3>
                        <div class="text-danger fw-bold">{{ number_format($item->gia_ban, 0, ',', '.') }} đ</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
