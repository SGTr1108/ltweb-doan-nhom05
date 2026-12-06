<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\DeliveryQuote;
use App\Enums\HinhThucNhanHang;
use App\Models\User;

interface GiaoHangServiceInterface
{
    // IC02 - Tram -> Linh
    public function tinhPhi(
        User $user,
        HinhThucNhanHang $method,
        ?int $addressId,
        ?int $dormId
    ): DeliveryQuote;
}
