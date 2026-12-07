<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ProductSearchRequest;
use App\Services\ProductCatalogService;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class ProductIndexController extends Controller
{
    public function __invoke(ProductSearchRequest $request, ProductCatalogService $catalog): View
    {
        $keyword = $request->validated('q');
        $products = $catalog->paginate($keyword);
        $products->appends(Arr::except($request->query(), ['q']));

        if ($keyword !== null) {
            $products->appends('q', $keyword);
        }

        return view('catalog.index', ['products' => $products, 'searchQuery' => $keyword ?? '']);
    }
}
