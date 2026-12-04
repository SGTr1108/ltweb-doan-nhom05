<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReviewController extends Controller
{
    // FR17, FR18, FR19, FR22: Xem chi tiết sản phẩm, SP cùng danh mục và đánh giá
    public function show(int $id): View
    {
        $product = Product::with(['category', 'course'])->findOrFail($id);

        // FR18: Sản phẩm cùng danh mục (loại trừ sản phẩm hiện tại)
        $relatedProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(4)
            ->get();

        // FR19: Danh sách đánh giá mới nhất
        $reviews = $product->reviews()
            ->with('user')
            ->latest()
            ->paginate(5);

        // FR22: Điểm đánh giá trung bình và tổng lượt đánh giá
        $averageRating = $product->averageRating();
        $totalReviews = $product->reviews()->count();

        // Kiểm tra điều kiện được phép đánh giá của user hiện tại
        $canReview = false;
        $hasReviewed = false;

        if (Auth::check()) {
            $userId = Auth::id();
            $hasReviewed = Review::where('user_id', $userId)
                ->where('product_id', $product->id)
                ->exists();

            if (! $hasReviewed) {
                $canReview = $this->hasCompletedOrder($userId, $product->id);
            }
        }

        return view('products.show', compact(
            'product',
            'relatedProducts',
            'reviews',
            'averageRating',
            'totalReviews',
            'canReview',
            'hasReviewed'
        ));
    }

    // FR20, FR21, FR92, FR96: Gửi đánh giá (hỗ trợ cả Form thường và Fetch JSON)
    public function store(ReviewRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $product = Product::findOrFail($id);
        $user = $request->user();

        // 1. Kiểm tra đã đánh giá trước đó chưa (tránh trùng lặp)
        $alreadyReviewed = Review::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->exists();

        if ($alreadyReviewed) {
            return $this->errorResponse($request, 'Bạn đã đánh giá sản phẩm này trước đó.', 409);
        }

        // 2. Kiểm tra khách hàng đã mua và đơn hàng đã hoàn tất chưa (FR21)
        if (! $this->hasCompletedOrder($user->id, $product->id)) {
            return $this->errorResponse(
                $request,
                'Bạn chỉ có thể đánh giá khi đã mua sản phẩm này và đơn hàng đã hoàn tất.',
                403
            );
        }

        // 3. Lưu đánh giá
        $review = Review::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => $request->validated('rating'),
            'comment' => $request->validated('comment'),
        ]);

        // Tính lại điểm trung bình mới nhất (FR22)
        $averageRating = $product->averageRating();
        $totalReviews = $product->reviews()->count();

        // Trả về JSON nếu gọi qua Fetch API / REST API (FR92, FR96)
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Cảm ơn bạn đã gửi đánh giá sản phẩm.',
                'review' => [
                    'id' => $review->id,
                    'user_name' => $user->name,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'created_at' => $review->created_at->format('d/m/Y H:i'),
                ],
                'average_rating' => $averageRating,
                'total_reviews' => $totalReviews,
            ], 201);
        }

        return back()->with('success', 'Gửi đánh giá sản phẩm thành công.');
    }

    // Hàm hỗ trợ kiểm tra đơn hàng đã hoàn tất (FR21)
    private function hasCompletedOrder(int $userId, int $productId): bool
    {
        return Order::where('user_id', $userId)
            ->where('status', 'completed') // Trạng thái "Hoàn tất"
            ->whereHas('items', function ($query) use ($productId) {
                $query->where('product_id', $productId);
            })
            ->exists();
    }

    private function errorResponse(ReviewRequest $request, string $message, int $status): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->withErrors(['review' => $message]);
    }
}
