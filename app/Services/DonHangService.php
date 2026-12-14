<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\DonHangServiceInterface;
use App\Contracts\GiaoHangServiceInterface;
use App\Contracts\HoanTienServiceInterface;
use App\DTOs\DeliveryQuote;
use App\DTOs\ExpiryResult;
use App\DTOs\RefundReason;
use App\DTOs\VerifiedGatewayResult;
use App\Enums\HinhThucNhanHang;
use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDonHang;
use App\Enums\TrangThaiGiaoDich;
use App\Enums\TrangThaiSuDungMa;
use App\Enums\TrangThaiThanhToan;
use App\Enums\VaiTro;
use App\Exceptions\BusinessException;
use App\Models\CauHinhGiaoHang;
use App\Models\ChiTietDon;
use App\Models\ChiTietGioHang;
use App\Models\DonHang;
use App\Models\DonHangMaGiamGia;
use App\Models\GiaoDichThanhToan;
use App\Models\GioHang;
use App\Models\KhuKyTucXa;
use App\Models\LichSuTrangThaiDon;
use App\Models\MaGiamGia;
use App\Models\SanPham;
use App\Models\SuDungMa;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DonHangService implements DonHangServiceInterface
{
    /** @var array<string, list<string>> */
    private const ALLOWED_TRANSITIONS = [
        'cho_xac_nhan' => ['dang_chuan_bi', 'da_huy'],
        'dang_chuan_bi' => ['san_sang', 'dang_giao', 'da_huy'],
        'san_sang' => ['hoan_tat', 'da_huy'],
        'dang_giao' => ['hoan_tat', 'da_huy'],
        'hoan_tat' => [],
        'da_huy' => [],
    ];

    public function __construct(
        private readonly TonKhoService $tonKhoService,
        private readonly GioHangService $gioHangService,
    ) {}

    /**
     * Chốt thông tin giỏ và báo phí trước transaction ghi đơn.
     *
     * @param  array<string, mixed>  $payload
     */
    public function preview(User $user, Session $session, array $payload): array
    {
        $key = 'checkout.'.$user->id.'.'.$payload['idempotency_key'];
        if ($session->has($key) || DonHang::where('user_id', $user->id)->where('idempotency_key', $payload['idempotency_key'])->exists()) {
            throw new BusinessException('Yêu cầu đã dùng. Vui lòng xác nhận lại.', 'IDEMPOTENCY_CONFLICT', 409);
        }
        $previousOrder = DonHang::where('user_id', $user->id)->max('id');
        $cart = $this->gioHangService->layThongTinGioHang($user, $session);
        if (! $cart['items'] || collect($cart['items'])->contains('hop_le', false)) {
            throw new BusinessException('Kiểm tra lại giỏ hàng.', 'INVALID_CART', 409);
        }
        $method = HinhThucNhanHang::from($payload['hinh_thuc_nhan_hang']);
        $quote = app(GiaoHangServiceInterface::class)->tinhPhi($user, $method, $payload['dia_chi_id'] ?? null, $payload['khu_ky_tuc_xa_id'] ?? null);
        $total = $cart['tam_tinh_sau_giam'] + $quote->fee;
        if ($payload['phuong_thuc_thanh_toan'] === 'momo' && $total > 0 && ($total < 1000 || $total > 50000000)) {
            throw new BusinessException('Số tiền ngoài giới hạn MoMo, vui lòng chọn COD.', 'INVALID_AMOUNT', 422);
        }
        $lines = [];
        $versions = ChiTietGioHang::where('gio_hang_id', $cart['cart_id'])->get()->keyBy('id');
        foreach ($cart['items'] as $item) {
            $lines[$item['id']] = [$item['san_pham_id'], $item['so_luong'], $item['don_gia'], $versions->get($item['id'])?->getRawOriginal('updated_at')];
        }
        ksort($lines);
        $couponIds = $session->get(GioHangService::SESSION_COUPONS_KEY, []);
        sort($couponIds);
        ksort($payload);
        $intent = compact('payload', 'quote', 'lines', 'couponIds', 'total', 'previousOrder');
        $intent['discounts'] = array_column($cart['coupons'], 'so_tien_giam', 'id');
        // The original confirmation can recover a committed order even after session expiry.
        $confirmation = base64_encode(json_encode(['lines' => $lines, 'snapshot' => hash('sha256', serialize($intent))], JSON_THROW_ON_ERROR));
        $intent['confirmation'] = $confirmation;
        $bucket = 'checkout.'.$user->id;
        $recent = array_filter($session->get($bucket, []), fn ($entry) => ! $entry['quote']->isExpired(now()->toImmutable()));
        $session->put($bucket, array_slice($recent, -9, null, true));
        $session->put($key, $intent);

        return compact('payload', 'cart', 'quote', 'total', 'confirmation');
    }

    private function cleanupCart(DonHang $order, string $confirmation, Session $session, array $couponIds): void
    {
        // The proof has been matched against E12.request_hash before use.
        $lines = json_decode(base64_decode($confirmation, true), true, 512, JSON_THROW_ON_ERROR)['lines'];
        DB::afterCommit(function () use ($lines, $order, $session, $couponIds) {
            if ($order->wasRecentlyCreated) {
                $current = $session->get(GioHangService::SESSION_COUPONS_KEY, []);
                sort($current);
                if ($current === $couponIds) {
                    $session->forget(GioHangService::SESSION_COUPONS_KEY);
                }
            }
            try {
                DB::transaction(function () use ($order, $lines) {
                    $cart = GioHang::where('user_id', $order->user_id)->lockForUpdate()->first();
                    if (! $cart) {
                        return;
                    }
                    foreach ($lines as $id => [$product,$qty,$price,$version]) {
                        ChiTietGioHang::whereKey($id)->where('gio_hang_id', $cart->id)
                            ->where('san_pham_id', $product)->where('so_luong', $qty)
                            ->where('updated_at', $version)->delete();
                    }
                }, 3);
            } catch (QueryException $error) {
                report($error);
                $session->flash('warning', 'Đơn đã được lưu. Vui lòng kiểm tra giỏ hàng trước khi đặt tiếp.');
            }
        });
    }

    private function verifyQuote(User $user, DeliveryQuote $quote): void
    {
        $config = CauHinhGiaoHang::lockForUpdate()->find(1);
        $dorm = $quote->dormSnapshot;
        $address = $quote->addressSnapshot;
        if ($quote->isExpired(now()->toImmutable()) || $config?->toArray() !== $quote->configSnapshot
            || ($dorm && KhuKyTucXa::where('trang_thai', 1)->lockForUpdate()->find($dorm['id'])?->only(array_keys($dorm)) !== $dorm)
            || ($address && $user->diaChis()->lockForUpdate()->find($address['id'])?->only(array_keys($address)) !== $address)) {
            throw new BusinessException('Báo phí đã thay đổi hoặc hết hạn. Hãy xác nhận lại.', 'QUOTE_CHANGED', 409);
        }
    }

    public function taoDonHang(User $user, Session $session, array $payload): DonHang
    {
        if ($user->vai_tro !== VaiTro::CUSTOMER) {
            throw new BusinessException('Chỉ khách hàng mới có thể đặt hàng.', 'FORBIDDEN', 403);
        }

        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 36) {
            throw new BusinessException(
                'Thiếu hoặc sai định dạng khóa chống đặt trùng (idempotency_key).',
                'VALIDATION_ERROR',
                422
            );
        }

        $method = HinhThucNhanHang::from((string) $payload['hinh_thuc_nhan_hang']);
        $paymentMethodInput = PhuongThucThanhToan::from((string) $payload['phuong_thuc_thanh_toan']);
        if ($paymentMethodInput === PhuongThucThanhToan::KHONG_CAN_THANH_TOAN) {
            throw new BusinessException('Phương thức thanh toán lựa chọn không hợp lệ.', 'VALIDATION_ERROR', 422);
        }

        $addressId = isset($payload['dia_chi_id']) && $payload['dia_chi_id'] !== ''
            ? (int) $payload['dia_chi_id']
            : null;
        $dormId = isset($payload['khu_ky_tuc_xa_id']) && $payload['khu_ky_tuc_xa_id'] !== ''
            ? (int) $payload['khu_ky_tuc_xa_id']
            : null;

        $intent = $session->get('checkout.'.$user->id.'.'.$idempotencyKey);
        $confirmation = $payload['confirmation'] ?? $intent['confirmation'] ?? null;
        unset($payload['confirmation']);
        ksort($payload);
        if (! $confirmation) {
            throw new BusinessException('Vui lòng xác nhận lại đơn hàng.', 'INVALID_INTENT', 409);
        }

        $rawCoupons = $session->get(GioHangService::SESSION_COUPONS_KEY, []);
        $couponIds = array_values(array_unique(array_filter(
            array_map('intval', is_array($rawCoupons) ? $rawCoupons : []),
            fn (int $id) => $id > 0
        )));
        sort($couponIds);

        $normalizedRequest = [
            'hinh_thuc_nhan_hang' => $method->value,
            'phuong_thuc_thanh_toan' => $paymentMethodInput->value,
            'dia_chi_id' => $addressId,
            'khu_ky_tuc_xa_id' => $dormId,
            'ten_nguoi_nhan' => trim((string) $payload['ten_nguoi_nhan']),
            'so_dien_thoai_nhan' => trim((string) $payload['so_dien_thoai_nhan']),
            'ghi_chu_khach_hang' => isset($payload['ghi_chu_khach_hang']) ? trim((string) $payload['ghi_chu_khach_hang']) : null,
        ];
        $requestHash = hash('sha256', json_encode([$user->id, $idempotencyKey, $normalizedRequest, $confirmation], JSON_THROW_ON_ERROR));

        /** @var DonHang $order */ $order = DB::transaction(function () use (
            $user, $idempotencyKey,
            $requestHash, $normalizedRequest,
            $method, $paymentMethodInput,
            $addressId, $dormId,
            $confirmation, $couponIds, $intent, $payload
        ): DonHang {
            // 1. Khóa User theo thứ tự chuẩn
            $user = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($user->laCustomer() && $user->dangHoatDong(), 403);

            // Kiểm tra idempotency sau khi khóa User
            $existingOrder = DonHang::query()
                ->where('user_id', $user->id)
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()->first();

            if ($existingOrder !== null) {
                if ($existingOrder->request_hash !== $requestHash) {
                    throw new BusinessException(
                        'Yêu cầu đặt hàng trùng mã giao dịch nhưng khác nội dung.',
                        'IDEMPOTENCY_CONFLICT',
                        409
                    );
                }

                return $existingOrder;
            }
            if (! $intent || $intent['payload'] !== $payload || ! hash_equals($intent['confirmation'], $confirmation)) {
                throw new BusinessException('Vui lòng xác nhận lại đơn hàng.', 'INVALID_INTENT', 409);
            }
            // A different checkout may have committed while this preview was open.
            $latest = DonHang::where('user_id', $user->id)->latest('id')->lockForUpdate()->value('id');
            if ($latest !== $intent['previousOrder']) {
                throw new BusinessException('Đã có đơn mới. Hãy kiểm tra lịch sử đơn trước khi tiếp tục.', 'STALE_CART', 409);
            }
            $quote = $intent['quote'];
            $this->verifyQuote($user, $quote);
            $lines = [];

            // 2. Khóa Giỏ hàng & các dòng chi tiết giỏ
            $cart = GioHang::query()->where('user_id', $user->id)->lockForUpdate()->first();
            if ($cart === null) {
                throw new BusinessException('Giỏ hàng của bạn đang trống.', 'EMPTY_CART', 422);
            }

            $cartLines = ChiTietGioHang::query()
                ->where('gio_hang_id', $cart->id)
                ->orderBy('san_pham_id')
                ->lockForUpdate()
                ->get();

            if ($cartLines->isEmpty()) {
                throw new BusinessException('Giỏ hàng của bạn đang trống.', 'EMPTY_CART', 422);
            }

            // 3. Khóa Sản phẩm theo ID tăng dần để chống deadlock
            $productIds = $cartLines->pluck('san_pham_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
            $products = SanPham::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $tongTienHang = 0;
            $preparedLines = [];

            foreach ($cartLines as $line) {
                $pid = (int) $line->san_pham_id;
                /** @var SanPham|null $product */ $product = $products->get($pid);

                if (! $product || $product->trang_thai !== 'hoat_dong' || ! $product->danhMuc()->hoatDong()->lockForUpdate()->first()) {
                    throw new BusinessException(
                        "Sản phẩm #{$pid} đã ngừng kinh doanh, vui lòng cập nhật lại giỏ hàng.",
                        'PRODUCT_UNAVAILABLE',
                        409
                    );
                }

                $qty = (int) $line->so_luong;
                if ((int) $product->so_luong_ton < $qty) {
                    throw new BusinessException(
                        "Sản phẩm \"{$product->ten}\" chỉ còn {$product->so_luong_ton} sản phẩm trong kho.",
                        'INSUFFICIENT_STOCK',
                        409
                    );
                }

                $donGia = (int) $product->gia_ban;
                $lines[$line->id] = [$pid, $qty, $donGia, $line->getRawOriginal('updated_at')];
                $thanhTien = $donGia * $qty;
                $tongTienHang += $thanhTien;

                $preparedLines[] = [
                    'product' => $product,
                    'so_luong' => $qty,
                    'don_gia' => $donGia,
                    'thanh_tien' => $thanhTien,
                ];
            }

            // 4. Khóa và tính toán Mã giảm giá (nếu có)
            $lockedCoupons = collect();
            if ($couponIds !== []) {
                $lockedCoupons = MaGiamGia::query()
                    ->whereIn('id', $couponIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($lockedCoupons->count() !== count($couponIds)) {
                    throw new BusinessException('Một hoặc nhiều mã giảm giá không còn tồn tại.', 'COUPON_NOT_FOUND', 422);
                }

                if ($lockedCoupons->count() > 2) {
                    throw new BusinessException('Tối đa chỉ được áp dụng 2 mã giảm giá.', 'COUPON_LIMIT_EXCEEDED', 422);
                }

                $types = $lockedCoupons->pluck('loai_giam_gia')->map(fn ($t) => $t->value)->all();
                if (count($types) !== count(array_unique($types))) {
                    throw new BusinessException('Không được áp dụng 2 mã giảm giá cùng loại.', 'DUPLICATE_COUPON_TYPE', 422);
                }

                foreach ($lockedCoupons as $coupon) {
                    $this->gioHangService->validateCouponEligibility($coupon, $user, $tongTienHang, true);
                }
            }

            [$giamPhanTram,$giamCoDinh,$couponSnapshots] = CouponCalculator::calculate($tongTienHang, $lockedCoupons->all());
            $tongGiamGia = $giamPhanTram + $giamCoDinh;
            $phiGiaoHang = max(0, (int) $quote->fee);
            $tongThanhToan = $tongTienHang - $tongGiamGia + $phiGiaoHang;

            ksort($lines);
            $discounts = [];
            foreach ($couponSnapshots as $snap) {
                $discounts[$snap['coupon']->id] = $snap['so_tien_giam'];
            }
            if ($lines !== $intent['lines'] || $couponIds !== $intent['couponIds'] || $discounts !== $intent['discounts']
                || $tongThanhToan !== $intent['total'] || $quote->isExpired(now()->toImmutable())) {
                throw new BusinessException('Giỏ hàng hoặc báo phí đã thay đổi. Vui lòng xác nhận lại.', 'INTENT_CHANGED', 409);
            }
            // Tuân thủ chk_dh_don_khong_dong
            if ($tongThanhToan === 0) {
                $finalPaymentMethod = PhuongThucThanhToan::KHONG_CAN_THANH_TOAN;
                $finalPaymentStatus = TrangThaiThanhToan::KHONG_CAN_THANH_TOAN;
                $paymentExpiry = null;
            } elseif ($paymentMethodInput === PhuongThucThanhToan::VIETQR) {
                if (! SePay::enabled()) {
                    throw new BusinessException('VietQR tạm ngừng.', 'VIETQR_DISABLED', 409);
                }
                $finalPaymentMethod = PhuongThucThanhToan::VIETQR;
                $finalPaymentStatus = TrangThaiThanhToan::CHUA_THANH_TOAN;
                $paymentExpiry = null;
            } elseif ($paymentMethodInput === PhuongThucThanhToan::MOMO) {
                $finalPaymentMethod = PhuongThucThanhToan::MOMO;
                $finalPaymentStatus = TrangThaiThanhToan::CHUA_THANH_TOAN;
                $ttlMinutes = (int) config('bookstore.payment.momo_expiry_minutes', 15);
                $paymentExpiry = now()->addMinutes($ttlMinutes);
            } else {
                $finalPaymentMethod = PhuongThucThanhToan::COD;
                $finalPaymentStatus = TrangThaiThanhToan::CHUA_THANH_TOAN;
                $paymentExpiry = null;
            }

            $order = new DonHang;
            $order->user_id = $user->id;
            $order->ma_don_hang = $this->generateOrderCode();
            $order->idempotency_key = $idempotencyKey;
            $order->request_hash = $requestHash;

            $order->ten_nguoi_nhan = $normalizedRequest['ten_nguoi_nhan'];
            $order->so_dien_thoai_nhan = $normalizedRequest['so_dien_thoai_nhan'];
            $order->hinh_thuc_nhan_hang = $method;
            $order->dia_chi_nhan_snapshot = $this->buildAddressSnapshotText($method, $quote, $addressId, $dormId);
            $order->ten_khu_ky_tuc_xa_snapshot = $quote->dormSnapshot['ten_khu'] ?? $quote->dormSnapshot['ten'] ?? null;
            $order->vi_do_giao_hang = $quote->addressSnapshot['vi_do'] ?? null;
            $order->kinh_do_giao_hang = $quote->addressSnapshot['kinh_do'] ?? null;
            $order->khoang_cach_met = $quote->distanceMet;
            $order->cau_hinh_giao_hang_snapshot = $quote->configSnapshot;
            $order->ghi_chu_khach_hang = $normalizedRequest['ghi_chu_khach_hang'] !== ''
                ? $normalizedRequest['ghi_chu_khach_hang']
                : null;

            $order->tong_tien_hang = $tongTienHang;
            $order->giam_gia_phan_tram = $giamPhanTram;
            $order->giam_gia_co_dinh = $giamCoDinh;
            $order->tong_giam_gia = $tongGiamGia;
            $order->phi_giao_hang = $phiGiaoHang;
            $order->tong_thanh_toan = $tongThanhToan;

            $order->trang_thai = TrangThaiDonHang::CHO_XAC_NHAN;
            $order->phuong_thuc_thanh_toan = $finalPaymentMethod;
            $order->trang_thai_thanh_toan = $finalPaymentStatus;
            $order->het_han_thanh_toan_at = $paymentExpiry;
            $order->dia_chi_id = $method === HinhThucNhanHang::GIAO_NGOAI_KY_TUC_XA ? $addressId : null;
            $order->khu_ky_tuc_xa_id = $method === HinhThucNhanHang::GIAO_KY_TUC_XA ? $dormId : null;
            $order->save();

            // 5. Tạo chi tiết đơn & trừ tồn kho có log
            foreach ($preparedLines as $item) {
                /** @var SanPham $product */
                $product = $item['product'];

                $chiTiet = new ChiTietDon;
                $chiTiet->don_hang_id = $order->id;
                $chiTiet->san_pham_id = $product->id;
                $chiTiet->ten_san_pham_snapshot = $product->ten;
                $chiTiet->hinh_anh_snapshot = $product->hinh_anh;
                $chiTiet->don_gia = $item['don_gia'];
                $chiTiet->so_luong = $item['so_luong'];
                $chiTiet->thanh_tien = $item['thanh_tien'];
                $chiTiet->save();

                $this->tonKhoService->truTonBanHang($product,
                    $chiTiet, $user,
                    "sale_dh_{$order->id}_ct_{$chiTiet->id}"
                );
            }

            // 6. Ghi nhận sử dụng mã giảm giá (tuân thủ chk_sdm_du_lieu_trang_thai)
            $now = now();
            $pendingPayment = in_array($finalPaymentMethod, [PhuongThucThanhToan::MOMO, PhuongThucThanhToan::VIETQR], true);

            foreach ($couponSnapshots as $snap) {
                /** @var MaGiamGia $coupon */
                $coupon = $snap['coupon'];

                $dhMg = new DonHangMaGiamGia;
                $dhMg->don_hang_id = $order->id;
                $dhMg->ma_giam_gia_id = $coupon->id;
                $dhMg->ma_snapshot = $coupon->ma;
                $dhMg->ten_snapshot = $coupon->ten;
                $dhMg->loai_giam_gia = $coupon->loai_giam_gia;
                $dhMg->gia_tri_snapshot = (int) $coupon->gia_tri;
                $dhMg->don_toi_thieu_snapshot = (int) $coupon->gia_tri_don_toi_thieu;
                $dhMg->giam_toi_da_snapshot = $coupon->giam_toi_da !== null ? (int) $coupon->giam_toi_da : null;
                $dhMg->co_so_tinh_giam = $snap['co_so_tinh_giam'];
                $dhMg->so_tien_giam = $snap['so_tien_giam'];
                $dhMg->save();

                $suDung = SuDungMa::query()
                    ->where('ma_giam_gia_id', $coupon->id)
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($suDung === null) {
                    $suDung = new SuDungMa;
                    $suDung->ma_giam_gia_id = $coupon->id;
                    $suDung->user_id = $user->id;
                }

                $suDung->don_hang_id = $order->id;
                $suDung->giu_cho_at = $now;
                if ($pendingPayment) {
                    $suDung->trang_thai = TrangThaiSuDungMa::GIU_CHO;
                    $suDung->su_dung_at = null;
                    $suDung->giai_phong_at = null;
                } else {
                    $suDung->trang_thai = TrangThaiSuDungMa::DA_SU_DUNG;
                    $suDung->su_dung_at = $now;
                    $suDung->giai_phong_at = null;
                }
                $suDung->save();
            }

            // 7. Ghi lịch sử trạng thái khởi tạo đơn
            $history = new LichSuTrangThaiDon;
            $history->don_hang_id = $order->id;
            $history->trang_thai_cu = null;
            $history->trang_thai_moi = TrangThaiDonHang::CHO_XAC_NHAN->value;
            $history->nguoi_thuc_hien_id = $user->id;
            $history->nguon_thuc_hien = 'customer';
            $history->ly_do = 'Khách hàng đặt đơn hàng mới';
            $history->ma_su_kien = "create_dh_{$order->id}";
            $history->save();

            return $order;
        }, attempts: 3);

        $this->cleanupCart($order, $confirmation, $session, $couponIds);

        return $order;
    }

    /**
     * Khách hàng tự hủy đơn hàng ở trạng thái hợp lệ (trước khi giao).
     */
    public function khachHuyDon(DonHang $order, User $customer, string $reason): DonHang
    {
        if ((int) $order->user_id !== (int) $customer->id) {
            throw new BusinessException('Bạn không có quyền thao tác trên đơn hàng này.', 'FORBIDDEN', 403);
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new BusinessException('Vui lòng nhập lý do hủy đơn hàng.', 'VALIDATION_ERROR', 422);
        }

        return $this->thucHienChuyenTrangThai(
            $order,
            TrangThaiDonHang::DA_HUY,
            $customer,
            'customer',
            $cleanReason,
            "customer_cancel_{$order->id}"
        );
    }

    /**
     * IC05 - Chuyển trạng thái đơn hàng (Admin).
     */
    public function chuyenTrangThai(
        DonHang $order,
        TrangThaiDonHang $new,
        User $actor,
        ?string $reason,
        string $eventKey
    ): DonHang {
        if (! $actor->dangHoatDong() || ! $actor->laAdmin()) {
            throw new BusinessException('Chỉ quản trị viên mới có quyền chuyển trạng thái đơn hàng.', 'FORBIDDEN', 403);
        }

        return $this->thucHienChuyenTrangThai(
            $order,
            $new,
            $actor,
            'admin',
            $reason,
            $eventKey
        );
    }

    /**
     * Admin xác nhận đã nhận lại hàng hoàn trả cho đơn đã hủy sau khi bắt đầu giao (idempotent).
     */
    public function xacNhanTraHang(DonHang $order, User $actor): DonHang
    {

        return DB::transaction(function () use ($order, $actor): DonHang {
            $actor = User::lockForUpdate()->findOrFail($actor->id);
            if (! $actor->dangHoatDong() || ! $actor->laAdmin()) {
                throw new BusinessException('Chỉ quản trị viên mới có quyền xác nhận trả hàng.', 'FORBIDDEN', 403);
            }
            /** @var DonHang $locked */
            $locked = DonHang::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->bat_dau_giao_at || $locked->trang_thai !== TrangThaiDonHang::DA_HUY) {
                throw new BusinessException('Chỉ xác nhận trả hàng cho đơn hàng đã hủy.', 'INVALID_ORDER_STATE', 409);
            }

            if ($locked->hoan_ton_at !== null) {
                return $locked;
            }

            $now = now();
            $locked->xac_nhan_tra_hang_at ??= $now;
            $locked->nguoi_xac_nhan_tra_hang_id ??= $actor->id;

            $this->hoanTonVaGiaiPhongMaChoDon($locked, $actor, 'Admin xác nhận đã nhận hàng hoàn trả');

            $locked->hoan_ton_at = $now;
            $locked->save();

            return $locked;
        });
    }

    /**
     * IC07 - Tìm chi tiết đơn hàng đã hoàn tất làm bằng chứng mua hàng cho đánh giá sản phẩm.
     */
    public function timChiTietDonDaHoanTat(User $user, SanPham $product): ?ChiTietDon
    {
        if (! $user->laCustomer() || ! $user->dangHoatDong()) {
            return null;
        }

        return ChiTietDon::query()
            ->where('san_pham_id', $product->id)
            ->whereHas('donHang', function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->where('trang_thai', TrangThaiDonHang::HOAN_TAT->value);
            })
            ->whereDoesntHave('danhGia')
            ->orderBy('id')
            ->first();
    }

    /**
     * IC10 - Hủy đơn hàng MoMo quá hạn thanh toán sau khi đã xác minh trạng thái cổng thanh toán.
     */
    public function huyDonHetHan(DonHang $order, VerifiedGatewayResult $result): ExpiryResult
    {
        return DB::transaction(function () use ($order, $result): ExpiryResult {
            /** @var DonHang $locked */
            $locked = DonHang::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->trang_thai === TrangThaiDonHang::DA_HUY) {
                return new ExpiryResult(
                    $locked->id,
                    $locked->trang_thai,
                    false,
                    false,
                    true,
                    'Đơn hàng đã được hủy trước đó.'
                );
            }

            $expiry = $locked->het_han_thanh_toan_at;
            $attempts = $locked->giaoDichThanhToans()->orderBy('id')->lockForUpdate()->get();
            $tx = $attempts->find($result->transactionId);
            if (! $expiry || now()->lt($expiry) || $locked->phuong_thuc_thanh_toan !== PhuongThucThanhToan::MOMO
                || $locked->trang_thai !== TrangThaiDonHang::CHO_XAC_NHAN || $locked->tong_thanh_toan <= 0
                || $locked->giao_dich_duoc_chap_nhan_id
                || ! in_array($locked->trang_thai_thanh_toan, [TrangThaiThanhToan::CHUA_THANH_TOAN, TrangThaiThanhToan::DANG_XU_LY, TrangThaiThanhToan::THAT_BAI], true)
                || ! $tx || $tx->ma_yeu_cau !== $result->requestId || $tx->ma_don_cong_thanh_toan !== $result->gatewayOrderId
                || $tx->ma_giao_dich_doi_tac !== $result->gatewayTransactionId || $result->status !== $tx->trang_thai
                || $result->requestedAmount !== $locked->tong_thanh_toan || $result->receivedAmount !== 0
                || $result->verificationSource !== 'doi_soat' || ! $tx->xac_minh_luc?->equalTo($result->verifiedAt)
                || ! $attempts->every(fn ($a) => $a->phuong_thuc === PhuongThucThanhToan::MOMO
                    && $a->trang_thai === TrangThaiGiaoDich::THAT_BAI && ! $a->thanh_cong_luc
                    && $a->so_tien_thuc_thu === 0 && $a->so_tien_yeu_cau === $locked->tong_thanh_toan
                    && $a->nguon_xac_minh === 'doi_soat' && $a->so_lan_doi_soat > 0
                    && $a->xac_minh_luc?->betweenIncluded($expiry, now()) && $a->doi_soat_lan_cuoi_luc
                    && $a->xac_minh_luc->equalTo($a->doi_soat_lan_cuoi_luc))) {
                return new ExpiryResult($locked->id, $locked->trang_thai, false, true, false, 'Cần đối soát giao dịch.');
            }
            $now = now();
            $oldStatus = $locked->trang_thai;
            $reason = 'Tự động hủy do quá thời hạn thanh toán MoMo';

            $locked->trang_thai = TrangThaiDonHang::DA_HUY;
            $locked->trang_thai_thanh_toan = TrangThaiThanhToan::THAT_BAI;
            $locked->huy_at ??= $now;
            $locked->ly_do_huy = $reason;

            $this->hoanTonVaGiaiPhongMaChoDon($locked, null, $reason);
            $locked->hoan_ton_at ??= $now;
            $locked->save();

            $history = new LichSuTrangThaiDon;
            $history->don_hang_id = $locked->id;
            $history->trang_thai_cu = $oldStatus->value;
            $history->trang_thai_moi = TrangThaiDonHang::DA_HUY->value;
            $history->nguoi_thuc_hien_id = null;
            $history->nguon_thuc_hien = 'system';
            $history->ly_do = $reason;
            $history->ma_su_kien = "expire_dh_{$locked->id}_{$result->requestId}";
            $history->save();

            return new ExpiryResult(
                $locked->id,
                TrangThaiDonHang::DA_HUY,
                true,
                false,
                false,
                $reason
            );
        });
    }

    public function completeCod(DonHang $order, User $actor, ?string $reason, string $key): DonHang
    {
        return $this->thucHienChuyenTrangThai($order, TrangThaiDonHang::HOAN_TAT, $actor, 'admin', $reason, $key, true);
    }

    private function thucHienChuyenTrangThai(
        DonHang $order,
        TrangThaiDonHang $new,
        User $actor,
        string $source,
        ?string $reason,
        string $eventKey, bool $cod = false
    ): DonHang {
        return DB::transaction(function () use ($order, $new, $actor, $source, $reason, $eventKey, $cod): DonHang {
            $actor = User::lockForUpdate()->findOrFail($actor->id);
            $locked = DonHang::lockForUpdate()->findOrFail($order->id);
            $customer = $source === 'customer';
            if (! $actor->dangHoatDong() || ($customer ? (! $actor->laCustomer() || $locked->user_id != $actor->id) : ! $actor->laAdmin())) {
                throw new BusinessException('Không có quyền xử lý đơn.', 'FORBIDDEN', 403);
            }
            $event = LichSuTrangThaiDon::where('ma_su_kien', $eventKey)->lockForUpdate()->first();
            if ($new === TrangThaiDonHang::HOAN_TAT && $cod !== ($locked->phuong_thuc_thanh_toan === PhuongThucThanhToan::COD)) {
                throw new BusinessException('Xác nhận thu tiền không phù hợp phương thức thanh toán.', 'COD_CONFIRMATION_REQUIRED', 409);
            }
            if ($event) {
                if ($event->don_hang_id != $locked->id || $event->nguoi_thuc_hien_id != $actor->id || $event->trang_thai_moi !== $new || $event->ly_do !== $reason) {
                    throw new BusinessException('Sự kiện khác nội dung.', 'IDEMPOTENCY_CONFLICT', 409);
                }

                return $locked;
            }
            $old = $locked->trang_thai;
            $pickup = $locked->hinh_thuc_nhan_hang === HinhThucNhanHang::NHAN_TAI_CUA_HANG;
            if (blank($eventKey) || ($customer && $old !== TrangThaiDonHang::CHO_XAC_NHAN)
                || ($new === TrangThaiDonHang::DA_HUY && blank($reason))
                || ($new === TrangThaiDonHang::SAN_SANG && ! $pickup)
                || ($new === TrangThaiDonHang::DANG_GIAO && $pickup)
                || ($new === TrangThaiDonHang::HOAN_TAT && ($pickup !== ($old === TrangThaiDonHang::SAN_SANG)))) {
                throw new BusinessException('Kiểm tra trạng thái, hình thức nhận và lý do hủy.', 'INVALID_STATUS_TRANSITION', 409);
            }
            if ($new !== TrangThaiDonHang::DA_HUY && $locked->phuong_thuc_thanh_toan === PhuongThucThanhToan::VIETQR
                && ($locked->trang_thai_thanh_toan !== TrangThaiThanhToan::DA_THANH_TOAN
                    || ! $locked->giaoDichThanhToans()->whereKey($locked->giao_dich_duoc_chap_nhan_id)
                        ->where('phuong_thuc', 'vietqr')->where('trang_thai', 'thanh_cong')
                        ->where('so_tien_thuc_thu', $locked->tong_thanh_toan)->whereNotNull('xac_minh_luc')->exists())) {
                throw new BusinessException('Chưa xác minh VietQR.', 'PAYMENT_NOT_COMPLETED', 409);
            }
            if ($new !== TrangThaiDonHang::DA_HUY && $locked->phuong_thuc_thanh_toan === PhuongThucThanhToan::MOMO
                && ($locked->trang_thai_thanh_toan !== TrangThaiThanhToan::DA_THANH_TOAN ||
                ! $locked->giaoDichThanhToans()->whereKey($locked->giao_dich_duoc_chap_nhan_id)->where('phuong_thuc', 'momo')->where('trang_thai', 'thanh_cong')->where('so_tien_thuc_thu', $locked->tong_thanh_toan)->whereNotNull('xac_minh_luc')->lockForUpdate()->first())) {
                throw new BusinessException('Chưa xác minh thanh toán MoMo.', 'PAYMENT_NOT_COMPLETED', 409);
            }
            $allowed = self::ALLOWED_TRANSITIONS[$old->value] ?? [];

            if (! in_array($new->value, $allowed, true)) {
                throw new BusinessException(
                    "Không thể chuyển trạng thái đơn hàng từ \"{$old->value}\" sang \"{$new->value}\".",
                    'INVALID_STATUS_TRANSITION',
                    409
                );
            }

            $now = now();
            $locked->trang_thai = $new;

            if ($new === TrangThaiDonHang::DANG_CHUAN_BI) {
                $locked->xac_nhan_at ??= $now;
            } elseif ($new === TrangThaiDonHang::DANG_GIAO) {
                $locked->bat_dau_giao_at ??= $now;
            } elseif ($new === TrangThaiDonHang::HOAN_TAT) {
                if ($locked->phuong_thuc_thanh_toan === PhuongThucThanhToan::COD) {
                    if (! $cod || $locked->giao_dich_duoc_chap_nhan_id || $locked->trang_thai_thanh_toan !== TrangThaiThanhToan::CHUA_THANH_TOAN) {
                        throw new BusinessException('Cần xác nhận đã thu đủ tiền COD.', 'COD_CONFIRMATION_REQUIRED', 409);
                    }
                    $receipt = GiaoDichThanhToan::forceCreate([
                        'don_hang_id' => $locked->id, 'phuong_thuc' => 'cod', 'ma_giao_dich' => 'COD-'.$locked->id,
                        'ma_yeu_cau' => 'COD-'.$locked->id, 'so_tien_yeu_cau' => $locked->tong_thanh_toan,
                        'so_tien_thuc_thu' => $locked->tong_thanh_toan, 'trang_thai' => 'thanh_cong',
                        'thanh_cong_luc' => $now, 'xac_minh_luc' => $now, 'nguon_xac_minh' => 'admin', 'nguoi_xac_nhan_id' => $actor->id,
                    ]);
                    $locked->giao_dich_duoc_chap_nhan_id = $receipt->id;
                    $locked->trang_thai_thanh_toan = TrangThaiThanhToan::DA_THANH_TOAN;
                    $locked->da_thanh_toan_at = $now;
                }
                $locked->hoan_tat_at = $now;
            } elseif ($new === TrangThaiDonHang::DA_HUY) {
                $this->handleOrderCancelled($locked, $actor, $now, trim($reason));
            }

            $locked->save();

            $history = new LichSuTrangThaiDon;
            $history->don_hang_id = $locked->id;
            $history->trang_thai_cu = $old->value;
            $history->trang_thai_moi = $new->value;
            $history->nguoi_thuc_hien_id = $actor->id;
            $history->nguon_thuc_hien = $source;
            $history->ly_do = $reason;
            $history->ma_su_kien = $eventKey;
            $history->save();
            if ($new === TrangThaiDonHang::DA_HUY && $locked->trang_thai_thanh_toan === TrangThaiThanhToan::DA_THANH_TOAN) {
                $tx = $locked->giaoDichThanhToans()->whereKey($locked->giao_dich_duoc_chap_nhan_id)->lockForUpdate()->firstOrFail();
                app(HoanTienServiceInterface::class)->taoYeuCau($tx, new RefundReason('huy_don', $reason),
                    $locked->tong_thanh_toan, 'cancel:'.$tx->id.':'.$history->id, $customer ? null : $actor);
                $locked->refresh();
            }

            return $locked;
        });
    }

    private function handleOrderCancelled(
        DonHang $locked,
        User $actor,
        CarbonInterface $now,
        string $cancelReason
    ): void {
        $locked->huy_at ??= $now;
        $locked->ly_do_huy = $cancelReason;

        // Sau xuất giao chỉ hoàn tồn và hoàn lượt khi Admin nhận lại hàng.
        if ($locked->bat_dau_giao_at === null && $locked->hoan_ton_at === null) {
            $this->hoanTonVaGiaiPhongMaChoDon($locked, $actor, "Hủy đơn #{$locked->ma_don_hang}");
            $locked->hoan_ton_at = $now;
        }

    }

    private function hoanTonVaGiaiPhongMaChoDon(DonHang $locked, ?User $actor, string $reason): void
    {
        $this->hoanTonChoChiTietDon($locked, $actor, $reason);
        $this->giaiPhongMaGiamGia($locked, now());
    }

    private function hoanTonChoChiTietDon(DonHang $locked, ?User $actor, string $reason): void
    {
        $details = ChiTietDon::query()
            ->where('don_hang_id', $locked->id)
            ->orderBy('san_pham_id')
            ->get();

        $productIds = $details->pluck('san_pham_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
        $products = SanPham::query()
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($details as $detail) {
            /** @var SanPham|null $product */
            $product = $products->get((int) $detail->san_pham_id);
            if ($product === null) {
                throw new BusinessException('Thiếu sản phẩm cần hoàn tồn.', 'MISSING_PRODUCT', 409);
            }

            $this->tonKhoService->hoanTonDonHang(
                $product,
                $detail,
                $actor,
                $reason,
                "restock_dh_{$locked->id}_ct_{$detail->id}"
            );
        }
    }

    private function giaiPhongMaGiamGia(DonHang $locked, CarbonInterface $now): void
    {
        $usages = SuDungMa::query()
            ->where('don_hang_id', $locked->id)
            ->whereIn('trang_thai', [
                TrangThaiSuDungMa::GIU_CHO->value,
                TrangThaiSuDungMa::DA_SU_DUNG->value,
            ])
            ->lockForUpdate()
            ->get();

        foreach ($usages as $usage) {
            $usage->trang_thai = TrangThaiSuDungMa::DA_GIAI_PHONG;
            $usage->su_dung_at = null;
            $usage->giai_phong_at = $now;
            $usage->save();
        }
    }

    private function buildAddressSnapshotText(
        HinhThucNhanHang $method,
        DeliveryQuote $quote,
        ?int $addressId,
        ?int $dormId
    ): string {
        if ($method === HinhThucNhanHang::NHAN_TAI_CUA_HANG) {
            return 'Nhận trực tiếp tại quầy Nhà sách Sinh viên';
        }

        if ($method === HinhThucNhanHang::GIAO_KY_TUC_XA) {
            $tenKtx = $quote->dormSnapshot['ten_khu'] ?? $quote->dormSnapshot['ten'] ?? "KTX #{$dormId}";
            $diaChiKtx = $quote->dormSnapshot['dia_chi'] ?? '';

            return trim("Ký túc xá: {$tenKtx}".($diaChiKtx !== '' ? " - {$diaChiKtx}" : ''));
        }

        $snap = $quote->addressSnapshot ?? [];
        $parts = array_filter([
            $snap['dia_chi_chi_tiet'] ?? null,
            $snap['phuong_xa'] ?? null,
            $snap['tinh_thanh'] ?? null,
        ]);

        return $parts !== [] ? implode(', ', $parts) : "Địa chỉ giao hàng #{$addressId}";
    }

    private function generateOrderCode(): string
    {
        do {
            $code = 'DH'.now()->format('ymd').Str::upper(Str::random(6));
        } while (DonHang::query()->where('ma_don_hang', $code)->exists());

        return $code;
    }
}
