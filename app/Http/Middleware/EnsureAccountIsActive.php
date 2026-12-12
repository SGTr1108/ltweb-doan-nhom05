<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        if (! $user instanceof User) {
            abort(403);
        }

        if (! $user->dangHoatDong()) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            abort(403, 'Tai khoan da bi vo hieu hoa.');
        }

        // Reject disabled accounts before checking existing login sessions.
        return app(AuthenticateSession::class)->handle($request, $next);
    }
}
