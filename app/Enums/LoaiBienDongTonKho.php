<?php

declare(strict_types=1);

namespace App\Enums;

enum LoaiBienDongTonKho: string
{
    case KHOI_TAO = 'khoi_tao';
    case BAN_HANG = 'ban_hang';
    case HOAN_TON = 'hoan_ton';
    case DIEU_CHINH = 'dieu_chinh';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
