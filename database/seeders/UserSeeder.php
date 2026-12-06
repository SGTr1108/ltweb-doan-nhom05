<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException(
                'Demo accounts are allowed only in local or testing environments.'
            );
        }

        $users = [
            ['Admin LTW01', 'admin@example.test', '0900000001', 'admin'],
            ['Nguyễn Minh Anh', 'customer1@example.test', '0900000002', 'customer'],
            ['Trần Hoàng Nam', 'customer2@example.test', '0900000003', 'customer'],
            ['Lê Thu Hà', 'customer3@example.test', '0900000004', 'customer'],
            ['Phạm Đức Huy', 'customer4@example.test', '0900000005', 'customer'],
            ['Võ Ngọc Linh', 'customer5@example.test', '0900000006', 'customer'],
        ];

        foreach ($users as [$name, $email, $phone, $role]) {
            $user = User::query()->firstOrNew([
                'email' => $email,
            ]);

            if ($user->exists) {
                continue;
            }

            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'so_dien_thoai' => $phone,
                'password' => Hash::make('LTW01@Demo2026'),
                'vai_tro' => $role,
                'trang_thai' => 'hoat_dong',
                'email_verified_at' => now(),
            ])->save();
        }
    }
}
