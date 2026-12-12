<?php

namespace App\Http\Controllers\Api;

use App\Contracts\GiaoHangServiceInterface;
use App\Enums\HinhThucNhanHang;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeliveryController extends Controller
{
    public function quote(Request $request, GiaoHangServiceInterface $service): JsonResponse
    {
        $data = $request->validate([
            'hinh_thuc_nhan_hang' => ['required', 'string', Rule::enum(HinhThucNhanHang::class)],
            'dia_chi_id' => ['required_if:hinh_thuc_nhan_hang,giao_ngoai_ky_tuc_xa', 'nullable', 'integer', 'min:1'],
            'khu_ky_tuc_xa_id' => ['required_if:hinh_thuc_nhan_hang,giao_ky_tuc_xa', 'nullable', 'integer', 'min:1'],
        ]);
        $method = HinhThucNhanHang::from($data['hinh_thuc_nhan_hang']);
        $quote = $service->tinhPhi($request->user(), $method, $data['dia_chi_id'] ?? null, $data['khu_ky_tuc_xa_id'] ?? null);
        $address = $quote->addressSnapshot;

        return ApiResponse::success([
            'hinh_thuc_nhan_hang' => $method->value,
            'phi_giao_hang' => $quote->fee,
            'khoang_cach_met' => $quote->distanceMet,
            'dia_chi_id' => $address['id'] ?? null,
            'khu_ky_tuc_xa_id' => $quote->dormSnapshot['id'] ?? null,
            'ten_khu_ky_tuc_xa' => $quote->dormSnapshot['ten_khu'] ?? null,
            'dia_chi_snapshot' => $address
                ? implode(', ', [$address['dia_chi_chi_tiet'], $address['phuong_xa'], $address['tinh_thanh']])
                : ($quote->dormSnapshot['dia_chi'] ?? $quote->configSnapshot['dia_chi_cua_hang'] ?? 'Nhận tại quầy'),
            'phien_ban_cau_hinh' => $quote->configVersion,
            'het_han_luc' => $quote->expiresAt->format(DATE_ATOM),
        ]);
    }
}
