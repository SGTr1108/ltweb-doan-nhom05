<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('code') - @yield('title') | Student Bookstore</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 16px;
            background: #F7F2E9;
            color: #30251F;
            font-family: system-ui, sans-serif;
            line-height: 1.6;
        }

        main {
            width: 100%;
            max-width: 560px;
            padding: clamp(20px, 5vw, 48px);
            background: #FFFFFF;
            border: 1px solid #DED5CA;
            border-radius: 16px;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .brand {
            color: #5D4037;
            font-weight: 700;
        }

        .error-code {
            color: #5D4037;
            font-size: clamp(64px, 15vw, 112px);
            font-weight: 800;
            line-height: 1.2;
            margin: 24px 0 12px;
        }

        h1 {
            font-size: clamp(22px, 5vw, 30px);
            line-height: 1.4;
        }

        .message {
            color: #6B5C53;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin-top: 28px;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 20px;
            border: 1px solid #5D4037;
            border-radius: 8px;
            background: #5D4037;
            color: #FFFFFF;
            text-decoration: none;
            font-weight: 600;
        }

        .button:hover {
            background: #3E2723;
        }

        .button:focus-visible {
            outline: 3px solid #5D4037;
            outline-offset: 4px;
        }

        footer {
            margin-top: 32px;
            font-size: 14px;
            color: #6B5C53;
        }
    </style>
</head>
<body>
    <main aria-labelledby="error-title">
        <div class="brand">Student Bookstore</div>

        <div class="error-code" aria-hidden="true">
            @yield('code')
        </div>

        <h1 id="error-title">@yield('title')</h1>

        <p class="message">
            @yield('message')
        </p>

        <div class="actions">
            <a href="{{ url('/') }}" class="button">
                Về trang chủ
            </a>

            @yield('actions')
        </div>

        <footer>
            LTW01 - Student Bookstore
        </footer>
    </main>
</body>
</html>
