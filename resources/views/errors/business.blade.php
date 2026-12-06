<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Yeu cau khong thanh cong</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="container py-5">
        <h1 class="h3">Yeu cau khong thanh cong</h1>
        <p>{{ $message ?? 'Vui long thu lai.' }}</p>
        <a href="{{ url('/') }}" class="btn btn-primary">
            Ve trang chu
        </a>
    </main>
</body>
</html>
