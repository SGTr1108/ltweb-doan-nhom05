<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChiTietGioHang extends Model
{
    protected $table = 'chi_tiet_gio_hang';

    protected $fillable = [
        'san_pham_id',
        'so_luong',
    ];

    protected $attributes = [
        'so_luong' => 1,
    ];

    protected function casts(): array
    {
        return [
            'so_luong' => 'integer',
        ];
    }

    public function gioHang(): BelongsTo
    {
        return $this->belongsTo(GioHang::class, 'gio_hang_id');
    }

    public function sanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'san_pham_id');
    }
}
