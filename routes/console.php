<?php

use App\Jobs\DoiSoatGiaoDich;
use App\Jobs\KiemTraDonHetHan;
use App\Jobs\XuLyHoanTien;
use App\Models\GiaoDichThanhToan;
use App\Models\HoanTien;
use App\Services\MoMoGateway;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    if (! app(MoMoGateway::class)->configured(false)) {
        return;
    }

    $due = GiaoDichThanhToan::where('phuong_thuc', 'momo')->whereNotNull('ma_don_cong_thanh_toan')
        ->where('so_tien_thuc_thu', 0)->where('updated_at', '<=', now()->subMinute())
        ->orderBy('updated_at')->orderBy('id')->limit(25);

    (clone $due)->whereIn('trang_thai', ['khoi_tao', 'dang_xu_ly', 'can_doi_soat'])
        ->whereHas('donHang', fn ($q) => $q->where(fn ($q) => $q->whereNull('het_han_thanh_toan_at')
            ->orWhere('het_han_thanh_toan_at', '>', now())->orWhere('trang_thai', '<>', 'cho_xac_nhan')
            ->orWhereNotNull('giao_dich_duoc_chap_nhan_id')
            ->orWhereHas('giaoDichThanhToans', fn ($t) => $t->where('so_tien_thuc_thu', '>', 0))))
        ->pluck('id')->each(fn ($id) => DoiSoatGiaoDich::dispatch($id));

    $due->whereHas('donHang', fn ($q) => $q->choXacNhan()->where('phuong_thuc_thanh_toan', 'momo')
        ->whereNull('giao_dich_duoc_chap_nhan_id')->where('tong_thanh_toan', '>', 0)
        ->whereIn('trang_thai_thanh_toan', ['chua_thanh_toan', 'dang_xu_ly', 'that_bai'])
        ->where('het_han_thanh_toan_at', '<=', now())
        ->whereDoesntHave('giaoDichThanhToans', fn ($t) => $t->where('so_tien_thuc_thu', '>', 0)))
        ->pluck('don_hang_id')->unique()->each(fn ($id) => KiemTraDonHetHan::dispatch($id));

    HoanTien::whereBetween('so_tien_yeu_cau', [1000, 50000000])
        ->whereHas('giaoDichThanhToan', fn ($q) => $q->where('phuong_thuc', 'momo'))
        ->where(fn ($q) => $q->where('trang_thai', 'cho_xu_ly')
            ->orWhere(fn ($q) => $q->whereIn('trang_thai', ['dang_xu_ly', 'can_doi_soat'])
                ->where(function ($q) {
                    foreach ([0 => 1, 1 => 2, 2 => 4, 3 => 8, 4 => 16, 5 => 30] as $count => $minutes) {
                        $q->orWhere(fn ($row) => $row->where('so_lan_doi_soat', $count === 5 ? '>=' : '=', $count)
                            ->where('updated_at', '<=', now()->subMinutes($minutes)));
                    }
                })))
        ->orderBy('updated_at')->orderBy('id')->limit(25)->pluck('id')
        ->each(fn ($id) => XuLyHoanTien::dispatch($id));
})->name('momo:dispatch')->everyMinute()->withoutOverlapping(5);
