<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\SanPham;
use Illuminate\Database\Eloquent\Collection;

interface SanPhamServiceInterface
{
    // IC08 - Luy -> Tram
    public function laySanPhamLienQuan(
        SanPham $product,
        int $limit = 4
    ): Collection;
}
