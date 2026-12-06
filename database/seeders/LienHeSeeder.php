<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LienHeSeeder extends Seeder
{
    public function run(): void
    {
        $messages = [
            [
                'Hỏi về giáo trình Laravel',
                'Cửa hàng có giáo trình Laravel không?',
                'moi',
            ],
            [
                'Hỏi về giao hàng',
                'Tôi muốn biết phí giao hàng đến ký túc xá.',
                'moi',
            ],
            [
                'Tư vấn tài liệu học tập',
                'Tôi cần tài liệu học môn cơ sở dữ liệu.',
                'dang_xu_ly',
            ],
            [
                'Hỏi về mã giảm giá',
                'Mã giảm giá sinh viên được áp dụng thế nào?',
                'da_xu_ly',
            ],
            [
                'Góp ý giao diện',
                'Mong cửa hàng bổ sung thêm tài liệu học tập.',
                'da_xu_ly',
            ],
        ];

        foreach ($messages as $index => [
            $subject,
            $message,
            $status,
        ]) {
            $number = $index + 1;

            $user = User::query()
                ->where('email', "customer{$number}@example.test")
                ->firstOrFail();

            $guest = $number === 5;

            $email = $guest
                ? 'guest@example.test'
                : $user->email;

            $subject = '[SEED] '.$subject;

            if (DB::table('lien_he')
                ->where('email', $email)
                ->where('tieu_de', $subject)
                ->exists()) {
                continue;
            }

            DB::table('lien_he')->insert([
                'user_id' => $guest ? null : $user->id,
                'ho_ten' => $guest ? 'Khách vãng lai' : $user->name,
                'email' => $email,
                'so_dien_thoai' => $guest
                    ? null
                    : $user->so_dien_thoai,
                'tieu_de' => $subject,
                'noi_dung' => $message,
                'trang_thai' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
