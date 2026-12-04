@extends('layouts.app')

@section('title', $product->name . ' | BookStore SV')

@section('content')
    <!-- Thông tin chi tiết sản phẩm (FR17) -->
    <div class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-12 col-md-4 text-center">
                    @if($product->image)
                        <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="img-fluid rounded border" style="max-height: 320px; object-fit: cover;">
                    @else
                        <div class="bg-light border rounded d-flex align-items-center justify-content-center" style="height: 280px;">
                            <span class="text-muted">Chưa có ảnh sản phẩm</span>
                        </div>
                    @endif
                </div>

                <div class="col-12 col-md-8">
                    <span class="badge bg-secondary mb-2">{{ $product->category->name ?? 'Sản phẩm' }}</span>
                    <h1 class="h3 fw-bold">{{ $product->name }}</h1>

                    <!-- Điểm đánh giá trung bình (FR22) -->
                    <div class="mb-3">
                        <span class="text-warning fw-bold fs-5">★ <span id="avg-rating">{{ $averageRating }}</span>/5</span>
                        <span class="text-muted small">(<span id="total-reviews">{{ $totalReviews }}</span> lượt đánh giá)</span>
                    </div>

                    <div class="h4 text-danger fw-bold mb-3">
                        {{ number_format($product->price, 0, ',', '.') }} đ
                    </div>

                    <p class="mb-3">
                        <strong>Tình trạng:</strong>
                        @if($product->stock > 0)
                            <span class="badge bg-success">Còn hàng ({{ $product->stock }})</span>
                        @else
                            <span class="badge bg-danger">Hết hàng</span>
                        @endif
                    </p>

@if($product->course)
    <p class="mb-3">
        <strong>Học phần liên quan:</strong>
        <span class="badge bg-info text-dark">{{ $product->course->code }} - {{ $product->course->name }}</span>
    </p>
