<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('css/brand/favicon.png') }}">
    <title>@yield('title', 'Trang chủ') | Student Bookstore</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <a class="skip-link" href="#main-content">
        Chuyển đến nội dung chính
    </a>

    <div class="site-wrapper">
        @include('layouts.partials.header')

        <main id="main-content"
              class="site-main py-4"
              tabindex="-1">
            <div class="container-xxl">
                @include('layouts.partials.flash')
                @yield('content')
            </div>
        </main>

        @include('layouts.partials.footer')
    </div>

    @stack('scripts')
</body>
</html>
