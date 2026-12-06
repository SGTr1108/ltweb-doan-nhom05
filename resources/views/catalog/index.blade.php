@extends('layouts.app')

@section('title', 'Danh sách sản phẩm')

@section('content')
    <div class="page-catalog">
        <x-breadcrumb :items="[['label' => 'Sản phẩm']]" />
        <h1 class="h2 mb-2">Danh sách sản phẩm</h1>
        <p class="text-muted mb-4">{{ $products->total() }} sản phẩm</p>

        @if($products->isEmpty())
            <x-empty-state title="Chưa có sản phẩm"
                           message="Không có sản phẩm để hiển thị trên trang này."
                           :action-url="url('/')"
                           action-label="Về trang chủ" />
            @if($products->total() > 0)
                <p class="mt-3"><a href="{{ route('catalog.index') }}">Về trang sản phẩm đầu tiên</a></p>
            @endif
        @else
            <ul class="product-grid list-unstyled mb-0">
                @foreach($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </ul>
            {{ $products->withQueryString()->links('catalog.partials.pagination') }}
        @endif
    </div>
@endsection
