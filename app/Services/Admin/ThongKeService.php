<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\TrangThaiDonHang;
use App\Models\ChiTietDon;
use App\Models\DonHang;
use App\Models\SanPham;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ThongKeService
{
    private const TZ = 'Asia/Ho_Chi_Minh';

    /**
     * @return array{from: string, to: string, startUtc: Carbon, endUtc: Carbon}
     */
    public function resolveDateRange(?string $tuNgay, ?string $denNgay): array
    {
        $startVn = $tuNgay
            ? Carbon::parse($tuNgay, self::TZ)->startOfDay()
            : Carbon::now(self::TZ)->subDays(29)->startOfDay();

        $endVn = $denNgay
            ? Carbon::parse($denNgay, self::TZ)->endOfDay()
            : Carbon::now(self::TZ)->endOfDay();

        return [
            'from' => $startVn->toDateString(),
            'to' => $endVn->toDateString(),
            'startUtc' => $startVn->copy()->utc(),
            'endUtc' => $endVn->copy()->utc(),
        ];
    }

    /**
     * @return array{
     *     doanh_thu: int,
     *     don_hoan_tat: int,
     *     don_cho_xac_nhan: int,
     *     ton_kho_thap: int
     * }
     */
    public function fourKpis(Carbon $startUtc, Carbon $endUtc): array
    {
        $completedQuery = DonHang::query()
            ->tinhDoanhThu()
            ->whereBetween('hoan_tat_at', [$startUtc, $endUtc]);

        return [
            'doanh_thu' => (int) (clone $completedQuery)->sum('tong_thanh_toan'),
            'don_hoan_tat' => (clone $completedQuery)->count(),
            'don_cho_xac_nhan' => DonHang::query()->choXacNhan()->count(),
            'ton_kho_thap' => SanPham::query()->tonKhoThap()->count(),
        ];
    }

    /**
     * Chuỗi doanh thu theo ngày (múi giờ Việt Nam) trong khoảng lọc.
     *
     * @return Collection<int, array{ngay: string, so_don: int, doanh_thu: int}>
     */
    public function dailyRevenueSeries(Carbon $startUtc, Carbon $endUtc): Collection
    {
        $orders = DonHang::query()
            ->tinhDoanhThu()
            ->whereBetween('hoan_tat_at', [$startUtc, $endUtc])
            ->get(['id', 'hoan_tat_at', 'tong_thanh_toan']);

        return $orders
            ->groupBy(fn (DonHang $order) => $order->hoan_tat_at
                ? $order->hoan_tat_at->copy()->timezone(self::TZ)->format('Y-m-d')
                : 'N/A')
            ->sortKeys()
            ->map(fn (Collection $group, string $date) => [
                'ngay' => $date,
                'so_don' => $group->count(),
                'doanh_thu' => (int) $group->sum('tong_thanh_toan'),
            ])
            ->values();
    }

    /**
     * Top sản phẩm bán chạy theo số lượng từ đơn hoàn tất.
     */
    public function bestSellers(Carbon $startUtc, Carbon $endUtc, int $limit = 10): Collection
    {
        return ChiTietDon::query()
            ->join('don_hang', 'don_hang.id', '=', 'chi_tiet_don.don_hang_id')
            ->join('san_pham', 'san_pham.id', '=', 'chi_tiet_don.san_pham_id')
            ->where('don_hang.trang_thai', TrangThaiDonHang::HOAN_TAT->value)
            ->whereBetween('don_hang.hoan_tat_at', [$startUtc, $endUtc])
            ->groupBy(
                'san_pham.id',
                'san_pham.ma_san_pham',
                'san_pham.ten',
                'san_pham.so_luong_ton'
            )
            ->selectRaw(
                'san_pham.id, san_pham.ma_san_pham, san_pham.ten, san_pham.so_luong_ton,
                 SUM(chi_tiet_don.so_luong) AS tong_so_luong,
                 SUM(chi_tiet_don.thanh_tien) AS tong_doanh_thu'
            )
            ->orderByDesc('tong_so_luong')
            ->limit($limit)
            ->get();
    }

    public function lowStockProducts(int $limit = 50): Collection
    {
        return SanPham::with('danhMuc')
            ->tonKhoThap()
            ->orderBy('so_luong_ton')
            ->orderBy('ten')
            ->limit($limit)
            ->get();
    }
}