@endif

                    <p class="text-muted">{{ $product->description ?? 'Chưa có mô tả chi tiết cho sản phẩm này.' }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Khu vực Đánh giá sản phẩm (FR19, FR20, FR21, FR96) -->
    <div class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Đánh giá từ sinh viên đã mua</h2>

            <div id="review-alert"></div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @error('review')
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror

            <!-- Form gửi đánh giá (Chỉ hiện khi đủ điều kiện FR21) -->
            @guest
                <div class="alert alert-light border small">
                    Vui lòng <a href="{{ route('login') }}">đăng nhập</a> và hoàn tất đơn hàng có sản phẩm này để gửi đánh giá.
                </div>
            @else
                @if($hasReviewed)
                    <div class="alert alert-info small">Bạn đã gửi đánh giá cho sản phẩm này.</div>
                @elseif($canReview)
                    <form id="review-form" action="{{ route('products.reviews.store', $product->id) }}" method="post" class="border rounded p-3 mb-4 bg-light">
                        @csrf
                        <h3 class="h6 fw-bold mb-3">Viết đánh giá của bạn</h3>
                        <div class="mb-3">
                            <label for="rating" class="form-label small fw-bold">Chọn số sao *</label>
                            <select id="rating" name="rating" class="form-select form-select-sm @error('rating') is-invalid @enderror" style="max-width: 220px;" required>
                                <option value="5">5 sao - Rất hài lòng</option>
                                <option value="4">4 sao - Hài lòng</option>
                                <option value="3">3 sao - Bình thường</option>
                                <option value="2">2 sao - Không hài lòng</option>
                                <option value="1">1 sao - Rất tệ</option>
                            </select>
                            @error('rating') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="comment" class="form-label small fw-bold">Nhận xét chi tiết</label>
                            <textarea id="comment" name="comment" rows="3" class="form-control form-control-sm @error('comment') is-invalid @enderror" placeholder="Chia sẻ cảm nhận về chất lượng giáo trình/sản phẩm..."></textarea>
                            @error('comment') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <button type="submit" id="btn-submit-review" class="btn btn-sm btn-primary">Gửi đánh giá</button>
                    </form>
                @else
                    <div class="alert alert-warning small">
                        Bạn chỉ có thể đánh giá sau khi đặt mua sản phẩm này và đơn hàng đã ở trạng thái <strong>Hoàn tất</strong>.
                    </div>
                @endif
            @endguest

            <!-- Danh sách đánh giá (FR19) -->
            <div id="reviews-list">
                @forelse($reviews as $rev)
                    <div class="border-bottom pb-3 mb-3">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $rev->user->name }}</strong>
                            <small class="text-muted">{{ $rev->created_at->format('d/m/Y H:i') }}</small>
                        </div>
                        <div class="text-warning small mb-1">
                            {{ str_repeat('★', $rev->rating) }}{{ str_repeat('☆', 5 - $rev->rating) }}
                        </div>
                        <p class="mb-0 small">{{ $rev->comment }}</p>
                    </div>
                @empty
                    <p id="no-review-text" class="text-muted small mb-0">Chưa có đánh giá nào cho sản phẩm này.</p>
                @endforelse
            </div>

            <div class="mt-3">
                {{ $reviews->links() }}
            </div>
        </div>
    </div>

    <!-- Sản phẩm cùng danh mục (FR18) -->
    @if($relatedProducts->isNotEmpty())
        <h2 class="h5 fw-bold mb-3">Sản phẩm cùng danh mục</h2>
        <div class="row g-3">
            @foreach($relatedProducts as $item)
                <div class="col-6 col-md-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body d-flex flex-column">
                            <h3 class="h6 fw-bold">
                                <a href="{{ route('products.show', $item->id) }}" class="text-decoration-none text-dark">
                                    {{ $item->name }}
                                </a>
                            </h3>
                            <p class="text-danger fw-bold mt-auto mb-2">{{ number_format($item->price, 0, ',', '.') }} đ</p>
                            <a href="{{ route('products.show', $item->id) }}" class="btn btn-sm btn-outline-primary">Xem chi tiết</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Script gửi đánh giá không tải lại trang bằng Fetch + JSON (FR96) -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('review-form');
            if (!form) return;

            form.addEventListener('submit', async function (e) {
                e.preventDefault();

                const btn = document.getElementById('btn-submit-review');
                const alertBox = document.getElementById('review-alert');
                btn.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value
                        },
                        body: JSON.stringify({
                            rating: document.getElementById('rating').value,
                            comment: document.getElementById('comment').value
                        })
                    });

                    const data = await response.json();

                    if (response.ok) {
                        alertBox.innerHTML = `<div class="alert alert-success small">${data.message}</div>`;
                        document.getElementById('avg-rating').textContent = data.average_rating;
                        document.getElementById('total-reviews').textContent = data.total_reviews;

                        const noReviewText = document.getElementById('no-review-text');
                        if (noReviewText) noReviewText.remove();

                        const stars = '★'.repeat(data.review.rating) + '☆'.repeat(5 - data.review.rating);
                        const newHtml = `
                            <div class="border-bottom pb-3 mb-3">
                                <div class="d-flex justify-content-between">
                                    <strong class="js-name"></strong>
                                    <small class="text-muted js-date"></small>
                                </div>
                                <div class="text-warning small mb-1 js-stars"></div>
                                <p class="mb-0 small js-comment"></p>
                            </div>`;

                        const wrapper = document.createElement('div');
                        wrapper.innerHTML = newHtml.trim();
                        const item = wrapper.firstElementChild;
                        // Dùng textContent để tránh lỗi XSS từ nội dung người dùng nhập
                        item.querySelector('.js-name').textContent = data.review.user_name;
                        item.querySelector('.js-date').textContent = data.review.created_at;
                        item.querySelector('.js-stars').textContent = stars;
                        item.querySelector('.js-comment').textContent = data.review.comment ?? '';
                        document.getElementById('reviews-list').prepend(item);

                        form.remove(); // mỗi người chỉ đánh giá 1 lần
                    } else {
                        let msg = data.message || 'Không thể gửi đánh giá.';
                        if (data.errors) {
                            msg = Object.values(data.errors).flat().join(' ');
                        }
                        alertBox.innerHTML = '';
                        const div = document.createElement('div');
                        div.className = 'alert alert-danger small';
                        div.textContent = msg;
                        alertBox.appendChild(div);
                        btn.disabled = false;
                    }
                } catch (err) {
                    alertBox.innerHTML = '<div class="alert alert-danger small">Có lỗi kết nối, vui lòng thử lại.</div>';
                    btn.disabled = false;
                }
            });
        });
    </script>
@endsection