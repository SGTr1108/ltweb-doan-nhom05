<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\GioHangServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::attemptWhen($credentials, fn (User $user) => $user->dangHoatDong(), $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email hoặc mật khẩu không chính xác.',
                ]);
        }

        $user = Auth::user();
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', Auth::guard('web')->hashPasswordForCookie($user->getAuthPassword()));

        if ($user->laCustomer()) {
            $this->mergeGuestCartIfAvailable($user, $request);

            return redirect('/')->with('success', 'Đăng nhập thành công!');
        }

        // Nếu là Admin thì chuyển hướng về trang quản trị
        abort_unless($user->laAdmin(), 403);

        return redirect('/admin')->with('success', 'Chào mừng quản trị viên!');
    }

    public function showRegisterForm(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'so_dien_thoai' => $validated['so_dien_thoai'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', Auth::guard('web')->hashPasswordForCookie($user->getAuthPassword()));

        // Hợp nhất giỏ hàng tạm (nếu khách đã thêm sách trước khi đăng ký)
        $this->mergeGuestCartIfAvailable($user, $request);

        return redirect('/')->with('success', 'Đăng ký tài khoản thành công!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Bạn đã đăng xuất khỏi hệ thống.');
    }

    private function mergeGuestCartIfAvailable(User $user, Request $request): void
    {
        if (! $user->laCustomer() || ! app()->bound(GioHangServiceInterface::class)) {
            return;
        }
        $result = app(GioHangServiceInterface::class)->hopNhatGioKhach($user, $request->session());
        if ($result->warnings) {
            $request->session()->flash('cart_warnings', $result->warnings);
        }
    }
}
