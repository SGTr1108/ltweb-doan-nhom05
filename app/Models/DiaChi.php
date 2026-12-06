<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiaChi extends Model
{
    protected $table = 'dia_chi';

    protected $fillable = [
        'ten_nguoi_nhan',
        'so_dien_thoai',
        'dia_chi_chi_tiet',
        'phuong_xa',
        'tinh_thanh',
        'vi_do',
        'kinh_do',
        'la_mac_dinh',
    ];

    protected $hidden = [
        'user_mac_dinh_id',
    ];

    protected $attributes = [
        'la_mac_dinh' => false,
    ];

    protected function casts(): array
    {
        return [
            'vi_do' => 'decimal:7',
            'kinh_do' => 'decimal:7',
            'la_mac_dinh' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function donHangs(): HasMany
    {
        return $this->hasMany(DonHang::class, 'dia_chi_id');
    }
}
