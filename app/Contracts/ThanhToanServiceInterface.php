<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\PaymentInitResult;
use App\Models\DonHang;

interface ThanhToanServiceInterface
{
    // IC03 - Luy -> Linh
    // Call only after the order transaction commits.
    public function khoiTaoMoMo(
        DonHang $order
    ): PaymentInitResult;
}
