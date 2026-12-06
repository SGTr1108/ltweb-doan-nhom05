<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiGiaoDich;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GiaoDichThanhToan extends Model
{
    protected $table = 'giao_dich_thanh_toan';

    protected $guarded = ['*'];

    protected $hidden = [
        'du_lieu_doi_tac',
        'ma_yeu_cau',
        'url_thanh_toan',
    ];

    protected $attributes = [
        'trang_thai' => 'khoi_tao',
        'so_tien_thuc_thu' => 0,
        'so_lan_doi_soat' => 0,
    ];

    protected function casts(): array
    {
        return [
            'phuong_thuc' => PhuongThucThanhToan::class,
            'trang_thai' => TrangThaiGiaoDich::class,
            'so_tien_yeu_cau' => 'integer',
            'so_tien_thuc_thu' => 'integer',
            'het_han_luc' => 'datetime',
            'thanh_cong_luc' => 'datetime',
            'xac_minh_luc' => 'datetime',
            'doi_soat_lan_cuoi_luc' => 'datetime',
            'du_lieu_doi_tac' => 'array',
            'so_lan_doi_soat' => 'integer',
        ];
    }

    public function donHang(): BelongsTo
    {
        return $this->belongsTo(DonHang::class, 'don_hang_id');
    }

    public function nguoiXacNhan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_xac_nhan_id');
    }

    public function hoanTiens(): HasMany
    {
        return $this->hasMany(
            HoanTien::class,
            'giao_dich_thanh_toan_id'
        );
    }

    public function donHangChapNhan(): HasOne
    {
        return $this->hasOne(
            DonHang::class,
            'giao_dich_duoc_chap_nhan_id'
        );
    }

    public function scopeThanhCong(Builder $query): Builder
    {
        return $query->where('trang_thai', 'thanh_cong');
    }

    public function scopeCanDoiSoat(Builder $query): Builder
    {
        return $query->where('trang_thai', 'can_doi_soat');
    }
}
