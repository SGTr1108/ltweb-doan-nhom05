<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Models\SanPham;
use App\Models\KhuKyTucXa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DonHangSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo orders are not allowed in production.');
        }

        $admin = User::query()
            ->where('email', 'admin@example.test')
            ->firstOrFail();

        $statuses = [
            ...array_fill(0, 15, 'hoan_tat'),
            'cho_xac_nhan',
            'cho_xac_nhan',
            'dang_chuan_bi',
            'dang_giao',
            'da_huy',
        ];

        foreach ($statuses as $index => $status) {
            $number = $index + 1;
            $orderCode = sprintf('SEED-DH%03d', $number);

            DB::transaction(function () use (
                $index,
                $number,
                $status,
                $orderCode,
                $admin
            ) {
                if (DB::table('don_hang')
                    ->where('ma_don_hang', $orderCode)
                    ->exists()) {
                    return;
                }

                $customerNumber = ($index % 5) + 1;

                $user = User::query()
                    ->where(
                        'email',
                        "customer{$customerNumber}@example.test"
                    )
                    ->firstOrFail();

                $productNumber = $number >= 15
                    ? $number + 1
                    : $number;

                $product = SanPham::query()
                    ->where(
                        'ma_san_pham',
                        sprintf('SP%03d', $productNumber)
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                $quantity = 1;
                $subtotal = $product->gia_ban * $quantity;

                $dorm = KhuKyTucXa::query()
                    ->where('ma_khu', 'KTX001')
                    ->firstOrFail();

                $delivery = $number % 2 === 0
                    || $status === 'dang_giao';

                $fee = $delivery ? $dorm->phi_giao_hang : 0;
                $total = $subtotal + $fee;

                $completed = $status === 'hoan_tat';
                $cancelled = $status === 'da_huy';

                $confirmed = in_array($status, [
                    'dang_chuan_bi',
                    'dang_giao',
                    'hoan_tat',
                ], true);

                $shipped = $delivery && in_array($status, [
                    'dang_giao',
                    'hoan_tat',
                ], true);

                $createdAt = $completed
                    ? now()->subDays(21 - $number)
                    : now()->subHours(6);

                $confirmedAt = $confirmed
                    ? $createdAt->copy()->addMinutes(10)
                    : null;

                $shippedAt = $shipped
                    ? $createdAt->copy()->addHour()
                    : null;

                $completedAt = $completed
                    ? $createdAt->copy()->addHours(2)
                    : null;

                $cancelledAt = $cancelled
                    ? $createdAt->copy()->addMinutes(15)
                    : null;

                $orderId = DB::table('don_hang')->insertGetId([
                    'user_id' => $user->id,
                    'ma_don_hang' => $orderCode,
                    'idempotency_key' => (string) Str::uuid(),
                    'request_hash' => hash('sha256', $orderCode),

                    'ten_nguoi_nhan' => $user->name,
                    'so_dien_thoai_nhan' => $user->so_dien_thoai,

                    'hinh_thuc_nhan_hang' => $delivery
                        ? 'giao_ky_tuc_xa'
                        : 'nhan_tai_cua_hang',

                    'dia_chi_nhan_snapshot' => $delivery
                        ? $dorm->dia_chi
                        : 'LTW01 Student Bookstore',

                    'ten_khu_ky_tuc_xa_snapshot' => $delivery
                        ? $dorm->ten_khu
                        : null,

                    'khu_ky_tuc_xa_id' => $delivery
                        ? $dorm->id
                        : null,

                    'ghi_chu_khach_hang' => 'Don hang du lieu mau',

                    'tong_tien_hang' => $subtotal,
                    'giam_gia_phan_tram' => 0,
                    'giam_gia_co_dinh' => 0,
                    'tong_giam_gia' => 0,
                    'phi_giao_hang' => $fee,
                    'tong_thanh_toan' => $total,

                    'trang_thai' => $status,
                    'phuong_thuc_thanh_toan' => 'cod',
                    'trang_thai_thanh_toan' => $completed
                        ? 'da_thanh_toan'
                        : 'chua_thanh_toan',

                    'xac_nhan_at' => $confirmedAt,
                    'bat_dau_giao_at' => $shippedAt,
                    'hoan_tat_at' => $completedAt,
                    'da_thanh_toan_at' => $completedAt,
                    'huy_at' => $cancelledAt,
                    'hoan_ton_at' => $cancelledAt,

                    'ly_do_huy' => $cancelled
                        ? 'Khach hang huy don mau'
                        : null,

                    'created_at' => $createdAt,
                    'updated_at' => $completedAt
                        ?? $cancelledAt
                        ?? now(),
                ]);

                $detailId = DB::table('chi_tiet_don')->insertGetId([
                    'don_hang_id' => $orderId,
                    'san_pham_id' => $product->id,
                    'ten_san_pham_snapshot' => $product->ten,
                    'hinh_anh_snapshot' => $product->hinh_anh,
                    'don_gia' => $product->gia_ban,
                    'so_luong' => $quantity,
                    'thanh_tien' => $subtotal,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                $before = $product->so_luong_ton;

                if ($before < $quantity) {
                    throw new \RuntimeException(
                        'Insufficient seed stock: '.$product->ma_san_pham
                    );
                }

                $after = $before - $quantity;

                $product->so_luong_ton = $after;
                $product->save();

                DB::table('bien_dong_ton_kho')->insert([
                    'san_pham_id' => $product->id,
                    'chi_tiet_don_hang_id' => $detailId,
                    'loai_bien_dong' => 'ban_hang',
                    'so_luong_thay_doi' => -$quantity,
                    'ton_truoc' => $before,
                    'ton_sau' => $after,
                    'ly_do' => 'Xuat kho don hang mau',
                    'nguoi_thuc_hien_id' => null,
                    'ma_nghiep_vu' => $orderCode.'-SALE',
                    'created_at' => now(),
                ]);

                if ($cancelled) {
                    $product->so_luong_ton = $before;
                    $product->save();

                    DB::table('bien_dong_ton_kho')->insert([
                        'san_pham_id' => $product->id,
                        'chi_tiet_don_hang_id' => $detailId,
                        'loai_bien_dong' => 'hoan_ton',
                        'so_luong_thay_doi' => $quantity,
                        'ton_truoc' => $after,
                        'ton_sau' => $before,
                        'ly_do' => 'Hoan ton don hang mau da huy',
                        'nguoi_thuc_hien_id' => null,
                        'ma_nghiep_vu' => $orderCode.'-RESTORE',
                        'created_at' => now(),
                    ]);
                }

                $history = [
                    [null, 'cho_xac_nhan', $createdAt, null, 'system'],
                ];

                if ($confirmed) {
                    $history[] = [
                        'cho_xac_nhan',
                        'dang_chuan_bi',
                        $confirmedAt,
                        $admin->id,
                        'admin',
                    ];
                }

                if ($shipped || $completed) {
                    $history[] = [
                        'dang_chuan_bi',
                        'san_sang',
                        $createdAt->copy()->addMinutes(30),
                        $admin->id,
                        'admin',
                    ];
                }

                if ($shipped) {
                    $history[] = [
                        'san_sang',
                        'dang_giao',
                        $shippedAt,
                        $admin->id,
                        'admin',
                    ];
                }

                if ($completed) {
                    $history[] = [
                        $delivery ? 'dang_giao' : 'san_sang',
                        'hoan_tat',
                        $completedAt,
                        $admin->id,
                        'admin',
                    ];
                }

                if ($cancelled) {
                    $history[] = [
                        'cho_xac_nhan',
                        'da_huy',
                        $cancelledAt,
                        $user->id,
                        'customer',
                    ];
                }

                foreach ($history as $step => [
                    $old,
                    $new,
                    $time,
                    $actor,
                    $source,
                ]) {
                    DB::table('lich_su_trang_thai_don')->insert([
                        'don_hang_id' => $orderId,
                        'trang_thai_cu' => $old,
                        'trang_thai_moi' => $new,
                        'nguoi_thuc_hien_id' => $actor,
                        'nguon_thuc_hien' => $source,
                        'ly_do' => 'Lich su don hang mau',
                        'ma_su_kien' => $orderCode.'-H-'.$step,
                        'created_at' => $time,
                    ]);
                }

                if ($completed) {
                    $transactionId = DB::table(
                        'giao_dich_thanh_toan'
                    )->insertGetId([
                        'don_hang_id' => $orderId,
                        'ma_giao_dich' => $orderCode.'-COD',
                        'phuong_thuc' => 'cod',
                        'ma_yeu_cau' => $orderCode.'-REQ',
                        'so_tien_yeu_cau' => $total,
                        'so_tien_thuc_thu' => $total,
                        'trang_thai' => 'thanh_cong',
                        'thanh_cong_luc' => $completedAt,
                        'xac_minh_luc' => $completedAt,
                        'nguon_xac_minh' => 'admin',
                        'nguoi_xac_nhan_id' => $admin->id,
                        'so_lan_doi_soat' => 0,
                        'created_at' => $createdAt,
                        'updated_at' => $completedAt,
                    ]);

                    DB::table('don_hang')
                        ->where('id', $orderId)
                        ->update([
                            'giao_dich_duoc_chap_nhan_id' => $transactionId,
                        ]);
                }
            });
        }
    }
}
