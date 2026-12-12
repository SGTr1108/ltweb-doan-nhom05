<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\ChiTietDon;
use App\Models\DanhGia;
use App\Models\SanPham;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductDetailController extends Controller
{
    public function index(Request $request): View
    {
        $products = SanPham::with('danhMuc')
            ->withAvg('danhGias', 'so_sao')
            ->withCount('danhGias')
            ->where('trang_thai', 'hoat_dong')
            ->orderByDesc('id')
            ->paginate(12);

        return view('products.index', compact('products'));
    }

    public function show(Request $request, string $slug): View
    {
        $product = SanPham::with(['danhMuc', 'hocPhans'])
            ->withAvg('danhGias', 'so_sao')
            ->withCount('danhGias')
            ->where('slug', $slug)
            ->where('trang_thai', 'hoat_dong')
            ->firstOrFail();

        // IC08: Tối đa 4 sản phẩm liên quan cùng danh mục active, ưu tiên còn tồn
        $relatedProducts = SanPham::where('danh_muc_id', $product->danh_muc_id)
            ->where('id', '!=', $product->id)
            ->where('trang_thai', 'hoat_dong')
            ->whereHas('danhMuc', fn ($q) => $q->where('trang_thai', 'hoat_dong'))
            ->withAvg('danhGias', 'so_sao')
            ->withCount('danhGias')
            ->orderByRaw('CASE WHEN so_luong_ton > 0 THEN 0 ELSE 1 END')
            ->orderBy('id')
            ->limit(4)
            ->get();

        $reviews = DanhGia::with('user:id,name')
            ->where('san_pham_id', $product->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $userReview = null;
        $canReview = false;

        if ($request->user()) {
            $userReview = DanhGia::where('user_id', $request->user()->id)
                ->where('san_pham_id', $product->id)
                ->first();

            if (!$userReview) {
                $canReview = $this->findCompletedOrderItem($request->user()->id, $product->id) !== null;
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

    /**
     * IC07: Tìm chi tiết đơn đã hoàn tất của user cho sản phẩm chưa có đánh giá.
     */
    public function findCompletedOrderItem(int $userId, int $productId): ?ChiTietDon
    {
        return ChiTietDon::where('san_pham_id', $productId)
            ->whereHas('donHang', function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->where('trang_thai', 'hoan_tat');
            })
            ->whereDoesntHave('danhGia')
            ->orderBy('id')
            ->first();
    }
}