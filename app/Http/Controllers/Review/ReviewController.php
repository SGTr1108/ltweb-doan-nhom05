<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\Catalog\ProductDetailController;
use App\Http\Controllers\Controller;
use App\Models\DanhGia;
use App\Models\SanPham;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function index(SanPham $sanPham): JsonResponse
    {
        abort_if($sanPham->trang_thai !== 'hoat_dong', 404);

        $reviews = DanhGia::with('user:id,name')
            ->where('san_pham_id', $sanPham->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $reviews->items(),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'total' => $reviews->total(),
            ],
        ]);
    }

    public function store(Request $request, SanPham $sanPham): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'so_sao' => ['required', 'integer', 'between:1,5'],
            'noi_dung' => ['nullable', 'string', 'max:1000'],
        ], [
            'so_sao.required' => 'Vui lòng chọn số sao đánh giá.',
            'so_sao.between' => 'Điểm đánh giá phải từ 1 đến 5 sao.',
            'noi_dung.max' => 'Nội dung đánh giá không được vượt quá 1000 ký tự.',
        ]);

        $review = DB::transaction(function () use ($user, $sanPham, $validated) {
            $exists = DanhGia::where('user_id', $user->id)
                ->where('san_pham_id', $sanPham->id)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                abort(409, 'Bạn đã đánh giá sản phẩm này rồi.');
            }

            $helper = new ProductDetailController();
            $orderItem = $helper->findCompletedOrderItem($user->id, $sanPham->id);

            if (!$orderItem) {
                abort(403, 'Chỉ khách hàng đã mua và hoàn tất đơn hàng chứa sản phẩm mới được đánh giá.');
            }

            return DanhGia::create([
                'user_id' => $user->id,
                'san_pham_id' => $sanPham->id,
                'chi_tiet_don_id' => $orderItem->id,
                'so_sao' => $validated['so_sao'],
                'noi_dung' => $validated['noi_dung'] ?? null,
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Gửi đánh giá thành công.',
                'data' => $review->load('user:id,name'),
            ], 201);
        }

        return back()->with('success', 'Cảm ơn bạn đã gửi đánh giá sản phẩm!');
    }

    public function update(Request $request, DanhGia $danhGia): JsonResponse|RedirectResponse
    {
        abort_if((int) $danhGia->user_id !== (int) $request->user()->id, 403);

        $validated = $request->validate([
            'so_sao' => ['required', 'integer', 'between:1,5'],
            'noi_dung' => ['nullable', 'string', 'max:1000'],
        ]);

        $danhGia->update([
            'so_sao' => $validated['so_sao'],
            'noi_dung' => $validated['noi_dung'] ?? null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Cập nhật đánh giá thành công.',
                'data' => $danhGia->fresh('user:id,name'),
            ]);
        }

        return back()->with('success', 'Đã cập nhật đánh giá của bạn.');
    }
}
