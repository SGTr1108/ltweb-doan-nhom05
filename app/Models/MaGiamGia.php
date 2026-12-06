<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LoaiGiamGia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaGiamGia extends Model
{
    protected $table = 'ma_giam_gia';

    protected $fillable = [
        'ma',
        'ten',
        'mo_ta',
        'loai_giam_gia',
        'gia_tri',
        'gia_tri_don_toi_thieu',
        'giam_toi_da',
        'gioi_han_su_dung',
        'bat_dau_at',
        'ket_thuc_at',
        'trang_thai',
    ];

    protected $attributes = [
        'gia_tri_don_toi_thieu' => 0,
        'trang_thai' => 'hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'loai_giam_gia' => LoaiGiamGia::class,
            'gia_tri' => 'integer',
            'gia_tri_don_toi_thieu' => 'integer',
            'giam_toi_da' => 'integer',
            'gioi_han_su_dung' => 'integer',
            'bat_dau_at' => 'datetime',
            'ket_thuc_at' => 'datetime',
        ];
    }

    public function suDungMas(): HasMany
    {
        return $this->hasMany(SuDungMa::class, 'ma_giam_gia_id');
    }

    public function donHangMaGiamGias(): HasMany
    {
        return $this->hasMany(
            DonHangMaGiamGia::class,
            'ma_giam_gia_id'
        );
    }

    public function scopeHoatDong(Builder $query): Builder
    {
        return $query->where('trang_thai', 'hoat_dong');
    }

    public function scopeTrongThoiHan(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('bat_dau_at', '<=', $now)
            ->where('ket_thuc_at', '>', $now);
    }
}
