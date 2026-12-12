<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DeliveryQuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function quote(Request $request, DeliveryQuoteService $service): JsonResponse
    {
        $validated = $request->validate([
            'hinh_thuc_nhan_hang' => ['required', 'string', 'in:nhan_tai_cua_hang,giao_ky_tuc_xa,giao_ngoai_ky_tuc_xa'],
            'dia_chi_id' => ['nullable', 'integer'],
            'khu_ky_tuc_xa_id' => ['nullable', 'integer'],
        ]);

        $quote = $service->calculate(
            $request->user(),
            $validated['hinh_thuc_nhan_hang'],
            $validated['dia_chi_id'] ?? null,
            $validated['khu_ky_tuc_xa_id'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => $quote,
        ]);
    }
}
