<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $fromDate = ! empty($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : Carbon::now()->subDays(29)->startOfDay();

        $toDate = ! empty($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : Carbon::now()->endOfDay();

        $from = $fromDate->toDateString();
        $to = $toDate->toDateString();

        $completedRevenue = (int) Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->sum('total_amount');

        $allTimeRevenue = (int) Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->sum('total_amount');

        $completedOrdersCount = Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->count();

        $pendingOrdersCount = Order::query()
            ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_SHIPPING])
            ->count();

        $dailyRevenue = Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->selectRaw('DATE(created_at) as order_date, COUNT(*) as order_count, SUM(total_amount) as revenue')
            ->groupByRaw('DATE(created_at)')
            ->orderBy('order_date')
            ->get();

        $bestSellingProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('orders.created_at', [$fromDate, $toDate])
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.stock', 'products.low_stock_threshold')
            ->selectRaw('products.id, products.name, products.sku, products.stock, products.low_stock_threshold, SUM(order_items.quantity) as total_sold, SUM(order_items.quantity * order_items.unit_price) as total_revenue')
            ->orderByDesc('total_sold')
            ->limit(10)
            ->get();

        $lowStockProducts = Product::with(['category', 'course'])
            ->lowStock()
            ->orderBy('stock')
            ->orderBy('name')
            ->get();

        $summary = [
            'completed_revenue' => $completedRevenue,
            'all_time_revenue' => $allTimeRevenue,
            'completed_orders' => $completedOrdersCount,
            'pending_orders' => $pendingOrdersCount,
            'total_products' => Product::count(),
            'total_categories' => Category::count(),
            'total_courses' => Course::count(),
            'active_coupons' => Coupon::where('is_active', true)->count(),
            'low_stock_count' => $lowStockProducts->count(),
            'out_of_stock_count' => $lowStockProducts->where('stock', 0)->count(),
        ];

        $recentOrders = Order::with('user')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact(
            'from',
            'to',
            'summary',
            'dailyRevenue',
            'bestSellingProducts',
            'lowStockProducts',
            'recentOrders'
        ));
    }
}
