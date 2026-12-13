<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('css/brand/favicon.png') }}">
    <title>@yield('title', 'Quản trị') | LTW01 Admin</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <a class="skip-link" href="#admin-main">
        Chuyển đến nội dung chính
    </a>

    <div class="d-lg-flex min-vh-100">
        @include('layouts.partials.admin-sidebar')

        <div class="admin-content">
            <header class="bg-surface border-bottom p-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button"
                                class="btn btn-outline-primary d-lg-none icon-button"
                                data-bs-toggle="offcanvas"
                                data-bs-target="#admin-sidebar"
                                aria-controls="admin-sidebar"
                                aria-label="Mở menu quản trị">
                            <i class="bi bi-list" aria-hidden="true"></i>
                        </button>

                        <span class="fw-bold">
                            Quản trị cửa hàng
                        </span>
                    </div>

                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="small">
                            {{ auth()->user()?->name ?? 'Admin' }}
                        </span>

                        <a href="{{ url('/') }}"
                           class="btn btn-outline-primary">
                            Xem cửa hàng
                        </a>

                        @auth
                            <form action="{{ url('/dang-xuat') }}"
                                  method="POST">
                                @csrf
                                <button type="submit"
                                        class="btn btn-primary">
                                    Đăng xuất
                                </button>
                            </form>
                        @endauth
                    </div>
                </div>
            </header>

            <main id="admin-main"
                  class="p-3 p-lg-4"
                  tabindex="-1">
                @include('layouts.partials.flash')

                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
