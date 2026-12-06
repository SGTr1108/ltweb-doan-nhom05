<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TrangThaiDonHang;

final readonly class ExpiryResult
{
    public function __construct(
        public int $orderId,
        public TrangThaiDonHang $status,
        public bool $cancelled,
        public bool $reconciliationRequired,
        public bool $replayed = false,
        public ?string $reason = null,
    ) {}
}
