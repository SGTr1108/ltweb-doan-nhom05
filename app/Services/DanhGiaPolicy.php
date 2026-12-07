<?php

namespace App\Policies;

use App\Models\DanhGia;
use App\Models\User;

class DanhGiaPolicy
{
    public function update(User $user, DanhGia $danhGia): bool
    {
        return (int) $user->id === (int) $danhGia->user_id;
    }
}
