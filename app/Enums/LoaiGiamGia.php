<?php

declare(strict_types=1);

namespace App\Enums;

enum LoaiGiamGia: string
{
    case PHAN_TRAM = 'phan_tram';
    case CO_DINH = 'co_dinh';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
