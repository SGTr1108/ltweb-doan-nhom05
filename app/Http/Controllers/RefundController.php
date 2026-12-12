<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\GiaoDichThanhToan;
use App\Services\HoanTienService;
use App\Services\RefundOperation;
use App\Support\ApiResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class RefundController extends Controller
{
    private function receipt(string $id): GiaoDichThanhToan
    {
        abort_unless(filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), 404);

        return GiaoDichThanhToan::findOrFail($id);
    }

    public function issue(Request $request, string $id): JsonResponse
    {
        $receipt = $this->receipt($id);

        return ApiResponse::success(RefundOperation::issue($receipt->id, $request->user()->id))
            ->header('Cache-Control', 'private, no-store');
    }

    public function __invoke(Request $request, string $id, HoanTienService $refunds): JsonResponse
    {
        $body = $request->isJson() ? $request->json() : $request->request;
        $input = Validator::make($body->all(), [
            'so_tien' => ['required', 'integer', 'between:1000,50000000', 'regex:/\A[1-9][0-9]*\z/'],
            'ly_do' => ['required', 'string', 'max:500'],
            'refund_operation_id' => ['required', 'string', 'max:2048'],
        ])->validate();
        $receipt = $this->receipt($id);
        try {
            $refund = $refunds->confirm(
                $receipt,
                $input['refund_operation_id'],
                (int) $input['so_tien'],
                $input['ly_do'],
                $request->user()
            );
        } catch (UniqueConstraintViolationException) {
            return ApiResponse::error('Khóa hoàn tiền đã được sử dụng.', 'REFUND_CONFLICT', 409);
        }

        return ApiResponse::success(
            $refund->only(['id', 'ma_hoan_tien', 'so_tien_yeu_cau', 'trang_thai']),
            'Yêu cầu hoàn tiền đã được ghi nhận.',
            $refund->wasRecentlyCreated ? 201 : 200
        );
    }
}
