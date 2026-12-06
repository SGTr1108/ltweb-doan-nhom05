<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TrangThaiGiaoDich;
use DateTimeImmutable;

final readonly class VerifiedGatewayResult
{
    public function __construct(
        public int $transactionId,
        public string $requestId,
        public string $gatewayOrderId,
        public TrangThaiGiaoDich $status,
        public int $requestedAmount,
        public ?int $receivedAmount,
        public ?string $gatewayTransactionId,
        public DateTimeImmutable $verifiedAt,
        public string $verificationSource,
    ) {}
}
