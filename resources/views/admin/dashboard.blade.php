@extends('layouts.admin')

@section('title', 'Tổng quan quản trị')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Tổng quan quản trị</h1>
            <p class="text-muted small mb-0">Số liệu từ {{ $from }} đến {{ $to }} (múi giờ Việt Nam)</p>
        </div>

        <form method="get" action="{{ route('admin.dashboard') }}" class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label for="tu_ngay" class="form-label small mb-1">Từ ngày</label>
                <input type="date" id="tu_ngay" name="tu_ngay" value="{{ $from }}" class="form-control form-control-sm">
            </div>
            <div>
                <label for="den_ngay" class="form-label small mb-1">Đến ngày</label>
                <input type="date" id="den_ngay" name="den_ngay" value="{{ $to }}" class="form-control form-control-sm">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-metric-card
                label="Doanh thu trong kỳ"
                :value="number_format($kpis['doanh_thu'], 0, ',', '.').' đ'"
                icon="cash-stack"
                description="Đơn hoàn tất đã thanh toán / 0đ" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-metric-card
                label="Đơn hoàn tất"
                :value="$kpis['don_hoan_tat']"
                icon="check2-circle"
                description="Hoàn tất trong khoảng lọc" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-metric-card
                label="Đơn chờ xác nhận"
                :value="$kpis['don_cho_xac_nhan']"
                icon="hourglass-split"
                description="Cần xử lý ngay" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-metric-card
                label="Cảnh báo tồn kho thấp"
                :value="$kpis['ton_kho_thap']"
                icon="exclamation-triangle"
                description="Sản phẩm có tồn ≤ {{ config('bookstore.inventory.low_stock_threshold', 5) }}" />
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Doanh thu theo ngày</span>
                    <a href="{{ route('admin.thong-ke.doanh-thu', ['tu_ngay' => $from, 'den_ngay' => $to]) }}" class="btn btn-sm btn-outline-primary">Chi tiết</a>
                </div>
                <div class="card-body">
                    @if ($dailyRevenue->isEmpty())
                        <p class="text-muted mb-0">Chưa có doanh thu trong khoảng thời gian đã chọn.</p>
                    @else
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
                                            <td>{{ $row['ngay'] }}</td>
                                            <td class="text-end">{{ $row['so_don'] }}</td>
                                            <td class="text-end fw-semibold">{{ number_format($row['doanh_thu'], 0, ',', '.') }} đ</td>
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
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Top sản phẩm bán chạy</span>
                    <a href="{{ route('admin.thong-ke.ban-chay') }}" class="btn btn-sm btn-outline-primary">Xem thêm</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th class="text-end">SL bán</th>
                                    <th class="text-end">Doanh thu</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($bestSellers as $item)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.san-pham.edit', $item->id) }}" class="text-decoration-none fw-medium">
                                                {{ $item->ten }}
                                            </a>
                                            <div class="small text-muted">Tồn: {{ $item->so_luong_ton }}</div>
                                        </td>
                                        <td class="text-end fw-bold">{{ $item->tong_so_luong }}</td>
                                        <td class="text-end">{{ number_format((int) $item->tong_doanh_thu, 0, ',', '.') }} đ</td>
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
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold text-danger">Cảnh báo tồn kho thấp</span>
                    <a href="{{ route('admin.thong-ke.ton-kho-thap') }}" class="btn btn-sm btn-outline-danger">Xem tất cả</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Danh mục</th>
                                    <th class="text-center">Tồn kho</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lowStock as $sp)
                                    <tr>
                                        <td class="fw-medium">{{ $sp->ten }}</td>
                                        <td>{{ $sp->danhMuc->ten }}</td>
                                        <td class="text-center">
                                            <span class="badge {{ $sp->so_luong_ton === 0 ? 'text-bg-danger' : 'text-bg-warning' }}">
                                                {{ $sp->so_luong_ton }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.san-pham.edit', $sp) }}" class="btn btn-sm btn-outline-primary">Điều chỉnh</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-success py-3">Tất cả sản phẩm đều đủ tồn kho.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Đơn hàng gần đây</span>
                    <a href="{{ route('admin.don-hang.index') }}" class="btn btn-sm btn-outline-primary">Quản lý đơn</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Mã đơn</th>
                                    <th>Người nhận</th>
                                    <th class="text-end">Tổng tiền</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentOrders as $order)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.don-hang.show', $order) }}" class="fw-semibold text-decoration-none">
                                                {{ $order->ma_don_hang }}
                                            </a>
                                        </td>
                                        <td>{{ $order->ten_nguoi_nhan }}</td>
                                        <td class="text-end">{{ number_format($order->tong_thanh_toan, 0, ',', '.') }} đ</td>
                                        <td><x-status-badge :status="$order->trang_thai" /></td>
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
