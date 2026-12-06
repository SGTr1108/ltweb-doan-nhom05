<?php

declare(strict_types=1);

namespace App\Enums;

enum TrangThaiSuDungMa: string
{
    case GIU_CHO = 'giu_cho';
    case DA_SU_DUNG = 'da_su_dung';
    case DA_GIAI_PHONG = 'da_giai_phong';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
