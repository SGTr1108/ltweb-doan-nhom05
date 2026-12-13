<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ThanhToanServiceInterface;
use App\Enums\TrangThaiThanhToan as Payment;
use App\Models\DonHang;
use App\Services\ThanhToanService;
use App\Support\ApiResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class MoMoController extends Controller
{
    public function create(Request $request, ThanhToanServiceInterface $payments): Response
    {
        abort_unless(config('momo.enabled'), 403);

        $data = $request->validate(['ma_don_hang' => ['required', 'string', 'max:32']]);
        $order = DonHang::cuaUser($request->user()->id)->where('ma_don_hang', $data['ma_don_hang'])->firstOrFail();
        $result = $payments->khoiTaoMoMo($order);
        if ($request->expectsJson()) {
            return ApiResponse::success($result, 'OK')->header('Cache-Control', 'private, no-store');
        }

        return $result->paymentUrl
            ? redirect()->away($result->paymentUrl, 303)
            : redirect()->route('momo.result', ['ma_don_hang' => $order->ma_don_hang], 303);
    }

    public function ipn(Request $request, ThanhToanService $payments): Response
    {
        // Read the JSON body before normalization. Never merge browser query parameters.
        if (! $request->isJson() || strlen($request->getContent()) > 65536) {
            return response('', 400);
        }
        $body = json_decode($request->getContent(), true, 16);
        if (! is_array($body)) {
            return response('', 400);
        }
        try {
            return response('', $payments->notify($body));
        } catch (UniqueConstraintViolationException) {
            // Concurrent reuse of a gateway reference on another order.
            return response('', 409);
        }
    }

    private function customerId(Request $request): ?int
    {
        $user = $request->user();

        return $user?->dangHoatDong() && $user->laCustomer() ? $user->id : null;
    }

    public function redirectResult(Request $request): Response
    {
        $owner = $this->customerId($request);
        $id = $request->query('orderId');
        $params = [];
        if ($owner && is_string($id) && filled($id) && strlen($id) <= 64) {
            $order = DonHang::cuaUser($owner)->where('phuong_thuc_thanh_toan', 'momo')
                ->whereHas('giaoDichThanhToans', fn ($query) => $query->where('ma_don_cong_thanh_toan', $id))
                ->firstOrFail();
            $params['ma_don_hang'] = $order->ma_don_hang;
        }

        return redirect()->route('momo.result', $params)->header('Referrer-Policy', 'no-referrer');
    }

    public function result(Request $request): Response
    {
        $owner = $this->customerId($request);
        $code = $request->query('ma_don_hang');
        $order = null;
        $state = 'unknown';
        if ($owner && is_string($code) && filled($code)) {
            $order = DonHang::cuaUser($owner)->where('ma_don_hang', $code)
                ->where('phuong_thuc_thanh_toan', 'momo')->firstOrFail();
            $state = match ($order->trang_thai_thanh_toan) {
                Payment::DA_THANH_TOAN => $order->giao_dich_duoc_chap_nhan_id ? 'paid' : 'pending',
                Payment::THAT_BAI => 'failed',
                Payment::CHO_HOAN_TIEN => 'refunding',
                Payment::DA_HOAN_TIEN => 'refunded',
                default => $order->trang_thai->value === 'da_huy' ? 'cancelled' : 'pending',
            };
        }

        return response()->view('payment.result', compact('order', 'state'))
            ->header('Cache-Control', 'private, no-store');
    }
}
