<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SanPham extends Model
{
    protected $table = 'san_pham';

    protected $fillable = [
        'danh_muc_id',
        'ma_san_pham',
        'ten',
        'slug',
        'mo_ta',
        'gia_ban',
        'hinh_anh',
        'tac_gia',
        'nha_xuat_ban',
        'trang_thai',
    ];

    protected $attributes = [
        'so_luong_ton' => 0,
        'trang_thai' => 'hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'gia_ban' => 'integer',
            'so_luong_ton' => 'integer',
        ];
    }

    public function danhMuc(): BelongsTo
    {
        return $this->belongsTo(DanhMuc::class, 'danh_muc_id');
    }

    public function hocPhans(): BelongsToMany
    {
        return $this->belongsToMany(
            HocPhan::class,
            'san_pham_hoc_phan',
            'san_pham_id',
            'hoc_phan_id'
        )->withTimestamps();
    }

    public function chiTietGioHangs(): HasMany
    {
        return $this->hasMany(ChiTietGioHang::class, 'san_pham_id');
    }

    public function chiTietDons(): HasMany
    {
        return $this->hasMany(ChiTietDon::class, 'san_pham_id');
    }

    public function bienDongTonKhos(): HasMany
    {
        return $this->hasMany(BienDongTonKho::class, 'san_pham_id');
    }

    public function danhGias(): HasMany
    {
        return $this->hasMany(DanhGia::class, 'san_pham_id');
    }

    public function scopeHoatDong(Builder $query): Builder
    {
        return $query->where('trang_thai', 'hoat_dong');
    }

    public function scopeConHang(Builder $query): Builder
    {
        return $query->where('so_luong_ton', '>', 0);
    }

    public function scopeTonKhoThap(Builder $query): Builder
    {
        return $query->where(
            'so_luong_ton',
            '<=',
            config('bookstore.inventory.low_stock_threshold', 5)
        );
    }
}
