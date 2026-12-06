<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChiTietDon extends Model
{
    protected $table = 'chi_tiet_don';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'don_gia' => 'integer',
            'so_luong' => 'integer',
            'thanh_tien' => 'integer',
        ];
    }

    public function donHang(): BelongsTo
    {
        return $this->belongsTo(DonHang::class, 'don_hang_id');
    }

    public function sanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'san_pham_id');
    }

    public function danhGia(): HasOne
    {
        return $this->hasOne(DanhGia::class, 'chi_tiet_don_id');
    }

    public function bienDongTonKhos(): HasMany
    {
        return $this->hasMany(
            BienDongTonKho::class,
            'chi_tiet_don_hang_id'
        );
    }
}
