<?php

namespace App\Http\Controllers\Catalog;

use App\Contracts\DonHangServiceInterface;
use App\Contracts\SanPhamServiceInterface;
use App\Http\Controllers\Controller;
use App\Models\DanhGia;
use App\Services\ProductCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductDetailController extends Controller
{
    public function __construct(private SanPhamServiceInterface $related) {}

    public function show(Request $request, string $slug, ProductCatalogService $catalog): View
    {
        $product = $catalog->publicProducts()
            ->with(['danhMuc', 'hocPhans' => fn ($query) => $query->hoatDong()])
            ->where('slug', $slug)->firstOrFail();
        $relatedProducts = $this->related->laySanPhamLienQuan($product);

        $reviews = DanhGia::with('user:id,name')
            ->where('san_pham_id', $product->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $userReview = null;
        $canReview = false;

        if ($request->user()?->laCustomer() && $request->user()->dangHoatDong()) {
            $userReview = DanhGia::where('user_id', $request->user()->id)
                ->where('san_pham_id', $product->id)
                ->first();

            if (! $userReview && app()->bound(DonHangServiceInterface::class)) {
                $canReview = app(DonHangServiceInterface::class)->timChiTietDonDaHoanTat($request->user(), $product) !== null;
            }
        }

        return view('products.show', compact(
            'product',
            'relatedProducts',
            'reviews',
            'userReview',
            'canReview'
        ));
    }
}
