<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ThongKeService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ThongKeController extends Controller
{
    public function __construct(private readonly ThongKeService $thongKe) {}

    public function doanhThu(Request $request): View
    {
        $validated = $request->validate([
            'tu_ngay' => ['nullable', 'date_format:Y-m-d'],
            'den_ngay' => ['nullable', 'date_format:Y-m-d', ...($request->filled('tu_ngay') ? ['after_or_equal:tu_ngay'] : [])],
        ]);

        $range = $this->thongKe->resolveDateRange(
            $validated['tu_ngay'] ?? null,
            $validated['den_ngay'] ?? null
        );

        $kpis = $this->thongKe->fourKpis($range['startUtc'], $range['endUtc']);
        $series = $this->thongKe->dailyRevenueSeries($range['startUtc'], $range['endUtc']);

        return view('admin.thong-ke.doanh-thu', [
            'from' => $range['from'],
            'to' => $range['to'],
            'kpis' => $kpis,
            'series' => $series,
            'monthly' => $this->thongKe->monthlyRevenueSeries($series),
        ]);
    }

    public function banChay(Request $request): View
    {
        $validated = $request->validate([
            'tu_ngay' => ['nullable', 'date'],
            'den_ngay' => ['nullable', 'date', 'after_or_equal:tu_ngay'],
        ]);

        $range = $this->thongKe->resolveDateRange(
            $validated['tu_ngay'] ?? null,
            $validated['den_ngay'] ?? null
        );

        $bestSellers = $this->thongKe->bestSellers($range['startUtc'], $range['endUtc'], 20);

        return view('admin.thong-ke.ban-chay', [
            'from' => $range['from'],
            'to' => $range['to'],
            'bestSellers' => $bestSellers,
        ]);
    }

    public function tonKhoThap(): View
    {
        $lowStock = $this->thongKe->lowStockProducts(100);
        $threshold = (int) config('bookstore.inventory.low_stock_threshold', 5);

        return view('admin.thong-ke.ton-kho-thap', compact('lowStock', 'threshold'));
    }

    /**
     * API13: GET /api/v1/admin/thong-ke
     */
    public function apiIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tu_ngay' => ['nullable', 'date'],
            'den_ngay' => ['nullable', 'date', 'after_or_equal:tu_ngay'],
        ]);

        $range = $this->thongKe->resolveDateRange(
            $validated['tu_ngay'] ?? null,
            $validated['den_ngay'] ?? null
        );

        $kpis = $this->thongKe->fourKpis($range['startUtc'], $range['endUtc']);
        $series = $this->thongKe->dailyRevenueSeries($range['startUtc'], $range['endUtc']);

        return ApiResponse::success([
            'tu_ngay' => $range['from'],
            'den_ngay' => $range['to'],
            'chi_so' => $kpis,
            'doanh_thu_theo_ngay' => $series,
        ], 'Thống kê quản trị');
    }
}
