<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DanhGiaSeeder extends Seeder
{
    public function run(): void
    {
        $comments = [
            'Sách dễ hiểu, phù hợp với sinh viên.',
            'Nội dung trình bày rõ ràng.',
            'Tài liệu hữu ích cho học phần.',
            'Có nhiều kiến thức thực hành.',
            'Nội dung khá tốt, dễ theo dõi.',
        ];

        $details = DB::table('chi_tiet_don as ct')
            ->join('don_hang as dh', 'dh.id', '=', 'ct.don_hang_id')
            ->where('dh.trang_thai', 'hoan_tat')
            ->where('dh.ma_don_hang', 'like', 'SEED-DH%')
            ->select([
                'ct.id',
                'ct.san_pham_id',
                'dh.user_id',
                'dh.hoan_tat_at',
            ])
            ->orderBy('dh.ma_don_hang')
            ->limit(15)
            ->get();

        foreach ($details as $index => $detail) {
            $exists = DB::table('danh_gia')
                ->where(function ($query) use ($detail) {
                    $query->where('chi_tiet_don_id', $detail->id)
                        ->orWhere(function ($query) use ($detail) {
                            $query->where('user_id', $detail->user_id)
                                ->where(
                                    'san_pham_id',
                                    $detail->san_pham_id
                                );
                        });
                })
                ->exists();

            if ($exists) {
                continue;
            }

            $time = \Illuminate\Support\Carbon::parse(
                $detail->hoan_tat_at
            )->addHour();

            DB::table('danh_gia')->insert([
                'user_id' => $detail->user_id,
                'san_pham_id' => $detail->san_pham_id,
                'chi_tiet_don_id' => $detail->id,
                'so_sao' => [5, 4, 5, 3, 4][$index % 5],
                'noi_dung' => $comments[$index % 5],
                'created_at' => $time,
                'updated_at' => $time,
            ]);
        }
    }
}
