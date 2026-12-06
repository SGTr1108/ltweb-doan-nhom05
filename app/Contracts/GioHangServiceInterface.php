<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\MergeResult;
use App\Models\User;
use Illuminate\Contracts\Session\Session;

interface GioHangServiceInterface
{
    // IC01 - Linh -> Tram
    public function hopNhatGioKhach(
        User $user,
        Session $session
    ): MergeResult;
}
