<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HocPhan;
use Illuminate\Database\Seeder;

class HocPhanSeeder extends Seeder
{
    public function run(): void
    {
        $courses = [
            ['HP001', 'Nhập môn lập trình'],
            ['HP002', 'Lập trình hướng đối tượng'],
            ['HP003', 'Cấu trúc dữ liệu và giải thuật'],
            ['HP004', 'Cơ sở dữ liệu'],
            ['HP005', 'Hệ quản trị cơ sở dữ liệu'],
            ['HP006', 'Lập trình Web'],
            ['HP007', 'Mạng máy tính'],
            ['HP008', 'Hệ điều hành'],
            ['HP009', 'Toán rời rạc'],
            ['HP010', 'Công nghệ phần mềm'],
        ];

        foreach ($courses as [$code, $name]) {
            HocPhan::query()->firstOrCreate(
                ['ma_hoc_phan' => $code],
                [
                    'ten' => $name,
                    'mo_ta' => 'Tài liệu học tập học phần '.$name.'.',
                    'trang_thai' => 'hoat_dong',
                ]
            );
        }
    }
}
