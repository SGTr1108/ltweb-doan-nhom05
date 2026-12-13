<?php

namespace Tests\Unit;

use App\Enums\LoaiGiamGia;
use App\Models\MaGiamGia;
use App\Services\CouponCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CouponCalculatorTest extends TestCase
{
    public static function examples(): array
    {
        return [
            'floor then fixed' => [101, 15, null, 10, 15, 10],
            'cap' => [200, 50, 20, 15, 20, 15],
            'fixed clipped' => [101, 15, null, 200, 15, 86],
            'no more than goods' => [100, 100, null, 200, 100, 0],
            'no fractional VND' => [1, 10, null, 1, 0, 1],
            'empty' => [0, 10, null, 5, 0, 0],
        ];
    }

    #[DataProvider('examples')]
    public function test_snapshot(int $subtotal, int $rate, ?int $cap, int $fixed, int $expectedRate, int $expectedFixed): void
    {
        $coupons = [
            new MaGiamGia(['loai_giam_gia' => LoaiGiamGia::CO_DINH, 'gia_tri' => $fixed]),
            new MaGiamGia(['loai_giam_gia' => LoaiGiamGia::PHAN_TRAM, 'gia_tri' => $rate, 'giam_toi_da' => $cap]),
        ];

        [$percentage,$amount,$snapshots] = CouponCalculator::calculate($subtotal, $coupons);

        $this->assertSame([$expectedRate, $expectedFixed], [$percentage, $amount]);
        $this->assertSame($percentage + $amount, array_sum(array_column($snapshots, 'so_tien_giam')));
        if ($amount > 0) {
            $this->assertSame($subtotal - $percentage, end($snapshots)['co_so_tinh_giam']);
        }
    }
}
