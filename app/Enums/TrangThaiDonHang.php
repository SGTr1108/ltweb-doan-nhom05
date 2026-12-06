<?php

declare(strict_types=1);

namespace App\Enums;

enum TrangThaiDonHang: string
{
    case CHO_XAC_NHAN = 'cho_xac_nhan';
    case DANG_CHUAN_BI = 'dang_chuan_bi';
    case SAN_SANG = 'san_sang';
    case DANG_GIAO = 'dang_giao';
    case HOAN_TAT = 'hoan_tat';
    case DA_HUY = 'da_huy';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
