<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DanhMuc;
use Illuminate\Database\Seeder;

class DanhMucSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'Lập trình',
                'lap-trinh',
                'Giáo trình và tài liệu về ngôn ngữ lập trình.',
            ],
            [
                'Cơ sở dữ liệu',
                'co-so-du-lieu',
                'Tài liệu thiết kế và quản trị cơ sở dữ liệu.',
            ],
            [
                'Mạng và hệ thống',
                'mang-va-he-thong',
                'Giáo trình mạng máy tính và hệ điều hành.',
            ],
            [
                'Toán và thuật toán',
                'toan-va-thuat-toan',
                'Tài liệu toán học, cấu trúc dữ liệu và thuật toán.',
            ],
            [
                'Công nghệ phần mềm',
                'cong-nghe-phan-mem',
                'Tài liệu phân tích, thiết kế và phát triển phần mềm.',
            ],
        ];

        foreach ($categories as [$name, $slug, $description]) {
            DanhMuc::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'ten' => $name,
                    'mo_ta' => $description,
                    'trang_thai' => 'hoat_dong',
                ]
            );
        }
    }
}
