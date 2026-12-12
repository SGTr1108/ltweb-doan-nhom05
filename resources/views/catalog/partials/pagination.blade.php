@if($paginator->hasPages())
    <nav class="mt-4" aria-label="Phân trang sản phẩm">
        <p class="small text-muted mb-2">
            Hiển thị {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} trong tổng số {{ $paginator->total() }} sản phẩm
        </p>
        <ul class="pagination gap-1 mb-0">
            @if($paginator->onFirstPage())
                <li class="page-item disabled">
                    <span class="page-link">
                        <span aria-hidden="true">‹</span>
                        <span class="visually-hidden">Trang trước (không khả dụng)</span>
                    </span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Trang trước">‹</a>
                </li>
            @endif

            @foreach($elements as $element)
                @if(is_string($element))
                    <li class="page-item disabled" aria-hidden="true"><span class="page-link">{{ $element }}</span></li>
                @else
                    @foreach($element as $page => $url)
                        @if($page === $paginator->currentPage())
                            <li class="page-item active" aria-current="page">
                                <span class="page-link"><span class="visually-hidden">Trang </span>{{ $page }}</span>
                            </li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $url }}" aria-label="Trang {{ $page }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Trang sau">›</a>
                </li>
            @else
                <li class="page-item disabled">
                    <span class="page-link">
                        <span aria-hidden="true">›</span>
                        <span class="visually-hidden">Trang sau (không khả dụng)</span>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
