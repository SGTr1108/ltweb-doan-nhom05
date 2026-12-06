<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException(
                'Demo data is allowed only in local or testing environments.'
            );
        }

        DB::transaction(function (): void {
            $this->call([
                UserSeeder::class,
                DiaChiSeeder::class,
                DanhMucSeeder::class,
                HocPhanSeeder::class,
                SanPhamSeeder::class,
                KhuKyTucXaSeeder::class,
                CauHinhGiaoHangSeeder::class,
                MaGiamGiaSeeder::class,
                DonHangSeeder::class,
                DanhGiaSeeder::class,
                LienHeSeeder::class,
            ]);
        });
    }
}
