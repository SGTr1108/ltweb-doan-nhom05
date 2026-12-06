<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\BienDongTonKho;
use App\Models\SanPham;
use App\Models\User;

interface TonKhoServiceInterface
{
    // IC06 - Linh -> Sang
    public function dieuChinh(
        SanPham $product,
        int $delta,
        string $reason,
        User $actor,
        string $businessKey
    ): BienDongTonKho;
}
