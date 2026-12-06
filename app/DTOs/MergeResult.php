<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class MergeResult
{
    public function __construct(
        public ?int $cartId,
        public array $changedLines,
        public array $warnings,
        public bool $replayed = false,
    ) {}
}
