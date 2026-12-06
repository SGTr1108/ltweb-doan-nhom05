<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TrangThaiDonHang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LichSuTrangThaiDon extends Model
{
    protected $table = 'lich_su_trang_thai_don';

    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'trang_thai_cu' => TrangThaiDonHang::class,
            'trang_thai_moi' => TrangThaiDonHang::class,
        ];
    }

    public function donHang(): BelongsTo
    {
        return $this->belongsTo(DonHang::class, 'don_hang_id');
    }

    public function nguoiThucHien(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_thuc_hien_id');
    }
}
