<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\KhuKyTucXa;
use Illuminate\Database\Seeder;

class KhuKyTucXaSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            [
                'KTX001',
                'Ký túc xá khu A',
                'Khu vực Hòa Khánh, Đà Nẵng',
                5000,
            ],
            [
                'KTX002',
                'Ký túc xá khu B',
                'Khu vực Liên Chiểu, Đà Nẵng',
                10000,
            ],
            [
                'KTX003',
                'Ký túc xá khu C',
                'Khu vực Ngũ Hành Sơn, Đà Nẵng',
                15000,
            ],
        ];

        foreach ($areas as [$code, $name, $address, $fee]) {
            KhuKyTucXa::query()->firstOrCreate(
                ['ma_khu' => $code],
                [
                    'ten_khu' => $name,
                    'dia_chi' => $address,
                    'phi_giao_hang' => $fee,
                    'ghi_chu' => 'Khu giao hàng minh họa.',
                    'trang_thai' => true,
                ]
            );
        }
    }
}
