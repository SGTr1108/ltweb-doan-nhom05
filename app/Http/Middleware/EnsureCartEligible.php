<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCartEligible
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null) {
            if (! $user->dangHoatDong()) {
                abort(403, 'Tài khoản của bạn đã bị vô hiệu hóa.');
            }

            if ($user->laAdmin()) {
                abort(403, 'Tài khoản quản trị không thể sử dụng giỏ hàng.');
            }
        }

        return $next($request);
    }
}