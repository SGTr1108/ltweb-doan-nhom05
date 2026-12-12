<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SanPhamServiceInterface;
use App\Models\DanhMuc;
use App\Models\HocPhan;
use App\Models\SanPham;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;
use RuntimeException;

class ProductCatalogService implements SanPhamServiceInterface
{
    private function publicProducts(): Builder
    {
        return SanPham::hoatDong()
            ->whereHas('danhMuc', fn (Builder $category): Builder => $category->hoatDong())
            ->withAvg('danhGias', 'so_sao')
            ->withCount('danhGias');
    }

    public function detail(string $id): SanPham
    {
        return $this->publicProducts()
            ->with(['hocPhans' => fn ($courses) => $courses->hoatDong()->orderBy('ma_hoc_phan')])
            ->findOrFail($id);
    }

    public function laySanPhamLienQuan(SanPham $product, int $limit = 4): Collection
    {
        if ($limit < 1 || ! $product->exists || $product->trang_thai !== 'hoat_dong') {
            return new Collection();
        }

        return $this->publicProducts()
            ->where('danh_muc_id', $product->danh_muc_id)
            ->whereKeyNot($product->getKey())
            ->orderByRaw('CASE WHEN so_luong_ton > 0 THEN 0 ELSE 1 END')
            ->orderBy('id')
            ->limit(min(4, $limit))
            ->get();
    }

    /** @return LengthAwarePaginator<int, SanPham> */
    public function paginate(?string $keyword = null, array $filters = []): LengthAwarePaginator
    {
        $products = $this->publicProducts();

        if (isset($filters['danh_muc'])) {
            $products->where('san_pham.danh_muc_id', $filters['danh_muc']);
        }
        if (isset($filters['hoc_phan_id'])) {
            $products->whereHas('hocPhans', fn (Builder $course): Builder => $course
                ->hoatDong()
                ->whereKey($filters['hoc_phan_id']));
        }
        if (isset($filters['gia_min'])) {
            $products->where('san_pham.gia_ban', '>=', $filters['gia_min']);
        }
        if (isset($filters['gia_max'])) {
            $products->where('san_pham.gia_ban', '<=', $filters['gia_max']);
        }

        if ($keyword !== null && $products->getConnection()->getDriverName() === 'sqlite') {
            // SQLite has no utf8mb4_unicode_ci or REGEXP_REPLACE.
            $fold = static function (string $text): string {
                $text = preg_replace('/\p{M}+/u', '', mb_strtolower($text, 'UTF-8'));

                return preg_replace_callback('/\p{Latin}+/u', static fn (array $match): string =>
                    \Illuminate\Support\Str::ascii($match[0], 'vi') ?: $match[0], $text);
            };
            $products->getConnection()->getPdo()->sqliteCreateFunction('catalog_fold', $fold, 1);
            $products->whereRaw("catalog_fold(san_pham.ten) LIKE ? ESCAPE '!'", [$this->searchPattern($fold($keyword))]);
        } elseif ($keyword !== null) {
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

        if (($filters['sort'] ?? null) === 'old') {
            return $products->oldest()->orderBy('id')->paginate(12);
        }

        return $products->latest()
            ->orderByDesc('id')
            ->paginate(12);
    }

    public function filterOptions(): array
    {
        return [
            'catalogCategories' => DanhMuc::hoatDong()->orderBy('ten')->orderBy('id')->get(['id', 'ten']),
            'catalogCourses' => HocPhan::hoatDong()->orderBy('ma_hoc_phan')->orderBy('id')->get(['ma_hoc_phan', 'ten']),
        ];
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
