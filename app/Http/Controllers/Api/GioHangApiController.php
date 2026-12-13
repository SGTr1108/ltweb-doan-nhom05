<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GioHangService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GioHangApiController extends Controller
{
    public function __construct(
        private readonly GioHangService $gioHangService,
    ) {}

    // API03: GET /api/v1/gio-hang
    public function show(Request $request): Response
    {
        $cart = $this->gioHangService->layThongTinGioHang(
            $request->user(),
            $request->session()
        );

        return ApiResponse::success($cart, 'Lấy thông tin giỏ hàng thành công.');
    }

    // API04: POST /api/v1/gio-hang
    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'san_pham_id' => ['required', 'integer', 'min:1'],
            'so_luong' => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'san_pham_id.required' => 'Vui lòng chọn sản phẩm.',
            'so_luong.required' => 'Vui lòng nhập số lượng.',
            'so_luong.min' => 'Số lượng phải lớn hơn 0.',
        ]);

        $cart = $this->gioHangService->themSanPham(
            $request->user(),
            $request->session(),
            (int) $validated['san_pham_id'],
            (int) $validated['so_luong']
        );

        if ($request->routeIs('cart.*')) {
            return redirect()->route('gio-hang.index')->with('success', 'Đã cập nhật giỏ hàng.');
        }

        return ApiResponse::created($cart, 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    // API05: PATCH /api/v1/gio-hang/{id}
    public function update(Request $request, int $id): Response
    {
        $validated = $request->validate([
            'so_luong' => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'so_luong.required' => 'Vui lòng nhập số lượng.',
            'so_luong.min' => 'Số lượng phải lớn hơn 0.',
        ]);

        $cart = $this->gioHangService->capNhatSoLuong(
            $request->user(),
            $request->session(),
            $id,
            (int) $validated['so_luong']
        );

        if ($request->routeIs('cart.*')) {
            return redirect()->route('gio-hang.index')->with('success', 'Đã cập nhật giỏ hàng.');
        }

        return ApiResponse::success($cart, 'Đã cập nhật số lượng sản phẩm.');
    }

    // API06: DELETE /api/v1/gio-hang/{id}
    public function destroy(Request $request, int $id): Response
    {
        $this->gioHangService->xoaDong(
            $request->user(),
            $request->session(),
            $id
        );

        if ($request->routeIs('cart.*')) {
            return redirect()->route('gio-hang.index')->with('success', 'Đã cập nhật giỏ hàng.');
        }

        return ApiResponse::noContent();
    }

    // API07: POST /api/v1/ma-giam-gia/ap-dung
    public function applyCoupon(Request $request): Response
    {
        $validated = $request->validate([
            'ma' => ['required', 'string', 'max:30'],
        ], [
            'ma.required' => 'Vui lòng nhập mã giảm giá.',
        ]);

        $cart = $this->gioHangService->apDungMaGiamGia(
            $request->user(),
            $request->session(),
            (string) $validated['ma']
        );

        if ($request->routeIs('cart.*')) {
            return redirect()->route('gio-hang.index')->with('success', 'Đã cập nhật giỏ hàng.');
        }

        return ApiResponse::success($cart, 'Đã áp dụng mã giảm giá.');
    }

    // API08: DELETE /api/v1/ma-giam-gia/{id}
    public function removeCoupon(Request $request, int $id): Response
    {
        $this->gioHangService->boMaGiamGia(
            $request->user(),
            $request->session(),
            $id
        );

        if ($request->routeIs('cart.*')) {
            return redirect()->route('gio-hang.index')->with('success', 'Đã cập nhật giỏ hàng.');
        }

        return ApiResponse::noContent();
    }
}
