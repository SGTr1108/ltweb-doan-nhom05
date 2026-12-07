@extends('layouts.app')

@section('title', 'Danh sách sản phẩm')

@section('content')
    <div class="page-catalog">
        <x-breadcrumb :items="[['label' => 'Sản phẩm']]" />
        <h1 class="h2 mb-2">Danh sách sản phẩm</h1>

        @if(!isset($searchError))
            @if($searchQuery !== '' && $products->total() > 0)
                <p class="mb-2">Kết quả tìm kiếm cho “{{ $searchQuery }}”.
                    <a href="{{ route('catalog.index') }}">Xóa tìm kiếm</a>
                </p>
            @endif
            <p class="text-muted mb-4">{{ $products->total() }} sản phẩm</p>

            @if($searchQuery !== '' && $products->total() === 0)
                <x-empty-state title="Không tìm thấy sản phẩm phù hợp"
                               :message="'Từ khóa: '.$searchQuery"
                               :action-url="route('catalog.index')"
                               action-label="Xóa tìm kiếm" />
            @elseif($products->isEmpty())
                <x-empty-state title="Chưa có sản phẩm"
                               message="Không có sản phẩm để hiển thị trên trang này."
                               :action-url="url('/')"
                               action-label="Về trang chủ" />
                @if($products->total() > 0)
                    <p class="mt-3">
                        <a href="{{ $searchQuery === '' ? route('catalog.index') : $products->url(1) }}">Về trang sản phẩm đầu tiên</a>
                    </p>
                @endif
            @else
                <ul class="product-grid list-unstyled mb-0">
                    @foreach($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </ul>
                {{ $products->links('catalog.partials.pagination') }}
            @endif
        @endif
    </div>
@endsection
