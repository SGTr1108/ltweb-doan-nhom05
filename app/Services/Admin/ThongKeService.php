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
        $endVn = $denNgay
            ? Carbon::parse($denNgay, self::TZ)->endOfDay()
            : Carbon::now(self::TZ)->endOfDay();

        $startVn = $tuNgay
            ? Carbon::parse($tuNgay, self::TZ)->startOfDay()
            : $endVn->copy()->subDays(29)->startOfDay();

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
        // hoan_tat_at is UTC DATETIME. Modern Vietnamese business dates use UTC+07.
        $orders = DonHang::query()->tinhDoanhThu()->whereBetween('hoan_tat_at', [$startUtc, $endUtc]);
        $day = $orders->getConnection()->getDriverName() === 'sqlite'
            ? "date(hoan_tat_at, '+7 hours')"
            : 'DATE(DATE_ADD(hoan_tat_at, INTERVAL 7 HOUR))';

        return $orders->toBase()
            ->selectRaw("$day AS ngay, COUNT(*) AS so_don, SUM(tong_thanh_toan) AS doanh_thu")
            ->groupByRaw($day)->orderBy('ngay')->get()
            ->map(fn ($row) => [
                'ngay' => $row->ngay,
                'so_don' => (int) $row->so_don,
                'doanh_thu' => (int) $row->doanh_thu,
            ]);
    }

    public function monthlyRevenueSeries(Collection $daily): Collection
    {
        return $daily->groupBy(fn (array $row) => substr($row['ngay'], 0, 7))
            ->map(fn (Collection $days, string $month) => [
                'thang' => $month,
                'so_don' => $days->sum('so_don'),
                'doanh_thu' => $days->sum('doanh_thu'),
            ])->values();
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
