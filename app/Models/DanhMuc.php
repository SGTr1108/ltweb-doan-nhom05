<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DanhMuc extends Model
{
    protected $table = 'danh_muc';

    protected $fillable = [
        'ten',
        'slug',
        'mo_ta',
        'trang_thai',
    ];

    protected $attributes = [
        'trang_thai' => 'hoat_dong',
    ];

    public function sanPhams(): HasMany
    {
        return $this->hasMany(SanPham::class, 'danh_muc_id');
    }

    public function scopeHoatDong(Builder $query): Builder
    {
        return $query->where('trang_thai', 'hoat_dong');
    }
}
