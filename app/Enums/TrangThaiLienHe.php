<?php

declare(strict_types=1);

namespace App\Enums;

enum TrangThaiLienHe: string
{
    case MOI = 'moi';
    case DANG_XU_LY = 'dang_xu_ly';
    case DA_XU_LY = 'da_xu_ly';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
