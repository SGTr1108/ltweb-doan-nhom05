<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DanhGia extends Model
{
    protected $table = 'danh_gia';

    protected $fillable = [
        'so_sao',
        'noi_dung',
    ];

    protected function casts(): array
    {
        return [
            'so_sao' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'san_pham_id');
    }

    public function chiTietDon(): BelongsTo
    {
        return $this->belongsTo(
            ChiTietDon::class,
            'chi_tiet_don_id'
        );
    }
}
