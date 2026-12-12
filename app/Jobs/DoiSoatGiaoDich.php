<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\ThanhToanService;

final class DoiSoatGiaoDich extends MoMoJob
{
    public function handle(ThanhToanService $service): void
    {
        $service->reconcile($this->id);
    }
}
