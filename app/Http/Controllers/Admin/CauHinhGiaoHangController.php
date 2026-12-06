<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CauHinhGiaoHang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CauHinhGiaoHangController extends Controller
{
    public function edit(): View
    {
        $cauHinh = CauHinhGiaoHang::query()->find(1) ?? new CauHinhGiaoHang([
            'ten_cua_hang' => 'Quầy sách & VPP LTW01',
            'dia_chi_cua_hang' => '459 Tôn Đức Thắng, Liên Chiểu, Đà Nẵng',
        ]);

        return view('admin.cau-hinh-giao-hang.edit', compact('cauHinh'));
    }

    public function update(Request $request): RedirectResponse
    {
        $batGiaoNgoai = $request->boolean('bat_giao_hang_ngoai');

        $data = $request->validate([
            'ten_cua_hang' => ['required', 'string', 'max:150'],
            'dia_chi_cua_hang' => ['required', 'string', 'max:500'],
            'vi_do_cua_hang' => [
                $batGiaoNgoai ? 'required' : 'nullable',
                'required_with:kinh_do_cua_hang',
                'numeric',
                'between:-90,90',
            ],
            'kinh_do_cua_hang' => [
                $batGiaoNgoai ? 'required' : 'nullable',
                'required_with:vi_do_cua_hang',
                'numeric',
                'between:-180,180',
            ],
            'phi_co_ban' => ['required', 'integer', 'min:0'],
            'don_gia_moi_km' => ['required', 'integer', 'min:1'],
            'phi_toi_thieu' => ['required', 'integer', 'min:0'],
            'khoang_cach_toi_da_met' => ['required', 'integer', 'min:1'],
        ], [
            'vi_do_cua_hang.required' => 'Phải nhập tọa độ cửa hàng khi bật giao hàng ngoài KTX.',
            'kinh_do_cua_hang.required' => 'Phải nhập tọa độ cửa hàng khi bật giao hàng ngoài KTX.',
            'vi_do_cua_hang.required_with' => 'Vĩ độ và kinh độ phải nhập đủ cả hai.',
            'kinh_do_cua_hang.required_with' => 'Vĩ độ và kinh độ phải nhập đủ cả hai.',
        ]);

        $cauHinh = CauHinhGiaoHang::query()->find(1);
        if ($cauHinh === null) {
            $cauHinh = new CauHinhGiaoHang();
            $cauHinh->id = 1;
            $cauHinh->phien_ban = 1;
        } else {
            $cauHinh->phien_ban = $cauHinh->phien_ban + 1;
        }

        $cauHinh->fill($data);
        $cauHinh->bat_giao_hang_ngoai = $batGiaoNgoai;
        $cauHinh->save();

        return redirect()->route('admin.cau-hinh-giao-hang.index')
            ->with('success', "Đã lưu cấu hình giao hàng (phiên bản {$cauHinh->phien_ban}).");
    }
}
