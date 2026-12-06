<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HinhThucNhanHang;
use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDonHang;
use App\Enums\TrangThaiThanhToan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DonHang extends Model
{
    protected $table = 'don_hang';

    protected $guarded = ['*'];

    protected $hidden = [
        'idempotency_key',
        'request_hash',
    ];

    protected $attributes = [
        'trang_thai' => 'cho_xac_nhan',
        'trang_thai_thanh_toan' => 'chua_thanh_toan',
        'giam_gia_phan_tram' => 0,
        'giam_gia_co_dinh' => 0,
        'tong_giam_gia' => 0,
        'phi_giao_hang' => 0,
    ];

    protected function casts(): array
    {
        return [
            'hinh_thuc_nhan_hang' => HinhThucNhanHang::class,
            'phuong_thuc_thanh_toan' => PhuongThucThanhToan::class,
            'trang_thai' => TrangThaiDonHang::class,
            'trang_thai_thanh_toan' => TrangThaiThanhToan::class,

            'vi_do_giao_hang' => 'decimal:7',
            'kinh_do_giao_hang' => 'decimal:7',
            'khoang_cach_met' => 'integer',
            'cau_hinh_giao_hang_snapshot' => 'array',

            'tong_tien_hang' => 'integer',
            'giam_gia_phan_tram' => 'integer',
            'giam_gia_co_dinh' => 'integer',
            'tong_giam_gia' => 'integer',
            'phi_giao_hang' => 'integer',
            'tong_thanh_toan' => 'integer',

            'het_han_thanh_toan_at' => 'datetime',
            'da_thanh_toan_at' => 'datetime',
            'xac_nhan_at' => 'datetime',
            'bat_dau_giao_at' => 'datetime',
            'hoan_tat_at' => 'datetime',
            'huy_at' => 'datetime',
            'xac_nhan_tra_hang_at' => 'datetime',
            'hoan_ton_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function diaChi(): BelongsTo
    {
        return $this->belongsTo(DiaChi::class, 'dia_chi_id');
    }

    public function khuKyTucXa(): BelongsTo
    {
        return $this->belongsTo(KhuKyTucXa::class, 'khu_ky_tuc_xa_id');
    }

    public function nguoiXacNhanTraHang(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'nguoi_xac_nhan_tra_hang_id'
        );
    }

    public function chiTiets(): HasMany
    {
        return $this->hasMany(ChiTietDon::class, 'don_hang_id');
    }

    public function suDungMas(): HasMany
    {
        return $this->hasMany(SuDungMa::class, 'don_hang_id');
    }

    public function donHangMaGiamGias(): HasMany
    {
        return $this->hasMany(
            DonHangMaGiamGia::class,
            'don_hang_id'
        );
    }

    public function lichSuTrangThais(): HasMany
    {
        return $this->hasMany(
            LichSuTrangThaiDon::class,
            'don_hang_id'
        );
    }

    public function giaoDichThanhToans(): HasMany
    {
        return $this->hasMany(
            GiaoDichThanhToan::class,
            'don_hang_id'
        );
    }

    public function giaoDichDuocChapNhan(): BelongsTo
    {
        return $this->belongsTo(
            GiaoDichThanhToan::class,
            'giao_dich_duoc_chap_nhan_id'
        );
    }

    public function scopeCuaUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeHoanTat(Builder $query): Builder
    {
        return $query->where('trang_thai', 'hoan_tat');
    }

    public function scopeChoXacNhan(Builder $query): Builder
    {
        return $query->where('trang_thai', 'cho_xac_nhan');
    }

    public function scopeTinhDoanhThu(Builder $query): Builder
    {
        return $query
            ->where('trang_thai', 'hoan_tat')
            ->whereIn('trang_thai_thanh_toan', [
                'da_thanh_toan',
                'khong_can_thanh_toan',
            ]);
    }
}
