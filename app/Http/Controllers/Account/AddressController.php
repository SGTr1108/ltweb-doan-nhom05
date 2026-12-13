<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\DiaChi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $addresses = DiaChi::where('user_id', $request->user()->id)
            ->orderByDesc('la_mac_dinh')
            ->orderByDesc('id')
            ->get();

        return view('account.addresses', compact('addresses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAddress($request);
        $user = $request->user();

        DB::transaction(function () use ($user, $validated) {
            $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $hasAny = DiaChi::where('user_id', $user->id)->exists();
            $isDefault = ! empty($validated['la_mac_dinh']) || ! $hasAny;

            if ($isDefault) {
                DiaChi::where('user_id', $user->id)
                    ->where('la_mac_dinh', 1)
                    ->update(['la_mac_dinh' => 0]);
            }

            $user->diaChis()->create([
                'ten_nguoi_nhan' => $validated['ten_nguoi_nhan'],
                'so_dien_thoai' => $validated['so_dien_thoai'],
                'dia_chi_chi_tiet' => $validated['dia_chi_chi_tiet'],
                'phuong_xa' => $validated['phuong_xa'],
                'tinh_thanh' => $validated['tinh_thanh'],
                'vi_do' => $validated['vi_do'] ?? null,
                'kinh_do' => $validated['kinh_do'] ?? null,
                'la_mac_dinh' => $isDefault ? 1 : 0,
            ]);
        });

        return back()->with('success', 'Thêm địa chỉ nhận hàng thành công.');
    }

    public function update(Request $request, DiaChi $diaChi): RedirectResponse
    {
        abort_if((int) $diaChi->user_id !== (int) $request->user()->id, 403);

        $validated = $this->validateAddress($request);

        DB::transaction(function () use ($request, $diaChi, $validated) {
            $diaChi = $this->lockedAddress($request, $diaChi);
            $isDefault = ! empty($validated['la_mac_dinh']);

            if ($isDefault && ! $diaChi->la_mac_dinh) {
                DiaChi::where('user_id', $request->user()->id)
                    ->where('la_mac_dinh', 1)
                    ->update(['la_mac_dinh' => 0]);
            }

            $diaChi->update([
                'ten_nguoi_nhan' => $validated['ten_nguoi_nhan'],
                'so_dien_thoai' => $validated['so_dien_thoai'],
                'dia_chi_chi_tiet' => $validated['dia_chi_chi_tiet'],
                'phuong_xa' => $validated['phuong_xa'],
                'tinh_thanh' => $validated['tinh_thanh'],
                'vi_do' => $validated['vi_do'] ?? null,
                'kinh_do' => $validated['kinh_do'] ?? null,
                'la_mac_dinh' => $isDefault ? 1 : $diaChi->la_mac_dinh,
            ]);
        });

        return back()->with('success', 'Cập nhật địa chỉ thành công.');
    }

    public function setDefault(Request $request, DiaChi $diaChi): RedirectResponse
    {
        abort_if((int) $diaChi->user_id !== (int) $request->user()->id, 403);

        DB::transaction(function () use ($request, $diaChi) {
            $diaChi = $this->lockedAddress($request, $diaChi);
            if ($diaChi->la_mac_dinh) {
                return;
            }
            DiaChi::where('user_id', $request->user()->id)
                ->where('la_mac_dinh', 1)
                ->update(['la_mac_dinh' => 0]);

            $diaChi->update(['la_mac_dinh' => 1]);
        });

        return back()->with('success', 'Đã đặt làm địa chỉ mặc định.');
    }

    public function destroy(Request $request, DiaChi $diaChi): RedirectResponse
    {
        abort_if((int) $diaChi->user_id !== (int) $request->user()->id, 403);

        DB::transaction(function () use ($request, $diaChi) {
            $address = $this->lockedAddress($request, $diaChi);
            $address->delete();
            if ($address->la_mac_dinh) {
                $request->user()->diaChis()->oldest('id')->first()?->update(['la_mac_dinh' => true]);
            }
        });

        return back()->with('success', 'Đã xóa địa chỉ nhận hàng.');
    }

    private function lockedAddress(Request $request, DiaChi $address): DiaChi
    {
        $user = $request->user();
        $user->newQuery()->lockForUpdate()->findOrFail($user->id);

        return $user->diaChis()->lockForUpdate()->findOrFail($address->id);
    }

    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'ten_nguoi_nhan' => ['required', 'string', 'max:100'],
            'so_dien_thoai' => ['required', 'string', 'max:15', 'regex:/^[0-9]{10,11}$/'],
            'dia_chi_chi_tiet' => ['required', 'string', 'max:255'],
            'phuong_xa' => ['required', 'string', 'max:100'],
            'tinh_thanh' => ['required', 'string', 'max:100'],
            'vi_do' => ['nullable', 'numeric', 'between:-90,90'],
            'kinh_do' => ['nullable', 'numeric', 'between:-180,180'],
            'la_mac_dinh' => ['nullable', 'boolean'],
        ], [
            'ten_nguoi_nhan.required' => 'Vui lòng nhập tên người nhận.',
            'so_dien_thoai.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'so_dien_thoai.regex' => 'Số điện thoại không hợp lệ.',
            'dia_chi_chi_tiet.required' => 'Vui lòng nhập số nhà, tên đường.',
            'phuong_xa.required' => 'Vui lòng nhập phường/xã.',
            'tinh_thanh.required' => 'Vui lòng nhập tỉnh/thành phố.',
            'vi_do.numeric' => 'Vĩ độ phải là giá trị số.',
            'kinh_do.numeric' => 'Kinh độ phải là giá trị số.',
        ]);
    }
}
