<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

abstract class MoMoJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $uniqueFor = 600;
    public int $timeout = 45;
    public int $tries = 3;
    public array $backoff = [60, 180];

    public function __construct(public readonly int $id) {}

    public function uniqueId(): string
    {
        return (string) $this->id;
    }
}
