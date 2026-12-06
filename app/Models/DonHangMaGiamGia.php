<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LoaiGiamGia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonHangMaGiamGia extends Model
{
    protected $table = 'don_hang_ma_giam_gia';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'loai_giam_gia' => LoaiGiamGia::class,
            'gia_tri_snapshot' => 'integer',
            'don_toi_thieu_snapshot' => 'integer',
            'giam_toi_da_snapshot' => 'integer',
            'co_so_tinh_giam' => 'integer',
            'so_tien_giam' => 'integer',
        ];
    }

    public function donHang(): BelongsTo
    {
        return $this->belongsTo(DonHang::class, 'don_hang_id');
    }

    public function maGiamGia(): BelongsTo
    {
        return $this->belongsTo(MaGiamGia::class, 'ma_giam_gia_id');
    }
}
