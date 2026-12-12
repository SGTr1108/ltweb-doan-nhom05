@props(['product'])

<li class="card product-card">
    <div class="catalog-product-media">
        @if(filled($product->hinh_anh))
            <img class="product-image" src="{{ asset('storage/'.$product->hinh_anh) }}"
                 alt="Bìa sách {{ $product->ten }}" loading="lazy">
        @else
            <div class="product-placeholder">
                <i class="bi bi-book" aria-hidden="true"></i>
                <span class="visually-hidden">Chưa có ảnh bìa</span>
            </div>
        @endif
    </div>

    <div class="card-body d-flex flex-column align-items-start">
        <h2 class="h6 product-title mb-2">
            <a class="d-inline-block py-2" href="{{ url('/san-pham/'.rawurlencode($product->slug)) }}">
                {{ $product->ten }}
            </a>
        </h2>
        <p class="price text-break mt-auto mb-2">{{ number_format($product->gia_ban, 0, ',', '.') }} ₫</p>

        @if($product->so_luong_ton > 0)
            <span class="badge rounded-pill catalog-stock catalog-stock-available"><i class="bi bi-check-circle" aria-hidden="true"></i> Còn hàng</span>
        @else
            <span class="badge rounded-pill catalog-stock"><i class="bi bi-dash-circle" aria-hidden="true"></i> Hết hàng</span>
        @endif

        <p class="small text-muted mt-2 mb-0">
            @if($product->danh_gias_count > 0)
                <i class="bi bi-star-fill" aria-hidden="true"></i>
                {{ number_format($product->danh_gias_avg_so_sao, 1, ',', '.') }}/5
                ({{ $product->danh_gias_count }} lượt đánh giá)
            @else
                Chưa có đánh giá
            @endif
        </p>
    </div>
</li>
