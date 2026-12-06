<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonHang;
use App\Services\Admin\ThongKeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ThongKeService $thongKe) {}

    public function index(Request $request): View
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
        $dailyRevenue = $this->thongKe->dailyRevenueSeries($range['startUtc'], $range['endUtc']);
        $bestSellers = $this->thongKe->bestSellers($range['startUtc'], $range['endUtc'], 5);
        $lowStock = $this->thongKe->lowStockProducts(5);
        $recentOrders = DonHang::with('user')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'from' => $range['from'],
            'to' => $range['to'],
            'kpis' => $kpis,
            'dailyRevenue' => $dailyRevenue,
            'bestSellers' => $bestSellers,
            'lowStock' => $lowStock,
            'recentOrders' => $recentOrders,
        ]);
    }
}
