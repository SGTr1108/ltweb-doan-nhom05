<?php

namespace App\Policies;

use App\Models\DiaChi;
use App\Models\User;

class DiaChiPolicy
{
    public function update(User $user, DiaChi $diaChi): bool
    {
        return (int) $user->id === (int) $diaChi->user_id;
    }

    public function delete(User $user, DiaChi $diaChi): bool
    {
        return (int) $user->id === (int) $diaChi->user_id;
    }
}
