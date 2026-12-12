<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\HoanTienService;

final class XuLyHoanTien extends MoMoJob
{
    public function handle(HoanTienService $service): void
    {
        $service->process($this->id);
    }
}
