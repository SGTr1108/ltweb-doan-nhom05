<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TrangThaiSuDungMa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuDungMa extends Model
{
    protected $table = 'su_dung_ma';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'trang_thai' => TrangThaiSuDungMa::class,
            'giu_cho_at' => 'datetime',
            'su_dung_at' => 'datetime',
            'giai_phong_at' => 'datetime',
        ];
    }

    public function maGiamGia(): BelongsTo
    {
        return $this->belongsTo(MaGiamGia::class, 'ma_giam_gia_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function donHang(): BelongsTo
    {
        return $this->belongsTo(DonHang::class, 'don_hang_id');
    }
}
