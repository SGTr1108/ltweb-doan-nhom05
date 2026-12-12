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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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

        if ($cart['items'] === []) {
            return redirect()->route('gio-hang.index')
                ->with('error', 'Giỏ hàng của bạn đang trống, vui lòng chọn sản phẩm trước khi đặt hàng.');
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
    public function store(Request $request): RedirectResponse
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
                PhuongThucThanhToan::MOMO->value,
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
            $order = $this->donHangService->taoDonHang($user, $request->session(), $validated);
        } catch (BusinessException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // Sau khi commit DB: nếu chọn MoMo và tổng thanh toán > 0 thì khởi tạo cổng MoMo (IC03)
        if (
            $order->phuong_thuc_thanh_toan === PhuongThucThanhToan::MOMO
            && (int) $order->tong_thanh_toan > 0
            && app()->bound(ThanhToanServiceInterface::class)
        ) {
            $paymentResult = app(ThanhToanServiceInterface::class)->khoiTaoMoMo($order);
            if ($paymentResult->paymentUrl) {
                return redirect()->away($paymentResult->paymentUrl);
            }
        }

        return redirect()->route('dat-hang.ket-qua', ['ma' => $order->ma_don_hang])
            ->with('success', 'Đặt hàng thành công!');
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