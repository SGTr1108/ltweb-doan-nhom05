<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MaGiamGia;
use Illuminate\Database\Seeder;

class MaGiamGiaSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $coupons = [
            [
                'SV10',
                'Giảm 10% cho sinh viên',
                'phan_tram',
                10,
                100000,
                30000,
                100,
                -1,
                90,
                'hoat_dong',
            ],
            [
                'SV20',
                'Giảm 20% đơn hàng lớn',
                'phan_tram',
                20,
                300000,
                50000,
                50,
                -1,
                90,
                'hoat_dong',
            ],
            [
                'GIAM20K',
                'Giảm trực tiếp 20.000 đồng',
                'co_dinh',
                20000,
                150000,
                null,
                100,
                -1,
                90,
                'hoat_dong',
            ],
            [
                'GIAM50K',
                'Giảm trực tiếp 50.000 đồng',
                'co_dinh',
                50000,
                400000,
                null,
                30,
                -1,
                90,
                'hoat_dong',
            ],
            [
                'HETHAN10',
                'Mã giảm giá đã hết hạn',
                'phan_tram',
                10,
                100000,
                20000,
                50,
                -30,
                -1,
                'hoat_dong',
            ],
            [
                'TAMKHOA15',
                'Mã giảm giá bị vô hiệu hóa',
                'phan_tram',
                15,
                100000,
                30000,
                50,
                -1,
                90,
                'vo_hieu_hoa',
            ],
        ];

        foreach ($coupons as [
            $code,
            $name,
            $type,
            $value,
            $minimum,
            $maximum,
            $limit,
            $startOffset,
            $endOffset,
            $status,
        ]) {
            MaGiamGia::query()->firstOrCreate(
                ['ma' => $code],
                [
                    'ten' => $name,
                    'mo_ta' => 'Mã giảm giá phục vụ kiểm thử.',
                    'loai_giam_gia' => $type,
                    'gia_tri' => $value,
                    'gia_tri_don_toi_thieu' => $minimum,
                    'giam_toi_da' => $maximum,
                    'gioi_han_su_dung' => $limit,
                    'bat_dau_at' => $now->copy()->addDays($startOffset),
                    'ket_thuc_at' => $now->copy()->addDays($endOffset),
                    'trang_thai' => $status,
                ]
            );
        }
    }
}
