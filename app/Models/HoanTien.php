<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TrangThaiHoanTien;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HoanTien extends Model
{
    protected $table = 'hoan_tien';

    protected $guarded = ['*'];

    protected $hidden = [
        'du_lieu_doi_tac',
        'khoa_nghiep_vu',
        'ma_yeu_cau',
    ];

    protected $attributes = [
        'trang_thai' => 'cho_xu_ly',
        'so_tien_da_hoan' => 0,
        'so_lan_doi_soat' => 0,
    ];

    protected function casts(): array
    {
        return [
            'trang_thai' => TrangThaiHoanTien::class,
            'so_tien_yeu_cau' => 'integer',
            'so_tien_da_hoan' => 'integer',
            'du_lieu_doi_tac' => 'array',
            'yeu_cau_luc' => 'datetime',
            'gui_doi_tac_luc' => 'datetime',
            'hoan_thanh_luc' => 'datetime',
            'xac_minh_luc' => 'datetime',
            'doi_soat_lan_cuoi_luc' => 'datetime',
            'so_lan_doi_soat' => 'integer',
        ];
    }

    public function giaoDichThanhToan(): BelongsTo
    {
        return $this->belongsTo(
            GiaoDichThanhToan::class,
            'giao_dich_thanh_toan_id'
        );
    }

    public function nguoiYeuCau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_yeu_cau_id');
    }

    public function nguoiXacNhan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_xac_nhan_id');
    }

    public function scopeChoXuLy(Builder $query): Builder
    {
        return $query->where('trang_thai', 'cho_xu_ly');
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
