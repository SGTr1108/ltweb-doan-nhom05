<?php

namespace App\Http\Controllers\Review;

use App\Contracts\DonHangServiceInterface;
use App\Http\Controllers\Controller;
use App\Models\DanhGia;
use App\Models\SanPham;
use App\Support\ApiResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    private function checkVisible(SanPham $product): void
    {
        abort_unless($product->trang_thai === 'hoat_dong' && $product->danhMuc()->hoatDong()->exists(), 404);
    }

    private function publicFields(DanhGia $review): array
    {
        return $review->only(['id', 'so_sao', 'noi_dung', 'created_at']) + [
            'user' => ['name' => $review->user?->name],
        ];
    }

    public function index(Request $request, SanPham $sanPham): JsonResponse
    {
        $this->checkVisible($sanPham);
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);
        $page = $sanPham->danhGias()->with('user:id,name')->latest()->latest('id')->paginate(10);

        return ApiResponse::success(
            $page->getCollection()->map(fn ($review) => $this->publicFields($review)),
            links: ['next' => $page->nextPageUrl(), 'prev' => $page->previousPageUrl()],
            meta: ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(), 'total' => $page->total()]
        );
    }

    private function fields(Request $request): array|RedirectResponse
    {
        $validator = validator($request->all(), [
            'so_sao' => ['required', 'integer', 'between:1,5'],
            'noi_dung' => ['nullable', 'string', 'max:1000'],
        ]);
        if (! $request->expectsJson() && $validator->fails()) {
            return back()->withErrors($validator)->withInput($request->only('so_sao', 'noi_dung'));
        }

        return $validator->validate();
    }

    public function store(Request $request, SanPham $sanPham): JsonResponse|RedirectResponse
    {
        $data = $this->fields($request);
        if ($data instanceof RedirectResponse) {
            return $data;
        }
        $user = $request->user();
        try {
            $review = DB::transaction(function () use ($user, $sanPham, $data) {
                $product = SanPham::lockForUpdate()->findOrFail($sanPham->id);
                $this->checkVisible($product);
                abort_if($product->danhGias()->where('user_id', $user->id)->exists(), 409);
                abort_unless(app()->bound(DonHangServiceInterface::class), 403);
                $item = app(DonHangServiceInterface::class)->timChiTietDonDaHoanTat($user, $product);
                abort_unless($item, 403);

                $review = new DanhGia($data);
                $review->user()->associate($user);
                $review->sanPham()->associate($product);
                $review->chiTietDon()->associate($item);
                $review->save();

                return $review;
            });
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Đánh giá đã tồn tại.');
        }

        return $this->respond($request, $review, 201);
    }

    public function update(Request $request, DanhGia $danhGia): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $danhGia);
        $data = $this->fields($request);
        if ($data instanceof RedirectResponse) {
            return $data;
        }
        $review = DB::transaction(function () use ($danhGia, $data) {
            $review = DanhGia::lockForUpdate()->findOrFail($danhGia->id);
            Gate::authorize('update', $review);
            $this->checkVisible($review->sanPham);
            $evidence = $review->chiTietDon;
            abort_unless($evidence && $evidence->san_pham_id == $review->san_pham_id &&
                $evidence->donHang()->where('user_id', $review->user_id)->where('trang_thai', 'hoan_tat')->exists(), 403);
            $review->update($data);

            return $review;
        });

        return $this->respond($request, $review, 200);
    }

    private function respond(Request $request, DanhGia $review, int $status): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return back()->with('success', 'Đã lưu đánh giá.');
        }
        $stats = $review->sanPham()->withAvg('danhGias', 'so_sao')->withCount('danhGias')->firstOrFail();

        return ApiResponse::success($this->publicFields($review), 'Đã lưu đánh giá.', $status,
            meta: ['rating' => (float) $stats->danh_gias_avg_so_sao, 'count' => $stats->danh_gias_count]);
    }
}
