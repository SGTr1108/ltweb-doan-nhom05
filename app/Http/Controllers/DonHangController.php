<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ThanhToanServiceInterface;
use App\Enums\HinhThucNhanHang;
use App\Enums\PhuongThucThanhToan;
use App\Exceptions\BusinessException;
use App\Models\CauHinhGiaoHang;
use App\Models\DiaChi;
use App\Models\DonHang;
use App\Models\KhuKyTucXa;
use App\Models\User;
use App\Services\DonHangService;
use App\Services\GioHangService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class DonHangController extends Controller
{
    public function __construct(
        private readonly GioHangService $gioHangService,
        private readonly DonHangService $donHangService,
    ) {}

    // PG09: GET /dat-hang
    public function create(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $cart = $this->gioHangService->layThongTinGioHang($user, $request->session());

        if ($cart['items'] === [] || collect($cart['items'])->contains('hop_le', false)) {
            return redirect()->route('gio-hang.index')
                ->with('error', 'Giỏ hàng trống hoặc có dòng không hợp lệ. Hãy kiểm tra số lượng và xóa sản phẩm không còn bán.');
        }

        $diaChis = DiaChi::query()
            ->where('user_id', $user->id)
            ->orderByDesc('la_mac_dinh')
            ->orderByDesc('id')
            ->get();

        $khuKyTucXas = KhuKyTucXa::query()
            ->where('trang_thai', 1)
            ->orderBy('ten_khu')
            ->get();

        $cauHinhGiaoHang = CauHinhGiaoHang::query()->find(1) ?? CauHinhGiaoHang::query()->latest('id')->first();
        $idempotencyKey = (string) Str::uuid();

        return view('dat-hang.create', compact(
            'cart',
            'user',
            'diaChis',
            'khuKyTucXas',
            'cauHinhGiaoHang',
            'idempotencyKey'
        ));
    }

    // POST /dat-hang
    public function store(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'ten_nguoi_nhan' => ['required', 'string', 'max:150'],
            'so_dien_thoai_nhan' => ['required', 'string', 'regex:/^0[0-9]{9,10}$/'],
            'hinh_thuc_nhan_hang' => ['required', Rule::in(HinhThucNhanHang::values())],
            'dia_chi_id' => ['nullable', 'integer', 'required_if:hinh_thuc_nhan_hang,giao_ngoai_ky_tuc_xa'],
            'khu_ky_tuc_xa_id' => ['nullable', 'integer', 'required_if:hinh_thuc_nhan_hang,giao_ky_tuc_xa'],
            'phuong_thuc_thanh_toan' => ['required', Rule::in([
                PhuongThucThanhToan::COD->value,
                ...(\App\Services\SePay::enabled() ? [PhuongThucThanhToan::VIETQR->value] : []),
                ...(config('momo.enabled') ? [PhuongThucThanhToan::MOMO->value] : []),
            ])],
            'ghi_chu_khach_hang' => ['nullable', 'string', 'max:500'],
        ], [
            'ten_nguoi_nhan.required' => 'Vui lòng nhập họ tên người nhận.',
            'so_dien_thoai_nhan.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'so_dien_thoai_nhan.regex' => 'Số điện thoại phải bắt đầu bằng 0 và gồm 10-11 chữ số.',
            'dia_chi_id.required_if' => 'Vui lòng chọn địa chỉ giao hàng.',
            'khu_ky_tuc_xa_id.required_if' => 'Vui lòng chọn khu ký túc xá.',
        ]);

        /** @var User $user */
        $user = $request->user();

        try {
            foreach (['dia_chi_id' => 'giao_ngoai_ky_tuc_xa', 'khu_ky_tuc_xa_id' => 'giao_ky_tuc_xa'] as $field => $method) {
                $validated[$field] = $validated['hinh_thuc_nhan_hang'] === $method ? (int) $validated[$field] : null;
            }
            $validated['ghi_chu_khach_hang'] ??= null;
            if ($request->routeIs('dat-hang.preview')) {
                return view('dat-hang.confirm', $this->donHangService->preview($user, $request->session(), $validated));
            }
            if ($request->filled('confirmation')) {
                $validated['confirmation'] = $request->validate(['confirmation' => ['string']])['confirmation'];
            }
            $order = $this->donHangService->taoDonHang($user, $request->session(), $validated);
        } catch (BusinessException $e) {
            return redirect()->route('dat-hang.create')->withInput($request->except('idempotency_key'))->with('error', $e->getMessage());
        }

        // Sau khi commit DB: nếu chọn MoMo và tổng thanh toán > 0 thì khởi tạo cổng MoMo (IC03)
        if (
            $order->wasRecentlyCreated && $order->phuong_thuc_thanh_toan === PhuongThucThanhToan::MOMO
        ) {
            try {
                $payment = app(ThanhToanServiceInterface::class)->khoiTaoMoMo($order);
                if ($payment->paymentUrl) {
                    return redirect()->away($payment->paymentUrl, 303);
                }
            } catch (HttpExceptionInterface|BusinessException|ConnectionException $e) {
                // The order is durable. A retry must use IC03 with this order code.
            }

            return redirect()->route('don-hang.show', ['ma' => $order->ma_don_hang])->with('error', 'Đơn đã lưu. Kiểm tra trạng thái trước khi thử lại MoMo.');
        }

        return redirect()->route('dat-hang.ket-qua', ['ma' => $order->ma_don_hang])
            ->with('success', 'Đặt hàng thành công!');
    }

    public function payment(Request $request, string $ma): \Illuminate\Http\JsonResponse
    {
        $order = DonHang::where('user_id', $request->user()->id)
            ->where('ma_don_hang', $ma)->where('phuong_thuc_thanh_toan', 'vietqr')->firstOrFail();

        return response()->json([
            'pending' => $order->trang_thai->value === 'cho_xac_nhan'
                && $order->trang_thai_thanh_toan->value === 'chua_thanh_toan',
            'paid' => $order->trang_thai_thanh_toan->value === 'da_thanh_toan',
            'cancelled' => $order->trang_thai->value === 'da_huy',
            'checkout' => \App\Services\SePay::enabled(),
        ])->header('Cache-Control', 'private, no-store');
    }

    // PG10: GET /dat-hang/ket-qua/{ma}
    public function result(Request $request, string $ma): View
    {
        /** @var User $user */
        $user = $request->user();

        $donHang = DonHang::query()
            ->with(['chiTiets', 'donHangMaGiamGias', 'giaoDichThanhToans'])
            ->where('ma_don_hang', $ma)
            ->where('user_id', $user->id)
            ->firstOrFail();

        return view('dat-hang.ket-qua', compact('donHang'));
    }

    // PG12: GET /don-hang
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $trangThai = (string) $request->query('trang_thai', '');

        $donHangs = DonHang::query()
            ->with(['chiTiets'])
            ->where('user_id', $user->id)
            ->when($trangThai !== '', fn ($q) => $q->where('trang_thai', $trangThai))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('don-hang.index', compact('donHangs', 'trangThai'));
    }

    // PG13: GET /don-hang/{ma}
    public function show(Request $request, string $ma): View
    {
        /** @var User $user */
        $user = $request->user();

        $donHang = DonHang::query()
            ->with([
                'chiTiets.sanPham',
                'chiTiets.danhGia',
                'donHangMaGiamGias',
                'lichSuTrangThais',
                'giaoDichThanhToans',
            ])
            ->where('ma_don_hang', $ma)
            ->where('user_id', $user->id)
            ->firstOrFail();

        return view('don-hang.show', compact('donHang'));
    }

    // POST /don-hang/{ma}/huy
    public function cancel(Request $request, string $ma): RedirectResponse
    {
        $validated = $request->validate([
            'ly_do_huy' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'ly_do_huy.required' => 'Vui lòng nhập lý do hủy đơn hàng.',
            'ly_do_huy.min' => 'Lý do hủy cần ít nhất 3 ký tự.',
        ]);

        /** @var User $user */
        $user = $request->user();

        $donHang = DonHang::query()
            ->where('ma_don_hang', $ma)
            ->where('user_id', $user->id)
            ->firstOrFail();

        try {
            $this->donHangService->khachHuyDon($donHang, $user, (string) $validated['ly_do_huy']);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('don-hang.show', ['ma' => $donHang->ma_don_hang])
            ->with('success', 'Đã hủy đơn hàng thành công.');
    }
}
