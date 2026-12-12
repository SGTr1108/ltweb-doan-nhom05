@extends('layouts.app')

@section('title', 'Trang chủ')

@section('content')
    <div class="page-home">
        <section class="home-hero bg-brand rounded-3 p-4 p-md-5 mb-4" aria-labelledby="home-title">
            <div class="row align-items-center g-4">
                <div class="col-12 col-md-7">
                    <h1 id="home-title" class="home-hero-title mb-3">Khám phá sách và giáo trình</h1>
                    <p class="home-hero-description mb-4">Tìm giáo trình theo danh mục và xem những đầu sách mới tại Student Bookstore.</p>
                    <x-button variant="accent" :href="url('/san-pham')"
                              class="d-inline-flex align-items-center gap-2">
                        Xem tất cả sản phẩm <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </x-button>
                </div>
                <div class="col-12 col-md-5" aria-hidden="true">
                    <div class="home-hero-art">
                        <i class="bi bi-book-half"></i>
                    </div>
                </div>
            </div>
        </section>

        <section class="mb-4" aria-labelledby="home-categories">
            <h2 id="home-categories" class="h4 mb-3">Danh mục</h2>

            @if($categories->isEmpty())
                <x-empty-state title="Chưa có danh mục" message="Danh mục sách sẽ được cập nhật tại đây." />
            @else
                <ul class="list-unstyled row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3 mb-0">
                    @foreach($categories as $category)
                        @php
                            $icon = match ($category->slug) {
                                'lap-trinh' => 'code-slash',
                                'co-so-du-lieu' => 'database',
                                'mang-va-he-thong' => 'diagram-3',
                                'toan-va-thuat-toan' => 'calculator',
                                'cong-nghe-phan-mem' => 'layers',
                                default => 'book',
                            };
                        @endphp
                        <li class="col">
                            <a href="{{ url()->query('/san-pham', ['danh_muc' => $category->id]) }}"
                               class="card home-category h-100 align-items-start gap-2 p-3 text-decoration-none fw-semibold">
                                <i class="bi bi-{{ $icon }} home-category-icon" aria-hidden="true"></i>
                                <span>{{ $category->ten }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="mb-4" aria-labelledby="home-products">
            <h2 id="home-products" class="h4 mb-3">Sản phẩm mới</h2>

            @if($products->isEmpty())
                <x-empty-state title="Chưa có sản phẩm" message="Sách và giáo trình mới sẽ xuất hiện tại đây." />
            @else
                <ul class="product-grid list-unstyled mb-0">
                    @foreach($products as $product)
                        <li class="card product-card home-product">
                            <div class="home-product-media">
                                @if(filled($product->hinh_anh))
                                    <img class="product-image" src="{{ asset('storage/'.$product->hinh_anh) }}"
                                         alt="Bìa sách {{ $product->ten }}" loading="lazy">
                                @else
                                    <i class="bi bi-book home-product-placeholder" aria-hidden="true"></i>
                                    <span class="visually-hidden">Chưa có ảnh bìa</span>
                                @endif
                            </div>

                            <div class="card-body d-flex flex-column align-items-start">
                                <h3 class="product-title home-product-title mb-2">
                                    <a href="{{ url('/san-pham/'.rawurlencode($product->slug)) }}"
                                       class="d-inline-flex align-items-center">
                                        {{ $product->ten }}
                                    </a>
                                </h3>
                                <p class="price home-product-price mt-auto mb-2">{{ number_format($product->gia_ban, 0, ',', '.') }} ₫</p>
                                @if($product->so_luong_ton > 0)
                                    <span class="badge rounded-pill home-stock home-stock-available">
                                        <i class="bi bi-check-circle" aria-hidden="true"></i> Còn hàng
                                    </span>
                                @else
                                    <span class="badge rounded-pill home-stock">
                                        <i class="bi bi-dash-circle" aria-hidden="true"></i> Hết hàng
                                    </span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
