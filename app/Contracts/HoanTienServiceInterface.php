<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\RefundReason;
use App\Models\GiaoDichThanhToan;
use App\Models\HoanTien;
use App\Models\User;

interface HoanTienServiceInterface
{
    // IC04 - Luy -> Linh
    // Persist request inside caller transaction.
    // External gateway calls must occur after commit.
    public function taoYeuCau(
        GiaoDichThanhToan $transaction,
        RefundReason $reason,
        int $amount,
        string $businessKey,
        ?User $actor
    ): HoanTien;
}
