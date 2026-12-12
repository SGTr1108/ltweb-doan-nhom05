<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ProductSearchRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductCatalogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ProductApiController extends Controller
{
    public function index(ProductSearchRequest $request, ProductCatalogService $catalog): JsonResponse
    {
        $keyword = $request->validated('q');
        $sort = $request->validated('sort');
        $page = $catalog->paginate($keyword, $request->productFilters() + ['sort' => $sort])
            ->appends($request->filterQuery() + ['q' => $keyword, 'sort' => $sort]);

        return ApiResponse::success(ProductResource::collection($page->getCollection()), 'OK', links: [
            'first' => $page->url(1),
            'last' => $page->url($page->lastPage()),
            'prev' => $page->previousPageUrl(),
            'next' => $page->nextPageUrl(),
        ], meta: [
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
        ]);
    }

    public function show(string $id, ProductCatalogService $catalog): JsonResponse
    {
        abort_unless(filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), 404);
        $product = $catalog->detail($id);
        $data = ProductResource::make($product)->resolve();
        $data['lien_quan'] = ProductResource::collection($catalog->laySanPhamLienQuan($product));

        return ApiResponse::success($data, 'OK');
    }
}
