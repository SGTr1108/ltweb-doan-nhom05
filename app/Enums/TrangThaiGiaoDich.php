<?php

declare(strict_types=1);

namespace App\Enums;

enum TrangThaiGiaoDich: string
{
    case KHOI_TAO = 'khoi_tao';
    case DANG_XU_LY = 'dang_xu_ly';
    case THANH_CONG = 'thanh_cong';
    case THAT_BAI = 'that_bai';
    case HET_HAN = 'het_han';
    case CAN_DOI_SOAT = 'can_doi_soat';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
