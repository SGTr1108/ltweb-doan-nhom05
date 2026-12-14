<?php

declare(strict_types=1);

namespace App\Enums;

enum PhuongThucThanhToan: string
{
    case VIETQR = 'vietqr';
    case COD = 'cod';
    case MOMO = 'momo';
    case KHONG_CAN_THANH_TOAN = 'khong_can_thanh_toan';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
