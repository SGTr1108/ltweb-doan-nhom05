<?php

declare(strict_types=1);

namespace App\Enums;

enum TrangThaiThanhToan: string
{
    case CHUA_THANH_TOAN = 'chua_thanh_toan';
    case DANG_XU_LY = 'dang_xu_ly';
    case DA_THANH_TOAN = 'da_thanh_toan';
    case THAT_BAI = 'that_bai';
    case CHO_HOAN_TIEN = 'cho_hoan_tien';
    case DA_HOAN_TIEN = 'da_hoan_tien';
    case KHONG_CAN_THANH_TOAN = 'khong_can_thanh_toan';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
