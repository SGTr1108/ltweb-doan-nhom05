<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\HinhThucNhanHang;
use DateTimeImmutable;

final readonly class DeliveryQuote
{
    public function __construct(
        public HinhThucNhanHang $method,
        public int $fee,
        public ?int $distanceMet,
        public ?array $addressSnapshot,
        public ?array $dormSnapshot,
        public ?int $configVersion,
        public ?array $configSnapshot,
        public DateTimeImmutable $expiresAt,
    ) {}

    public function isExpired(DateTimeImmutable $now): bool
    {
        return $now >= $this->expiresAt;
    }
}
