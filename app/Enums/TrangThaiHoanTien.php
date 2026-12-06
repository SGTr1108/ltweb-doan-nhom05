<?php

declare(strict_types=1);

namespace App\Enums;

enum TrangThaiHoanTien: string
{
    case CHO_XU_LY = 'cho_xu_ly';
    case DANG_XU_LY = 'dang_xu_ly';
    case CAN_DOI_SOAT = 'can_doi_soat';
    case THANH_CONG = 'thanh_cong';
    case THAT_BAI = 'that_bai';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
