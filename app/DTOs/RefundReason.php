<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class RefundReason
{
    public function __construct(
        public string $type,
        public string $description,
    ) {}
}
