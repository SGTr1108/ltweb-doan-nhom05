<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tài khoản mặc định (mật khẩu: matkhau123)
        $admin = User::updateOrCreate(
            ['email' => 'admin@ltw01.vn'],
            [
                'name' => 'Trần Xuân Sang',
                'password' => Hash::make('matkhau123'),
                'role' => User::ROLE_ADMIN,
                'phone' => '0905112233',
                'dormitory_address' => 'Quầy sách Tòa nhà B1',
            ]
        );

        $student1 = User::updateOrCreate(
            ['email' => 'sinhvien@ltw01.vn'],
            [
                'name' => 'Nguyễn Minh Khôi',
                'password' => Hash::make('matkhau123'),
                'role' => User::ROLE_CUSTOMER,
                'phone' => '0914223344',
                'dormitory_address' => 'KTX Khu A - Phòng 305',
            ]
        );

        $student2 = User::updateOrCreate(
            ['email' => 'lan.sv@ltw01.vn'],
            [
                'name' => 'Lê Thị Ngọc Lan',
                'password' => Hash::make('matkhau123'),
                'role' => User::ROLE_CUSTOMER,
                'phone' => '0987654321',
                'dormitory_address' => 'KTX Khu B - Phòng 112',
            ]
        );

        // 2. Danh mục
        $categories = [
            'giao-trinh' => Category::updateOrCreate(
                ['slug' => 'giao-trinh'],
                ['name' => 'Giáo trình', 'description' => 'Giáo trình chính thức các học phần đại học.']
            ),
            'sach-tham-khao' => Category::updateOrCreate(
                ['slug' => 'sach-tham-khao'],
                ['name' => 'Sách tham khảo', 'description' => 'Sách chuyên ngành, ôn thi và kỹ năng cho sinh viên.']
            ),
            'van-phong-pham' => Category::updateOrCreate(
                ['slug' => 'van-phong-pham'],
                ['name' => 'Văn phòng phẩm', 'description' => 'Vở, bút, giấy note và dụng cụ học tập hằng ngày.']
            ),
            'dung-cu-ky-thuat' => Category::updateOrCreate(
                ['slug' => 'dung-cu-ky-thuat'],
                ['name' => 'Dụng cụ kỹ thuật', 'description' => 'Máy tính cầm tay, thước kỹ thuật và phụ kiện học tập.']
            ),
        ];

        // 3. Học phần
        $courses = [
            'INT3306' => Course::updateOrCreate(
                ['code' => 'INT3306'],
                ['name' => 'Thiết kế và Lập trình Web', 'slug' => 'thiet-ke-va-lap-trinh-web', 'department' => 'Công nghệ thông tin']
            ),
            'INT2211' => Course::updateOrCreate(
                ['code' => 'INT2211'],
                ['name' => 'Cơ sở dữ liệu', 'slug' => 'co-so-du-lieu', 'department' => 'Công nghệ thông tin']
            ),
            'INT2210' => Course::updateOrCreate(
                ['code' => 'INT2210'],
                ['name' => 'Cấu trúc dữ liệu và Giải thuật', 'slug' => 'cau-truc-du-lieu-va-giai-thuat', 'department' => 'Công nghệ thông tin']
            ),
            'MAT1101' => Course::updateOrCreate(
                ['code' => 'MAT1101'],
                ['name' => 'Giải tích 1', 'slug' => 'giai-tich-1', 'department' => 'Toán - Tin']
            ),
        ];

        // 4. Sản phẩm (có sản phẩm đủ kho, sắp hết, hết hàng)
        $productsData = [
            [
                'slug' => 'giao-trinh-lap-trinh-web-php-laravel',
                'sku' => 'GT-WEB-01',
                'category_id' => $categories['giao-trinh']->id,
                'course_id' => $courses['INT3306']->id,
                'name' => 'Giáo trình Thiết kế và Lập trình Web (PHP & Laravel)',
                'author' => 'Khoa CNTT - ĐHSP',
                'publisher' => 'NXB Đại học Đà Nẵng',
                'price' => 65000,
                'stock' => 42,
                'low_stock_threshold' => 10,
                'description' => 'Giáo trình chuẩn học phần LTW, kèm bài tập thực hành MVC và bảo mật web.',
            ],
            [
                'slug' => 'giao-trinh-co-so-du-lieu-quan-he',
                'sku' => 'GT-DB-01',
                'category_id' => $categories['giao-trinh']->id,
                'course_id' => $courses['INT2211']->id,
                'name' => 'Giáo trình Cơ sở dữ liệu quan hệ & SQL',
                'author' => 'TS. Nguyễn Văn Hùng',
                'publisher' => 'NXB Giáo dục',
                'price' => 58000,
                'stock' => 6,
                'low_stock_threshold' => 10,
                'description' => 'Trình bày mô hình ERD, chuẩn hóa 3NF và tối ưu truy vấn SQL.',
            ],
            [
                'slug' => 'sach-cau-truc-du-lieu-giai-thuat',
                'sku' => 'STK-DSA-02',
                'category_id' => $categories['sach-tham-khao']->id,
                'course_id' => $courses['INT2210']->id,
                'name' => 'Bài tập Cấu trúc dữ liệu và Giải thuật nâng cao',
                'author' => 'Lê Minh Hoàng',
                'publisher' => 'NXB Khoa học Tự nhiên',
                'price' => 89000,
                'stock' => 0,
                'low_stock_threshold' => 8,
                'description' => 'Tuyển tập bài toán cây, đồ thị, quy hoạch động dành cho sinh viên CNTT.',
            ],
            [
                'slug' => 'giao-trinh-giai-tich-1',
                'sku' => 'GT-MAT-01',
                'category_id' => $categories['giao-trinh']->id,
                'course_id' => $courses['MAT1101']->id,
                'name' => 'Giáo trình Giải tích 1 & Tuyển tập đề thi',
                'author' => 'Bộ môn Giải tích',
                'publisher' => 'NXB Đại học Quốc gia',
                'price' => 52000,
                'stock' => 28,
                'low_stock_threshold' => 10,
                'description' => 'Tài liệu học và ôn thi giữa kỳ, cuối kỳ môn Giải tích 1.',
            ],
            [
                'slug' => 'vo-o-ly-200-trang-campus',
                'sku' => 'VPP-VO-200',
                'category_id' => $categories['van-phong-pham']->id,
                'course_id' => null,
                'name' => 'Vở Campus 200 trang giấy dày chống lem',
                'author' => null,
                'publisher' => 'Kokuyo Campus',
                'price' => 18000,
                'stock' => 120,
                'low_stock_threshold' => 20,
                'description' => 'Giấy 70gsm trắng tự nhiên, phù hợp ghi chép bài giảng trên lớp.',
            ],
            [
                'slug' => 'but-bi-thien-long-tl027-hop-10-cay',
                'sku' => 'VPP-BUT-027',
                'category_id' => $categories['van-phong-pham']->id,
                'course_id' => null,
                'name' => 'Hộp 10 bút bi Thiên Long TL-027 mực xanh',
                'author' => null,
                'publisher' => 'Thiên Long',
                'price' => 45000,
                'stock' => 5,
                'low_stock_threshold' => 10,
                'description' => 'Combo tiết kiệm dành cho sinh viên mùa ôn thi.',
            ],
            [
                'slug' => 'giay-note-5-mau-phan-trang',
                'sku' => 'VPP-NOTE-05',
                'category_id' => $categories['van-phong-pham']->id,
                'course_id' => null,
                'name' => 'Giấy note đánh dấu trang 5 màu neon',
                'author' => null,
                'publisher' => 'Deli',
                'price' => 15000,
                'stock' => 4,
                'low_stock_threshold' => 10,
                'description' => 'Giúp đánh dấu chương mục trong giáo trình và tài liệu tham khảo.',
            ],
            [
                'slug' => 'may-tinh-casio-fx580vnx',
                'sku' => 'DC-CASIO-580',
                'category_id' => $categories['dung-cu-ky-thuat']->id,
                'course_id' => $courses['MAT1101']->id,
                'name' => 'Máy tính khoa học Casio fx-580VN X',
                'author' => null,
                'publisher' => 'Casio',
                'price' => 620000,
                'stock' => 14,
                'low_stock_threshold' => 5,
                'description' => 'Được phép mang vào phòng thi đại học, bảo hành chính hãng.',
            ],
        ];

        $products = [];
        foreach ($productsData as $item) {
            $products[$item['slug']] = Product::updateOrCreate(
                ['slug' => $item['slug']],
                array_merge($item, ['is_active' => true])
            );
        }

        // 5. Mã giảm giá
        $couponWelcome = Coupon::updateOrCreate(
            ['code' => 'SINHVIEN10'],
            [
                'name' => 'Giảm 10% đơn từ 50.000đ cho sinh viên',
                'discount_type' => Coupon::TYPE_PERCENT,
                'discount_value' => 10,
                'min_order_amount' => 50000,
                'max_uses' => 100,
                'used_count' => 3,
                'starts_at' => Carbon::now()->subDays(10),
                'expires_at' => Carbon::now()->addDays(60),
                'is_active' => true,
            ]
        );

        Coupon::updateOrCreate(
            ['code' => 'KTX15K'],
            [
                'name' => 'Giảm 15.000đ giao ký túc xá đơn từ 100.000đ',
                'discount_type' => Coupon::TYPE_FIXED,
                'discount_value' => 15000,
                'min_order_amount' => 100000,
                'max_uses' => 50,
                'used_count' => 1,
                'starts_at' => Carbon::now()->subDays(5),
                'expires_at' => Carbon::now()->addDays(30),
                'is_active' => true,
            ]
        );

        Coupon::updateOrCreate(
            ['code' => 'DAUHK2025'],
            [
                'name' => 'Ưu đãi đầu học kỳ cũ (đã hết hạn)',
                'discount_type' => Coupon::TYPE_PERCENT,
                'discount_value' => 20,
                'min_order_amount' => 80000,
                'max_uses' => 30,
                'used_count' => 12,
                'starts_at' => Carbon::now()->subDays(90),
                'expires_at' => Carbon::now()->subDays(15),
                'is_active' => true,
            ]
        );

        // 6. Đơn hàng mẫu (chỉ tạo nếu chưa có đơn nào để tránh trùng khi chạy lại seed)
        if (Order::count() === 0) {
            $sampleOrders = [
                [
                    'user_id' => $student1->id,
                    'coupon_id' => $couponWelcome->id,
                    'customer_name' => $student1->name,
                    'customer_phone' => $student1->phone,
                    'delivery_method' => 'dormitory',
                    'delivery_address' => 'KTX Khu A - Phòng 305',
                    'status' => Order::STATUS_COMPLETED,
                    'discount_amount' => 10100,
                    'days_ago' => 4,
                    'items' => [
                        ['product' => $products['giao-trinh-lap-trinh-web-php-laravel'], 'qty' => 1],
                        ['product' => $products['vo-o-ly-200-trang-campus'], 'qty' => 2],
                    ],
                ],
                [
                    'user_id' => $student2->id,
                    'coupon_id' => null,
                    'customer_name' => $student2->name,
                    'customer_phone' => $student2->phone,
                    'delivery_method' => 'pickup',
                    'delivery_address' => null,
                    'status' => Order::STATUS_COMPLETED,
                    'discount_amount' => 0,
                    'days_ago' => 2,
                    'items' => [
                        ['product' => $products['giao-trinh-co-so-du-lieu-quan-he'], 'qty' => 2],
                        ['product' => $products['but-bi-thien-long-tl027-hop-10-cay'], 'qty' => 1],
                    ],
                ],
                [
                    'user_id' => $student1->id,
                    'coupon_id' => null,
                    'customer_name' => $student1->name,
                    'customer_phone' => $student1->phone,
                    'delivery_method' => 'dormitory',
                    'delivery_address' => 'KTX Khu A - Phòng 305',
                    'status' => Order::STATUS_COMPLETED,
                    'discount_amount' => 0,
                    'days_ago' => 1,
                    'items' => [
                        ['product' => $products['may-tinh-casio-fx580vnx'], 'qty' => 1],
                        ['product' => $products['giay-note-5-mau-phan-trang'], 'qty' => 2],
                    ],
                ],
                [
                    'user_id' => $student2->id,
                    'coupon_id' => null,
                    'customer_name' => $student2->name,
                    'customer_phone' => $student2->phone,
                    'delivery_method' => 'pickup',
                    'delivery_address' => null,
                    'status' => Order::STATUS_CONFIRMED,
                    'discount_amount' => 0,
                    'days_ago' => 0,
                    'items' => [
                        ['product' => $products['giao-trinh-lap-trinh-web-php-laravel'], 'qty' => 2],
                        ['product' => $products['giao-trinh-giai-tich-1'], 'qty' => 1],
                    ],
                ],
                [
                    'user_id' => $admin->id,
                    'coupon_id' => null,
                    'customer_name' => 'Đơn hủy mẫu',
                    'customer_phone' => '0905000000',
                    'delivery_method' => 'pickup',
                    'delivery_address' => null,
                    'status' => Order::STATUS_CANCELLED,
                    'discount_amount' => 0,
                    'days_ago' => 1,
                    'items' => [
                        ['product' => $products['vo-o-ly-200-trang-campus'], 'qty' => 5],
                    ],
                ],
            ];

            foreach ($sampleOrders as $data) {
                $subtotal = 0;
                foreach ($data['items'] as $line) {
                    $subtotal += $line['product']->price * $line['qty'];
                }

                $timestamp = Carbon::now()->subDays($data['days_ago']);
                $order = new Order([
                    'user_id' => $data['user_id'],
                    'coupon_id' => $data['coupon_id'],
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $data['customer_phone'],
                    'delivery_method' => $data['delivery_method'],
                    'delivery_address' => $data['delivery_address'],
                    'subtotal' => $subtotal,
                    'discount_amount' => $data['discount_amount'],
                    'total_amount' => max(0, $subtotal - $data['discount_amount']),
                    'status' => $data['status'],
                ]);
                $order->created_at = $timestamp;
                $order->updated_at = $timestamp;
                $order->save();

                foreach ($data['items'] as $line) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $line['product']->id,
                        'quantity' => $line['qty'],
                        'unit_price' => $line['product']->price,
                    ]);
                }
            }
        }
    }
}
