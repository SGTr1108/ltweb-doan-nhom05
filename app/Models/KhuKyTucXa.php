<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KhuKyTucXa extends Model
{
    protected $table = 'khu_ky_tuc_xa';

    protected $fillable = [
        'ma_khu',
        'ten_khu',
        'dia_chi',
        'phi_giao_hang',
        'ghi_chu',
        'trang_thai',
    ];

    protected $attributes = [
        'trang_thai' => 1,
    ];

    protected function casts(): array
    {
        return [
            'phi_giao_hang' => 'integer',
            'trang_thai' => 'boolean',
        ];
    }

    public function donHangs(): HasMany
    {
        return $this->hasMany(DonHang::class, 'khu_ky_tuc_xa_id');
    }

    public function scopeHoatDong(Builder $query): Builder
    {
        return $query->where('trang_thai', true);
    }
}
