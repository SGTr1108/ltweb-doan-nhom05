<?php

namespace App\Http\Controllers;

use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    // FR05 & FR06: Xem trang thông tin cá nhân và danh sách địa chỉ
    public function edit()
    {
        $user = Auth::user();
        $addresses = $user->addresses()->orderByDesc('is_default')->get();

        return view('profile.edit', compact('user', 'addresses'));
    }

    // FR05: Cập nhật thông tin cá nhân (chỉ cập nhật của chính mình)
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update($validated);

        return back()->with('success_profile', 'Cập nhật thông tin cá nhân thành công.');
    }

    // FR04: Đổi mật khẩu (xác minh mật khẩu hiện tại)
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.confirmed' => 'Mật khẩu mới xác nhận không khớp.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
        ]);

        $user = Auth::user();

        // Tiêu chí nghiệm thu: Xác minh mật khẩu hiện tại
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors([
                'current_password' => 'Mật khẩu hiện tại không chính xác.',
            ]);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success_password', 'Đổi mật khẩu thành công.');
    }

    // FR06: Thêm địa chỉ nhận hàng cá nhân mới
    public function storeAddress(Request $request)
    {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'delivery_type' => ['required', 'in:dormitory,external'],
            'dormitory_block' => ['nullable', 'string', 'max:50'],
            'address_detail' => ['required', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();
        $isDefault = $request->boolean('is_default');

        if ($isDefault || $user->addresses()->count() === 0) {
            $user->addresses()->update(['is_default' => false]);
            $isDefault = true;
        }

        $user->addresses()->create([
            'recipient_name' => $validated['recipient_name'],
            'phone' => $validated['phone'],
            'delivery_type' => $validated['delivery_type'],
            'dormitory_block' => $validated['dormitory_block'] ?? null,
            'address_detail' => $validated['address_detail'],
            'is_default' => $isDefault,
        ]);

        return back()->with('success_address', 'Đã thêm địa chỉ nhận hàng mới.');
    }

    // FR06: Xóa địa chỉ (chặn IDOR: chỉ xóa địa chỉ thuộc về user đang đăng nhập)
    public function destroyAddress($id)
    {
        $address = UserAddress::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $address->delete();

        return back()->with('success_address', 'Đã xóa địa chỉ nhận hàng.');
    }
}
