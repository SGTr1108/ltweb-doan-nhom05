@extends('layouts.admin')

@section('title', 'Dashboard Quản trị | BookStore SV')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Dashboard Doanh thu & Tồn kho</h1>
            <p class="text-muted small mb-0">Thống kê bán hàng từ {{ $from }} đến {{ $to }}</p>
        </div>

        <form method="get" action="{{ route('admin.dashboard') }}" class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label for="from" class="form-label small mb-1">Từ ngày</label>
                <input type="date" id="from" name="from" value="{{ $from }}" class="form-control form-control-sm">
            </div>
            <div>
                <label for="to" class="form-label small mb-1">Đến ngày</label>
                <input type="date" id="to" name="to" value="{{ $to }}" class="form-control form-control-sm">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card stat-success">
                <div class="card-body">
                    <div class="text-muted small">Doanh thu trong kỳ</div>
                    <div class="fs-4 fw-bold text-success">{{ number_format($summary['completed_revenue'], 0, ',', '.') }} đ</div>
                    <div class="small text-muted">Lũy kế: {{ number_format($summary['all_time_revenue'], 0, ',', '.') }} đ</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="text-muted small">Đơn hoàn thành / Đang xử lý</div>
                    <div class="fs-4 fw-bold">{{ $summary['completed_orders'] }} / {{ $summary['pending_orders'] }}</div>
                    <div class="small text-muted">Hoàn thành trong kỳ / đang mở</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="text-muted small">Sản phẩm / Danh mục / Học phần</div>
                    <div class="fs-4 fw-bold">{{ $summary['total_products'] }}</div>
                    <div class="small text-muted">{{ $summary['total_categories'] }} danh mục · {{ $summary['total_courses'] }} học phần · {{ $summary['active_coupons'] }} mã giảm giá</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card stat-warning">
                <div class="card-body">
                    <div class="text-muted small">Cảnh báo tồn kho</div>
                    <div class="fs-4 fw-bold text-danger">{{ $summary['low_stock_count'] }}</div>
                    <div class="small text-muted">Trong đó {{ $summary['out_of_stock_count'] }} sản phẩm đã hết hàng</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Biểu đồ doanh thu theo ngày (đơn hoàn thành)</div>
                <div class="card-body">
                    @if ($dailyRevenue->isEmpty())
                        <p class="text-muted mb-0">Chưa có đơn hàng hoàn thành trong khoảng thời gian đã chọn.</p>
                    @else
                        <canvas id="revenueChart" height="140" class="mb-3"></canvas>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>Ngày</th>
                                        <th class="text-end">Số đơn</th>
                                        <th class="text-end">Doanh thu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($dailyRevenue as $row)
                                        <tr>
                                            <td>{{ $row->order_date }}</td>
                                            <td class="text-end">{{ $row->order_count }}</td>
                                            <td class="text-end fw-semibold">{{ number_format($row->revenue, 0, ',', '.') }} đ</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Sản phẩm bán chạy</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th class="text-end">Đã bán</th>
                                    <th class="text-end">Doanh thu</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($bestSellingProducts as $item)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.products.edit', $item->id) }}" class="text-decoration-none fw-medium">
                                                {{ $item->name }}
                                            </a>
                                            <div class="small text-muted">Tồn: {{ $item->stock }}</div>
                                        </td>
                                        <td class="text-end fw-bold">{{ $item->total_sold }}</td>
                                        <td class="text-end">{{ number_format($item->total_revenue, 0, ',', '.') }} đ</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">Chưa có dữ liệu bán hàng.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold text-danger">Cảnh báo tồn kho thấp</span>
                    <a href="{{ route('admin.products.index', ['stock_status' => 'low']) }}" class="btn btn-outline-danger btn-sm">Xem tất cả</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Danh mục</th>
                                    <th class="text-center">Tồn / Ngưỡng</th>
                                    <th>Trạng thái</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lowStockProducts as $sp)
                                    <tr>
                                        <td class="fw-medium">{{ $sp->name }}</td>
                                        <td>{{ $sp->category->name }}</td>
                                        <td class="text-center fw-bold">{{ $sp->stock }} / {{ $sp->low_stock_threshold }}</td>
                                        <td>
                                            @if ($sp->isOutOfStock())
                                                <span class="badge bg-danger">Hết hàng</span>
                                            @else
                                                <span class="badge bg-warning text-dark">Sắp hết</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.products.edit', $sp) }}" class="btn btn-sm btn-outline-primary">Nhập kho</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-success py-3">Tất cả sản phẩm đều đủ tồn kho an toàn.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Đơn hàng gần đây</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Mã</th>
                                    <th>Khách hàng</th>
                                    <th class="text-end">Tổng tiền</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentOrders as $order)
                                    <tr>
                                        <td>#{{ $order->id }}</td>
                                        <td>
                                            {{ $order->customer_name }}
                                            <div class="small text-muted">{{ $order->delivery_method === 'dormitory' ? 'Giao KTX' : 'Tại quầy' }}</div>
                                        </td>
                                        <td class="text-end">{{ number_format($order->total_amount, 0, ',', '.') }} đ</td>
                                        <td>
                                            <span class="badge bg-secondary-subtle text-dark">
                                                {{ \App\Models\Order::STATUSES[$order->status] ?? $order->status }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">Chưa có đơn hàng.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
@if ($dailyRevenue->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    if (window.Chart) {
        const ctx = document.getElementById('revenueChart');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($dailyRevenue->pluck('order_date')),
                datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: @json($dailyRevenue->pluck('revenue')->map(fn ($v) => (int) $v)),
                    backgroundColor: '#123b6d',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }
</script>
@endif
@endpush
