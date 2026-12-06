<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ProductCatalogService;
use Illuminate\View\View;

class ProductIndexController extends Controller
{
    public function __invoke(ProductCatalogService $catalog): View
    {
        return view('catalog.index', ['products' => $catalog->paginate()]);
    }
}
