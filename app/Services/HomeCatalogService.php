<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DanhMuc;
use App\Models\SanPham;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class HomeCatalogService
{
    /** @return Collection<int, DanhMuc> */
    public function activeCategories(): Collection
    {
        return DanhMuc::hoatDong()
            ->orderBy('ten')
            ->get();
    }

    /** @return Collection<int, SanPham> */
    public function newestProducts(): Collection
    {
        return SanPham::hoatDong()
            ->whereHas('danhMuc', fn (Builder $category): Builder => $category->hoatDong())
            ->latest()
            ->orderByDesc('id')
            ->limit(8)
            ->get();
    }
}
