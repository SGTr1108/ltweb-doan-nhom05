<?php

declare(strict_types=1);

namespace App\Enums;

enum VaiTro: string
{
    case CUSTOMER = 'customer';
    case ADMIN = 'admin';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
