<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LoaiBienDongTonKho;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BienDongTonKho extends Model
{
    protected $table = 'bien_dong_ton_kho';

    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'loai_bien_dong' => LoaiBienDongTonKho::class,
            'so_luong_thay_doi' => 'integer',
            'ton_truoc' => 'integer',
            'ton_sau' => 'integer',
        ];
    }

    public function sanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'san_pham_id');
    }

    public function chiTietDon(): BelongsTo
    {
        return $this->belongsTo(
            ChiTietDon::class,
            'chi_tiet_don_hang_id'
        );
    }

    public function nguoiThucHien(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_thuc_hien_id');
    }
}
