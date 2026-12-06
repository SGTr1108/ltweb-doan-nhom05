<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DiaChiSeeder extends Seeder
{
    public function run(): void
    {
        $addresses = [
            ['12 Nguyễn Lương Bằng', 'Hòa Khánh'],
            ['25 Tôn Đức Thắng', 'Hòa Khánh'],
            ['38 Nguyễn Tất Thành', 'Thanh Khê'],
            ['46 Hà Huy Tập', 'Thanh Khê'],
            ['15 Nguyễn Văn Linh', 'Hải Châu'],
            ['28 Hoàng Diệu', 'Hải Châu'],
            ['36 Ngô Quyền', 'An Hải'],
            ['42 Nguyễn Công Trứ', 'An Hải'],
            ['18 Lê Văn Hiến', 'Ngũ Hành Sơn'],
            ['24 Hồ Xuân Hương', 'Ngũ Hành Sơn'],
        ];

        for ($i = 1; $i <= 5; $i++) {
            $user = User::query()
                ->where('email', "customer{$i}@example.test")
                ->firstOrFail();

            for ($j = 0; $j < 2; $j++) {
                $index = ($i - 1) * 2 + $j;

                [$street, $ward] = $addresses[$index];

                $address = $user->diaChis()
                    ->firstOrNew([
                        'dia_chi_chi_tiet' => $street,
                    ]);

                if ($address->exists) {
                    continue;
                }

                $address->fill([
                    'ten_nguoi_nhan' => $user->name,
                    'so_dien_thoai' => $user->so_dien_thoai,
                    'phuong_xa' => $ward,
                    'tinh_thanh' => 'Đà Nẵng',
                    'vi_do' => null,
                    'kinh_do' => null,
                    'la_mac_dinh' => $j === 0
                        && !$user->diaChis()
                            ->where('la_mac_dinh', true)
                            ->exists(),
                ]);

                $user->diaChis()->save($address);
            }
        }
    }
}
