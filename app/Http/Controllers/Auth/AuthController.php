<?php

namespace App\Http\Controllers\Auth;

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

        if (!Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email hoặc mật khẩu không chính xác.',
                ]);
        }

        $user = Auth::user();

        // Kiểm tra trạng thái hoạt động của tài khoản (nếu bảng users có cột trang_thai hoặc is_active)
        if (isset($user->trang_thai) && $user->trang_thai === 'khoa') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Tài khoản của bạn hiện đang bị khóa. Vui lòng liên hệ quản trị viên.',
            ]);
        }

        // Tái tạo session để chống tấn công Session Fixation
        $request->session()->regenerate();

        // Hợp đồng IC01: Chỉ hợp nhất giỏ hàng khách nếu vai trò là Customer
        $roleValue = is_object($user->vai_tro ?? $user->role)
            ? ($user->vai_tro ?? $user->role)->value
            : ($user->vai_tro ?? $user->role);

        if (strtolower((string) $roleValue) === 'customer') {
            $this->mergeGuestCartIfAvailable($user, $request);
            return redirect()->intended('/')->with('success', 'Đăng nhập thành công!');
        }

        // Nếu là Admin thì chuyển hướng về trang quản trị
        return redirect()->intended('/admin')->with('success', 'Chào mừng quản trị viên!');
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
            'vai_tro' => 'customer',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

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

    /**
     * Gọi service hợp nhất giỏ hàng IC01 khi Linh hoàn thiện implementation.
     */
    private function mergeGuestCartIfAvailable(User $user, Request $request): void
    {
        foreach (app()->getBindings() as $abstract => $binding) {
            if (str_contains($abstract, 'Cart') || str_contains($abstract, 'GioHang')) {
                $service = app($abstract);
                if (method_exists($service, 'hopNhatGioKhach')) {
                    $service->hopNhatGioKhach($user, $request->session());
                }
                break;
            }
        }
    }
}
