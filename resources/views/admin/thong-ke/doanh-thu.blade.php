@extends('layouts.admin')

@section('title', 'Thống kê doanh thu')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Thống kê doanh thu</h1>
            <p class="text-muted small mb-0">Từ {{ $from }} đến {{ $to }} (múi giờ Việt Nam)</p>
        </div>

        <form method="get" action="{{ route('admin.thong-ke.doanh-thu') }}" class="d-flex flex-wrap gap-2 align-items-end">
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
        <div class="col-md-4">
            <x-metric-card label="Tổng doanh thu" :value="number_format($kpis['doanh_thu'], 0, ',', '.').' đ'" icon="cash-stack" />
        </div>
        <div class="col-md-4">
            <x-metric-card label="Đơn hoàn tất" :value="$kpis['don_hoan_tat']" icon="check2-circle" />
        </div>
        <div class="col-md-4">
            <x-metric-card label="Đơn chờ xác nhận" :value="$kpis['don_cho_xac_nhan']" icon="hourglass-split" />
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-semibold">Biểu đồ & Bảng doanh thu theo ngày</div>
        <div class="card-body">
            @if ($series->isEmpty())
                <p class="text-muted mb-0">Không có đơn hoàn tất trong khoảng thời gian đã chọn.</p>
            @else
                <canvas id="revenueChart" height="110" class="mb-4"></canvas>
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Ngày</th>
                                <th class="text-end">Số đơn hoàn tất</th>
                                <th class="text-end">Doanh thu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($series as $row)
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
@endsection

@push('scripts')
@if ($series->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    if (window.Chart) {
        new Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: {
                labels: @json($series->pluck('ngay')),
                datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: @json($series->pluck('doanh_thu')),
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
