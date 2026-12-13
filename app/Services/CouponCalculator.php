<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LoaiGiamGia;
use App\Models\MaGiamGia;

final class CouponCalculator
{
    /**
     * Eligibility is checked against the original goods subtotal by GioHangService.
     *
     * @param  list<MaGiamGia>  $coupons
     * @return array{int,int,list<array{coupon:MaGiamGia,co_so_tinh_giam:int,so_tien_giam:int}>}
     */
    public static function calculate(int $subtotal, array $coupons): array
    {
        $remaining = $subtotal;
        $percentage = $fixed = 0;
        $snapshots = [];
        foreach ([LoaiGiamGia::PHAN_TRAM, LoaiGiamGia::CO_DINH] as $type) {
            foreach ($coupons as $coupon) {
                if ($coupon->loai_giam_gia !== $type || $remaining <= 0) {
                    continue;
                }
                $amount = $coupon->gia_tri;
                if ($type === LoaiGiamGia::PHAN_TRAM) {
                    // Exact floor in VND without multiplying a large subtotal by 100.
                    $amount = intdiv($remaining, 100) * $amount + intdiv(($remaining % 100) * $amount, 100);
                    $amount = min($amount, $coupon->giam_toi_da ?? $remaining);
                }
                $amount = min($remaining, $amount);
                if ($amount <= 0) {
                    continue;
                }
                $snapshots[] = ['coupon' => $coupon, 'co_so_tinh_giam' => $remaining, 'so_tien_giam' => $amount];
                $remaining -= $amount;
                if ($type === LoaiGiamGia::PHAN_TRAM) {
                    $percentage += $amount;
                } else {
                    $fixed += $amount;
                }
            }
        }

        return [$percentage, $fixed, $snapshots];
    }
}
