<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TrangThaiGiaoDich;

final readonly class PaymentInitResult
{
    public function __construct(
        public int $transactionId,
        public TrangThaiGiaoDich $status,
        public ?string $paymentUrl = null,
        public bool $retryable = false,
        public ?string $errorCode = null,
    ) {}
}
