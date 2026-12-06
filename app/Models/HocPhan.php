<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class HocPhan extends Model
{
    protected $table = 'hoc_phan';

    protected $fillable = [
        'ma_hoc_phan',
        'ten',
        'mo_ta',
        'trang_thai',
    ];

    protected $attributes = [
        'trang_thai' => 'hoat_dong',
    ];

    public function sanPhams(): BelongsToMany
    {
        return $this->belongsToMany(
            SanPham::class,
            'san_pham_hoc_phan',
            'hoc_phan_id',
            'san_pham_id'
        )->withTimestamps();
    }

    public function scopeHoatDong(Builder $query): Builder
    {
        return $query->where('trang_thai', 'hoat_dong');
    }
}
