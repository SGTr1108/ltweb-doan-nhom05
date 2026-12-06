<?php

declare(strict_types=1);

namespace App\Enums;

enum HinhThucNhanHang: string
{
    case NHAN_TAI_CUA_HANG = 'nhan_tai_cua_hang';
    case GIAO_KY_TUC_XA = 'giao_ky_tuc_xa';
    case GIAO_NGOAI_KY_TUC_XA = 'giao_ngoai_ky_tuc_xa';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
