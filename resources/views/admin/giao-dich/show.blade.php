@extends('layouts.admin')

@section('title', 'Chi tiết giao dịch '.$giaoDich->ma_giao_dich)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 fw-bold mb-0">Giao dịch <code>{{ $giaoDich->ma_giao_dich }}</code></h1>
        <a href="{{ route('admin.giao-dich.index') }}" class="btn btn-outline-secondary btn-sm">Quay lại</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Thông tin giao dịch (chỉ đọc)</div>
                <div class="card-body small">
                    <p class="mb-2"><strong>Đơn hàng:</strong> <a href="{{ route('admin.don-hang.show', $giaoDich->don_hang_id) }}">{{ $giaoDich->donHang->ma_don_hang }}</a></p>
                    <p class="mb-2"><strong>Phương thức:</strong> {{ $giaoDich->phuong_thuc->value }}</p>
                    <p class="mb-2"><strong>Mã đối tác:</strong> <code>{{ $giaoDich->ma_giao_dich_doi_tac ?? '-' }}</code></p>
                    <p class="mb-2"><strong>Số tiền yêu cầu:</strong> {{ number_format($giaoDich->so_tien_yeu_cau, 0, ',', '.') }} đ</p>
                    <p class="mb-2"><strong>Số tiền thực thu:</strong> {{ number_format($giaoDich->so_tien_thuc_thu, 0, ',', '.') }} đ</p>
                    <p class="mb-2"><strong>Trạng thái:</strong> <x-status-badge :status="$giaoDich->trang_thai" /></p>
                    <p class="mb-2"><strong>Số lần đối soát:</strong> {{ $giaoDich->so_lan_doi_soat }}</p>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Yêu cầu hoàn tiền liên quan</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Mã hoàn tiền</th>
                                    <th>Người yêu cầu</th>
                                    <th class="text-end">Yêu cầu</th>
                                    <th class="text-end">Đã hoàn</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($giaoDich->hoanTiens as $ht)
                                    <tr>
                                        <td><code>{{ $ht->ma_hoan_tien }}</code></td>
                                        <td>{{ $ht->nguoiYeuCau?->name ?? 'Hệ thống' }}</td>
                                        <td class="text-end">{{ number_format($ht->so_tien_yeu_cau, 0, ',', '.') }} đ</td>
                                        <td class="text-end">{{ $ht->so_tien_da_hoan === null ? '—' : number_format($ht->so_tien_da_hoan, 0, ',', '.').' đ' }}</td>
                                        <td><x-status-badge :status="$ht->trang_thai" /></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">Chưa có yêu cầu hoàn tiền.</td>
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
