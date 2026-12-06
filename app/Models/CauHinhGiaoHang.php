<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CauHinhGiaoHang extends Model
{
    protected $table = 'cau_hinh_giao_hang';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'ten_cua_hang',
        'dia_chi_cua_hang',
        'vi_do_cua_hang',
        'kinh_do_cua_hang',
        'phi_co_ban',
        'don_gia_moi_km',
        'phi_toi_thieu',
        'khoang_cach_toi_da_met',
        'bat_giao_hang_ngoai',
    ];

    protected $attributes = [
        'id' => 1,
        'phi_co_ban' => 5000,
        'don_gia_moi_km' => 3000,
        'phi_toi_thieu' => 10000,
        'khoang_cach_toi_da_met' => 10000,
        'bat_giao_hang_ngoai' => false,
        'phien_ban' => 1,
    ];

    protected function casts(): array
    {
        return [
            'vi_do_cua_hang' => 'decimal:7',
            'kinh_do_cua_hang' => 'decimal:7',
            'phi_co_ban' => 'integer',
            'don_gia_moi_km' => 'integer',
            'phi_toi_thieu' => 'integer',
            'khoang_cach_toi_da_met' => 'integer',
            'bat_giao_hang_ngoai' => 'boolean',
            'phien_ban' => 'integer',
        ];
    }

    public static function hienTai(): self
    {
        return static::query()->findOrFail(1);
    }
}
