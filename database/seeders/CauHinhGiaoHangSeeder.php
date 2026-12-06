<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\CauHinhGiaoHang;
use Illuminate\Database\Seeder;

class CauHinhGiaoHangSeeder extends Seeder
{
    public function run(): void
    {
        if (CauHinhGiaoHang::query()->find(1)) {
            return;
        }

        $config = new CauHinhGiaoHang();

        $config->fill([
            'ten_cua_hang' => 'LTW01 - Student Bookstore',
            'dia_chi_cua_hang' => 'Khu vực Nguyễn Lương Bằng, Đà Nẵng',
            'vi_do_cua_hang' => null,
            'kinh_do_cua_hang' => null,
            'phi_co_ban' => 5000,
            'don_gia_moi_km' => 3000,
            'phi_toi_thieu' => 10000,
            'khoang_cach_toi_da_met' => 10000,
            'bat_giao_hang_ngoai' => false,
        ]);

        $config->save();
    }
}
