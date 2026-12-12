<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\PreserveProductSearchKeyword;
use App\Http\Requests\ProductSearchRequest;
use App\Services\ProductCatalogService;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class ProductIndexController extends Controller
{
    public function __invoke(ProductSearchRequest $request, ProductCatalogService $catalog): View
    {
        $keyword = $request->validated('q');
        $filters = $request->productFilters();
        $sortQuery = array_filter(['sort' => $request->validated('sort')]);
        $filters += $sortQuery;
        $products = $filters === [] ? $catalog->paginate($keyword) : $catalog->paginate($keyword, $filters);
        // Retain scalar passthrough parameters on pagination without applying them as filters.
        $extraQuery = Arr::except($request->query(), ['q', ...PreserveProductSearchKeyword::FILTER_FIELDS]);
        $catalogFilters = $request->filterQuery();
        $products->appends($catalogFilters + $sortQuery + array_filter($extraQuery, 'is_scalar'));

        if ($keyword !== null) {
            $products->appends('q', $keyword);
        }

        return view('catalog.index', [
            'sortQuery' => $sortQuery,
            'products' => $products,
            'searchQuery' => $keyword ?? '',
            'catalogFilters' => $catalogFilters,
        ] + $catalog->filterOptions());
    }
}
