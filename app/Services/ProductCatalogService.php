<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SanPham;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductCatalogService
{
    /** @return LengthAwarePaginator<int, SanPham> */
    public function paginate(): LengthAwarePaginator
    {
        return SanPham::hoatDong()
            ->whereHas('danhMuc', fn (Builder $category): Builder => $category->hoatDong())
            ->withAvg('danhGias', 'so_sao')
            ->withCount('danhGias')
            ->latest()
            ->orderByDesc('id')
            ->paginate(12);
    }
}
