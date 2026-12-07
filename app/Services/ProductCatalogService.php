<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SanPham;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;
use RuntimeException;

class ProductCatalogService
{
    /** @return LengthAwarePaginator<int, SanPham> */
    public function paginate(?string $keyword = null): LengthAwarePaginator
    {
        $products = SanPham::hoatDong()
            ->whereHas('danhMuc', fn (Builder $category): Builder => $category->hoatDong())
            ->withAvg('danhGias', 'so_sao')
            ->withCount('danhGias');

        if ($keyword !== null) {
            $products->whereRaw(<<<'SQL'
                REPLACE(
                    REPLACE(
                        REGEXP_REPLACE(
                            san_pham.ten COLLATE utf8mb4_unicode_ci,
                            CONVERT(0x5C707B4D7D USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                            ''
                        ),
                        'Đ', 'D'
                    ),
                    'đ', 'd'
                ) COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'
                SQL, [$this->searchPattern($keyword)]);
        }

        return $products->latest()
            ->orderByDesc('id')
            ->paginate(12);
    }

    private function searchPattern(string $keyword): string
    {
        $folded = preg_replace('/\p{M}+/u', '', $keyword);
        if ($folded === null) {
            throw new RuntimeException('Could not process the product search keyword.');
        }
        if (trim($folded, ' ') === '') {
            throw new InvalidArgumentException('The product search keyword must contain searchable text.');
        }

        return '%'.strtr($folded, ['Đ' => 'D', 'đ' => 'd', '!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }
}
