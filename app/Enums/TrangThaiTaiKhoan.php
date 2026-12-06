<?php

declare(strict_types=1);

namespace App\Enums;

enum TrangThaiTaiKhoan: string
{
    case HOAT_DONG = 'hoat_dong';
    case VO_HIEU_HOA = 'vo_hieu_hoa';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
