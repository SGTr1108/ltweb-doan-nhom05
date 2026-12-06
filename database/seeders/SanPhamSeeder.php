<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DanhMuc;
use App\Models\HocPhan;
use App\Models\SanPham;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SanPhamSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'lap-trinh' => [
                ['Nhập môn lập trình C', 65000, ['HP001']],
                ['Lập trình C++ cơ bản', 85000, ['HP001', 'HP002']],
                ['Lập trình hướng đối tượng với Java', 110000, ['HP002']],
                ['Python dành cho người mới bắt đầu', 95000, ['HP001']],
                ['Lập trình PHP và MySQL', 120000, ['HP006', 'HP004']],
                ['Phát triển Web với Laravel', 145000, ['HP006']],
                ['JavaScript căn bản', 89000, ['HP006']],
                ['HTML và CSS thực hành', 75000, ['HP006']],
                ['Lập trình C# hướng đối tượng', 115000, ['HP002']],
            ],

            'co-so-du-lieu' => [
                ['Giáo trình cơ sở dữ liệu', 85000, ['HP004']],
                ['SQL từ cơ bản đến nâng cao', 105000, ['HP004', 'HP005']],
                ['Thiết kế cơ sở dữ liệu quan hệ', 95000, ['HP004']],
                ['Quản trị cơ sở dữ liệu MySQL', 125000, ['HP005']],
                ['Thực hành MariaDB', 98000, ['HP005', 'HP006']],
                ['Nhập môn PostgreSQL', 115000, ['HP005']],
                ['Cơ sở dữ liệu phân tán', 135000, ['HP005']],
                ['Tối ưu truy vấn SQL', 140000, ['HP005']],
                ['Bài tập cơ sở dữ liệu', 55000, ['HP004']],
            ],

            'mang-va-he-thong' => [
                ['Giáo trình mạng máy tính', 95000, ['HP007']],
                ['Nhập môn hệ điều hành', 89000, ['HP008']],
                ['Quản trị hệ thống Linux', 135000, ['HP008']],
                ['Kiến trúc máy tính', 105000, ['HP008']],
                ['Thực hành mạng máy tính', 85000, ['HP007']],
                ['An toàn mạng căn bản', 120000, ['HP007']],
                ['Giao thức TCP IP', 115000, ['HP007']],
                ['Lập trình hệ thống', 130000, ['HP008']],
                ['Quản trị máy chủ Web', 145000, ['HP007', 'HP006']],
            ],

            'toan-va-thuat-toan' => [
                ['Giáo trình toán rời rạc', 78000, ['HP009']],
                ['Cấu trúc dữ liệu và giải thuật', 115000, ['HP003']],
                ['Thuật toán sắp xếp và tìm kiếm', 85000, ['HP003']],
                ['Lý thuyết đồ thị', 95000, ['HP009', 'HP003']],
                ['Bài tập cấu trúc dữ liệu', 65000, ['HP003']],
                ['Logic toán học', 72000, ['HP009']],
                ['Kỹ thuật thiết kế thuật toán', 125000, ['HP003']],
                ['Toán tổ hợp ứng dụng', 89000, ['HP009']],
                ['Phân tích độ phức tạp thuật toán', 110000, ['HP003']],
            ],

            'cong-nghe-phan-mem' => [
                ['Nhập môn công nghệ phần mềm', 95000, ['HP010']],
                ['Phân tích và thiết kế hệ thống', 125000, ['HP010']],
                ['Mô hình hóa hệ thống với UML', 110000, ['HP010']],
                ['Kiểm thử phần mềm căn bản', 98000, ['HP010']],
                ['Quản lý dự án phần mềm', 135000, ['HP010']],
                ['Git và GitHub thực hành', 79000, ['HP010', 'HP006']],
                ['Kiến trúc phần mềm MVC', 115000, ['HP010', 'HP006']],
                ['Thiết kế API RESTful', 129000, ['HP006', 'HP010']],
                ['Phát triển phần mềm theo Agile', 119000, ['HP010']],
            ],
        ];

        DB::transaction(function () use ($groups) {
            $index = 0;

            foreach ($groups as $categorySlug => $products) {
                $category = DanhMuc::query()
                    ->where('slug', $categorySlug)
                    ->firstOrFail();

                foreach ($products as [$name, $price, $courses]) {
                    $index++;

                    $code = sprintf('SP%03d', $index);

                    $stock = match (true) {
                        $index % 15 === 0 => 0,
                        $index % 7 === 0 => 3,
                        $index % 5 === 0 => 5,
                        default => 15 + ($index * 7) % 36,
                    };

                    $product = SanPham::query()->firstOrNew([
                        'ma_san_pham' => $code,
                    ]);

                    if (!$product->exists) {
                        $product->fill([
                            'danh_muc_id' => $category->id,
                            'ten' => $name,
                            'slug' => Str::slug($name),
                            'mo_ta' => 'Tài liệu học tập mẫu về '
                                .$name
                                .', phù hợp với sinh viên ngành Công nghệ thông tin.',
                            'gia_ban' => $price,
                            'hinh_anh' => null,
                            'tac_gia' => null,
                            'nha_xuat_ban' => null,
                            'trang_thai' => 'hoat_dong',
                        ]);

                        $product->so_luong_ton = $stock;
                        $product->save();

                        if ($stock > 0) {
                            DB::table('bien_dong_ton_kho')->insert([
                                'san_pham_id' => $product->id,
                                'chi_tiet_don_hang_id' => null,
                                'loai_bien_dong' => 'khoi_tao',
                                'so_luong_thay_doi' => $stock,
                                'ton_truoc' => 0,
                                'ton_sau' => $stock,
                                'ly_do' => 'Khởi tạo tồn kho dữ liệu mẫu',
                                'nguoi_thuc_hien_id' => null,
                                'ma_nghiep_vu' => 'SEED-INIT-'.$code,
                                'created_at' => now(),
                            ]);
                        }
                    }

                    $courseIds = [];

                    foreach ($courses as $courseCode) {
                        $courseIds[] = HocPhan::query()
                            ->where('ma_hoc_phan', $courseCode)
                            ->firstOrFail()
                            ->id;
                    }

                    $product->hocPhans()
                        ->syncWithoutDetaching($courseIds);
                }
            }
        });
    }
}
