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
use App\Enums\LoaiGiamGia;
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
use App\Models\DiaChi;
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
use DateTimeImmutable;
use Illuminate\Contracts\Session\Session;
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
     * Tạo đơn hàng mới từ giỏ hàng của Customer trong DB::transaction với khóa thứ tự cố định.
     *
     * @param array<string, mixed> $payload
     */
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

        $method = HinhThucNhanHang::from((string)$payload['hinh_thuc_nhan_hang']);
        $paymentMethodInput = PhuongThucThanhToan::from((string)$payload['phuong_thuc_thanh_toan']);
        if ($paymentMethodInput === PhuongThucThanhToan::KHONG_CAN_THANH_TOAN) {
            throw new BusinessException('Phương thức thanh toán lựa chọn không hợp lệ.', 'VALIDATION_ERROR', 422);
        }

        $addressId = isset($payload['dia_chi_id']) &&$payload['dia_chi_id'] !== ''
            ? (int) $payload['dia_chi_id']
            : null;
        $dormId = isset($payload['khu_ky_tuc_xa_id']) &&$payload['khu_ky_tuc_xa_id'] !== ''
            ? (int) $payload['khu_ky_tuc_xa_id']
            : null;

        $quote =$this->resolveDeliveryQuote($user,$method, $addressId,$dormId);

        $rawCoupons = $session->get(GioHangService::SESSION_COUPONS_KEY, []);$couponIds = array_values(array_unique(array_filter(
            array_map('intval', is_array($rawCoupons) ?$rawCoupons : []),
            fn (int $id) =>$id > 0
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
        $requestHash = hash('sha256', (string) json_encode($normalizedRequest, JSON_UNESCAPED_UNICODE));

        /** @var DonHang $order */$order = DB::transaction(function () use (
            $user,$idempotencyKey,
            $requestHash,$normalizedRequest,
            $method,$paymentMethodInput,
            $addressId,$dormId,
            $quote,$couponIds
        ): DonHang {
            // 1. Khóa User theo thứ tự chuẩn
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            // Kiểm tra idempotency sau khi khóa User
            $existingOrder = DonHang::query()
                ->where('user_id', $user->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingOrder !== null) {
                if ($existingOrder->request_hash !==$requestHash) {
                    throw new BusinessException(
                        'Yêu cầu đặt hàng trùng mã giao dịch nhưng khác nội dung.',
                        'IDEMPOTENCY_CONFLICT',
                        409
                    );
                }

                return $existingOrder;
            }

            // 2. Khóa Giỏ hàng & các dòng chi tiết giỏ
            $cart = GioHang::query()->where('user_id',$user->id)->lockForUpdate()->first();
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
            $productIds = $cartLines->pluck('san_pham_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();$products = SanPham::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $tongTienHang = 0;
            $preparedLines = [];

            foreach ($cartLines as$line) {
                $pid = (int)$line->san_pham_id;
                /** @var SanPham|null $product */$product = $products->get($pid);

                if ($product === null ||$product->trang_thai !== 'hoat_dong') {
                    throw new BusinessException(
                        "Sản phẩm #{$pid} đã ngừng kinh doanh, vui lòng cập nhật lại giỏ hàng.",
                        'PRODUCT_UNAVAILABLE',
                        409
                    );
                }

                $qty = (int)$line->so_luong;
                if ((int) $product->so_luong_ton <$qty) {
                    throw new BusinessException(
                        "Sản phẩm \"{$product->ten}\" chỉ còn {$product->so_luong_ton} sản phẩm trong kho.",
                        'INSUFFICIENT_STOCK',
                        409
                    );
                }

                $donGia = (int)$product->gia_ban;
                $thanhTien = $donGia * $qty;
                $tongTienHang +=$thanhTien;

                $preparedLines[] = [
                    'product' => $product,
                    'so_luong' => $qty,
                    'don_gia' => $donGia,
                    'thanh_tien' => $thanhTien,
                ];
            }

            // 4. Khóa và tính toán Mã giảm giá (nếu có)
            $lockedCoupons = collect();
            if ($couponIds !== []) {$lockedCoupons = MaGiamGia::query()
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

                foreach ($lockedCoupons as$coupon) {
                    $this->gioHangService->validateCouponEligibility($coupon, $user,$tongTienHang);
                }
            }

            $sortedCoupons = $lockedCoupons->sortBy(function (MaGiamGia$c): string {
                $priority =$c->loai_giam_gia === LoaiGiamGia::PHAN_TRAM ? '0' : '1';

                return $priority.'_'.str_pad((string)$c->id, 10, '0', STR_PAD_LEFT);
            })->values();

            $giamPhanTram = 0;
            $giamCoDinh = 0;
            $remaining =$tongTienHang;
            $couponSnapshots = [];

            foreach ($sortedCoupons as$coupon) {
                if ($remaining <= 0) {
                    break;
                }

                $coSo =$remaining;
                if ($coupon->loai_giam_gia === LoaiGiamGia::PHAN_TRAM) {$raw = (int) floor(($coSo * (int)$coupon->gia_tri) / 100);
                    if ($coupon->giam_toi_da !== null) {$raw = min($raw, (int)$coupon->giam_toi_da);
                    }
                    $giam = min($coSo, max(0,$raw));
                    $giamPhanTram +=$giam;
                } else {
                    $giam = min($coSo, max(0, (int)$coupon->gia_tri));
                    $giamCoDinh +=$giam;
                }

                if ($giam <= 0) {
                    continue;
                }

                $remaining -=$giam;
                $couponSnapshots[] = [
                    'coupon' => $coupon,
                    'co_so_tinh_giam' => $coSo,
                    'so_tien_giam' => $giam,
                ];
            }

            $tongGiamGia = $giamPhanTram +$giamCoDinh;
            $phiGiaoHang = max(0, (int)$quote->fee);
            $tongThanhToan =$tongTienHang - $tongGiamGia +$phiGiaoHang;

            // Tuân thủ chk_dh_don_khong_dong
            if ($tongThanhToan === 0) {$finalPaymentMethod = PhuongThucThanhToan::KHONG_CAN_THANH_TOAN;
                $finalPaymentStatus = TrangThaiThanhToan::KHONG_CAN_THANH_TOAN;
                $paymentExpiry = null;
            } elseif ($paymentMethodInput === PhuongThucThanhToan::MOMO) {$finalPaymentMethod = PhuongThucThanhToan::MOMO;
                $finalPaymentStatus = TrangThaiThanhToan::CHUA_THANH_TOAN;
                $ttlMinutes = (int) config('bookstore.payment.momo_expiry_minutes', 15);
                $paymentExpiry = now()->addMinutes($ttlMinutes);
            } else {
                $finalPaymentMethod = PhuongThucThanhToan::COD;
                $finalPaymentStatus = TrangThaiThanhToan::CHUA_THANH_TOAN;
                $paymentExpiry = null;
            }

            $order = new DonHang();
            $order->user_id =$user->id;
            $order->ma_don_hang =$this->generateOrderCode();
            $order->idempotency_key =$idempotencyKey;
            $order->request_hash =$requestHash;

            $order->ten_nguoi_nhan =$normalizedRequest['ten_nguoi_nhan'];
            $order->so_dien_thoai_nhan =$normalizedRequest['so_dien_thoai_nhan'];
            $order->hinh_thuc_nhan_hang =$method;
            $order->dia_chi_nhan_snapshot = $this->buildAddressSnapshotText($method, $quote,$addressId, $dormId);$order->ten_khu_ky_tuc_xa_snapshot = $quote->dormSnapshot['ten_khu'] ?? $quote->dormSnapshot['ten'] ?? null;
            $order->vi_do_giao_hang =$quote->addressSnapshot['vi_do'] ?? null;
            $order->kinh_do_giao_hang =$quote->addressSnapshot['kinh_do'] ?? null;
            $order->khoang_cach_met =$quote->distanceMet;
            $order->cau_hinh_giao_hang_snapshot =$quote->configSnapshot;
            $order->ghi_chu_khach_hang =$normalizedRequest['ghi_chu_khach_hang'] !== ''
                ? $normalizedRequest['ghi_chu_khach_hang']
                : null;

            $order->tong_tien_hang =$tongTienHang;
            $order->giam_gia_phan_tram =$giamPhanTram;
            $order->giam_gia_co_dinh =$giamCoDinh;
            $order->tong_giam_gia =$tongGiamGia;
            $order->phi_giao_hang =$phiGiaoHang;
            $order->tong_thanh_toan =$tongThanhToan;

            $order->trang_thai = TrangThaiDonHang::CHO_XAC_NHAN;
            $order->phuong_thuc_thanh_toan =$finalPaymentMethod;
            $order->trang_thai_thanh_toan =$finalPaymentStatus;
            $order->het_han_thanh_toan_at =$paymentExpiry;
            $order->dia_chi_id = $method === HinhThucNhanHang::GIAO_NGOAI_KY_TUC_XA ? $addressId : null;
            $order->khu_ky_tuc_xa_id = $method === HinhThucNhanHang::GIAO_KY_TUC_XA ? $dormId : null;
            $order->save();

            // 5. Tạo chi tiết đơn & trừ tồn kho có log
            foreach ($preparedLines as$item) {
                /** @var SanPham $product */
                $product =$item['product'];

                $chiTiet = new ChiTietDon();
                $chiTiet->don_hang_id =$order->id;
                $chiTiet->san_pham_id =$product->id;
                $chiTiet->ten_san_pham_snapshot =$product->ten;
                $chiTiet->hinh_anh_snapshot =$product->hinh_anh;
                $chiTiet->don_gia = $item['don_gia'];$chiTiet->so_luong = $item['so_luong'];$chiTiet->thanh_tien = $item['thanh_tien'];$chiTiet->save();

                $this->tonKhoService->truTonBanHang($product,
                    $chiTiet,$user,
                    "sale_dh_{$order->id}_ct_{$chiTiet->id}"
                );
            }

            // 6. Ghi nhận sử dụng mã giảm giá (tuân thủ chk_sdm_du_lieu_trang_thai)
            $now = now();
            $isMoMoPending =$finalPaymentMethod === PhuongThucThanhToan::MOMO;

            foreach ($couponSnapshots as$snap) {
                /** @var MaGiamGia $coupon */
                $coupon =$snap['coupon'];

                $dhMg = new DonHangMaGiamGia();
                $dhMg->don_hang_id =$order->id;
                $dhMg->ma_giam_gia_id =$coupon->id;
                $dhMg->ma_snapshot =$coupon->ma;
                $dhMg->ten_snapshot =$coupon->ten;
                $dhMg->loai_giam_gia =$coupon->loai_giam_gia;
                $dhMg->gia_tri_snapshot = (int)$coupon->gia_tri;
                $dhMg->don_toi_thieu_snapshot = (int)$coupon->gia_tri_don_toi_thieu;
                $dhMg->giam_toi_da_snapshot = $coupon->giam_toi_da !== null ? (int) $coupon->giam_toi_da : null;
                $dhMg->co_so_tinh_giam = $snap['co_so_tinh_giam'];$dhMg->so_tien_giam = $snap['so_tien_giam'];$dhMg->save();

                $suDung = SuDungMa::query()
                    ->where('ma_giam_gia_id', $coupon->id)
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($suDung === null) {$suDung = new SuDungMa();
                    $suDung->ma_giam_gia_id =$coupon->id;
                    $suDung->user_id =$user->id;
                }

                $suDung->don_hang_id =$order->id;
                $suDung->giu_cho_at =$now;
                if ($isMoMoPending) {$suDung->trang_thai = TrangThaiSuDungMa::GIU_CHO;
                    $suDung->su_dung_at = null;
                    $suDung->giai_phong_at = null;
                } else {
                    $suDung->trang_thai = TrangThaiSuDungMa::DA_SU_DUNG;
                    $suDung->su_dung_at =$now;
                    $suDung->giai_phong_at = null;
                }
                $suDung->save();
            }

            // 7. Ghi lịch sử trạng thái khởi tạo đơn
            $history = new LichSuTrangThaiDon();
            $history->don_hang_id =$order->id;
            $history->trang_thai_cu = null;
            $history->trang_thai_moi = TrangThaiDonHang::CHO_XAC_NHAN->value;
            $history->nguoi_thuc_hien_id =$user->id;
            $history->nguon_thuc_hien = 'customer';$history->ly_do = 'Khách hàng đặt đơn hàng mới';
            $history->ma_su_kien = "create_dh_{$order->id}";
            $history->save();

            // 8. Làm trống giỏ hàng
            ChiTietGioHang::query()->where('gio_hang_id', $cart->id)->delete();

            return $order;
        });

        $session->forget(GioHangService::SESSION_COUPONS_KEY);

        return $order->fresh(['chiTiets', 'donHangMaGiamGias']) ?? $order;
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

        if (! in_array($order->trang_thai, [TrangThaiDonHang::CHO_XAC_NHAN, TrangThaiDonHang::DANG_CHUAN_BI], true)) {
            throw new BusinessException(
                'Đơn hàng đã chuyển sang giai đoạn giao nhận nên không thể tự hủy.',
                'INVALID_STATUS_TRANSITION',
                409
            );
        }

        return $this->thucHienChuyenTrangThai(
            $order,
            TrangThaiDonHang::DA_HUY,
            $customer,
            'customer',
            $cleanReason,
            "customer_cancel_{$order->id}_".Str::uuid()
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
        if ($actor->vai_tro !== VaiTro::ADMIN) {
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
        if ($actor->vai_tro !== VaiTro::ADMIN) {
            throw new BusinessException('Chỉ quản trị viên mới có quyền xác nhận trả hàng.', 'FORBIDDEN', 403);
        }

        return DB::transaction(function () use ($order, $actor): DonHang {
            /** @var DonHang $locked */
            $locked = DonHang::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->trang_thai !== TrangThaiDonHang::DA_HUY) {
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

            if (
                $locked->giao_dich_duoc_chap_nhan_id !== null
                || $locked->trang_thai_thanh_toan === TrangThaiThanhToan::DA_THANH_TOAN
                || $result->status === TrangThaiGiaoDich::THANH_CONG
            ) {
                return new ExpiryResult(
                    $locked->id,
                    $locked->trang_thai,
                    false,
                    true,
                    false,
                    'Đơn hàng đã có thanh toán thành công, chuyển đối soát.'
                );
            }

            if (! in_array($result->status, [TrangThaiGiaoDich::HET_HAN, TrangThaiGiaoDich::THAT_BAI], true)) {
                return new ExpiryResult(
                    $locked->id,
                    $locked->trang_thai,
                    false,
                    true,
                    false,
                    'Trạng thái giao dịch trên cổng thanh toán chưa xác định, chuyển đối soát.'
                );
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

            $history = new LichSuTrangThaiDon();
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

    private function thucHienChuyenTrangThai(
        DonHang $order,
        TrangThaiDonHang $new,
        User $actor,
        string $source,
        ?string $reason,
        string $eventKey
    ): DonHang {
        return DB::transaction(function () use ($order, $new, $actor, $source, $reason, $eventKey): DonHang {
            $alreadyProcessed = LichSuTrangThaiDon::query()
                ->where('ma_su_kien', $eventKey)
                ->exists();

            /** @var DonHang $locked */
            $locked = DonHang::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($alreadyProcessed) {
                return $locked;
            }

            $old = $locked->trang_thai;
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
                $this->handleOrderCompleted($locked, $now);
            } elseif ($new === TrangThaiDonHang::DA_HUY) {
                $cancelReason = ($reason !== null && trim($reason) !== '')
                    ? trim($reason)
                    : 'Hủy đơn hàng';

                $this->handleOrderCancelled($locked, $actor, $now, $cancelReason);
            }

            $locked->save();

            $history = new LichSuTrangThaiDon();
            $history->don_hang_id = $locked->id;
            $history->trang_thai_cu = $old->value;
            $history->trang_thai_moi = $new->value;
            $history->nguoi_thuc_hien_id = $actor->id;
            $history->nguon_thuc_hien = $source;
            $history->ly_do = $reason;
            $history->ma_su_kien = $eventKey;
            $history->save();

            return $locked;
        });
    }

    private function handleOrderCompleted(DonHang $locked, CarbonInterface $now): void
    {
        if (
            $locked->phuong_thuc_thanh_toan === PhuongThucThanhToan::MOMO
            && $locked->trang_thai_thanh_toan !== TrangThaiThanhToan::DA_THANH_TOAN
        ) {
            throw new BusinessException(
                'Đơn thanh toán MoMo chưa hoàn tất thanh toán nên chưa thể chốt hoàn tất.',
                'PAYMENT_NOT_COMPLETED',
                409
            );
        }

        $locked->hoan_tat_at ??= $now;

        if ($locked->trang_thai_thanh_toan === TrangThaiThanhToan::CHUA_THANH_TOAN) {
            $locked->trang_thai_thanh_toan = TrangThaiThanhToan::DA_THANH_TOAN;
            $locked->da_thanh_toan_at ??= $now;
        }
    }

    private function handleOrderCancelled(
        DonHang $locked,
        User $actor,
        CarbonInterface $now,
        string $cancelReason
    ): void {
        $locked->huy_at ??= $now;
        $locked->ly_do_huy = $cancelReason;

        // Giải phóng mã giảm giá đã sử dụng/giữ chỗ
        $this->giaiPhongMaGiamGia($locked, $now);

        // Nếu đơn chưa bắt đầu giao (bat_dau_giao_at === null) -> hoàn tồn kho ngay 1 lần
        if ($locked->bat_dau_giao_at === null && $locked->hoan_ton_at === null) {
            $this->hoanTonChoChiTietDon($locked, $actor, "Hoàn tồn kho do hủy đơn #{$locked->ma_don_hang}");
            $locked->hoan_ton_at = $now;
        }

        // Nếu đơn đã thanh toán MoMo thành công -> tạo yêu cầu hoàn tiền (IC04)
        if ($locked->trang_thai_thanh_toan === TrangThaiThanhToan::DA_THANH_TOAN) {
            $locked->trang_thai_thanh_toan = TrangThaiThanhToan::CHO_HOAN_TIEN;

            if ($locked->giao_dich_duoc_chap_nhan_id !== null && app()->bound(HoanTienServiceInterface::class)) {
                $tx = GiaoDichThanhToan::query()->find($locked->giao_dich_duoc_chap_nhan_id);
                if ($tx !== null) {
                    app(HoanTienServiceInterface::class)->taoYeuCau(
                        $tx,
                        new RefundReason('huy_don', $cancelReason),
                        (int) $locked->tong_thanh_toan,
                        "refund_cancel_dh_{$locked->id}",
                        $actor
                    );
                }
            }
        }
    }

    private function hoanTonVaGiaiPhongMaChoDon(DonHang $locked, ?User $actor, string $reason): void
    {
        $this->giaiPhongMaGiamGia($locked, now());
        $this->hoanTonChoChiTietDon($locked, $actor, $reason);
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
                continue;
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

    private function resolveDeliveryQuote(
        User $user,
        HinhThucNhanHang $method,
        ?int $addressId,
        ?int $dormId
    ): DeliveryQuote {
        if (app()->bound(GiaoHangServiceInterface::class)) {
            $quote = app(GiaoHangServiceInterface::class)->tinhPhi($user, $method, $addressId, $dormId);
            if ($quote->isExpired(new DateTimeImmutable('now'))) {
                throw new BusinessException(
                    'Báo giá phí giao hàng đã hết hạn, vui lòng tải lại trang đặt hàng.',
                    'DELIVERY_QUOTE_EXPIRED',
                    409
                );
            }

            return $quote;
        }

        // Fallback an toàn trước khi nhánh của Trâm (IC02) được merge
        $config = CauHinhGiaoHang::query()->find(1) ?? CauHinhGiaoHang::query()->latest('id')->first();
        $configSnapshot = $config ? $config->toArray() : null;

        if ($method === HinhThucNhanHang::NHAN_TAI_CUA_HANG) {
            return new DeliveryQuote(
                $method,
                0,
                0,
                null,
                null,
                $config?->phien_ban,
                $configSnapshot,
                new DateTimeImmutable('+15 minutes')
            );
        }

        if ($method === HinhThucNhanHang::GIAO_KY_TUC_XA) {
            if ($dormId === null) {
                throw new BusinessException('Vui lòng chọn khu ký túc xá nhận hàng.', 'VALIDATION_ERROR', 422);
            }

            $dorm = KhuKyTucXa::query()->where('id', $dormId)->where('trang_thai', 1)->first();
            if ($dorm === null) {
                throw new BusinessException('Khu ký túc xá không tồn tại hoặc tạm ngưng phục vụ.', 'VALIDATION_ERROR', 422);
            }

            return new DeliveryQuote(
                $method,
                (int) $dorm->phi_giao_hang,
                null,
                null,
                [
                    'id' => $dorm->id,
                    'ma_khu' => $dorm->ma_khu,
                    'ten' => $dorm->ten_khu,
                    'ten_khu' => $dorm->ten_khu,
                    'dia_chi' => $dorm->dia_chi,
                    'phi_giao_hang' => (int) $dorm->phi_giao_hang,
                ],
                $config?->phien_ban,
                $configSnapshot,
                new DateTimeImmutable('+15 minutes')
            );
        }

        if ($addressId === null) {
            throw new BusinessException('Vui lòng chọn địa chỉ giao hàng.', 'VALIDATION_ERROR', 422);
        }

        $address = DiaChi::query()->where('id', $addressId)->where('user_id', $user->id)->first();
        if ($address === null) {
            throw new BusinessException('Địa chỉ giao hàng không thuộc tài khoản của bạn.', 'FORBIDDEN', 403);
        }

        $baseFee = (int) ($config->phi_co_ban ?? 5000);
        $minFee = (int) ($config->phi_toi_thieu ?? 10000);
        $fee = max($minFee, $baseFee);

        return new DeliveryQuote(
            $method,
            $fee,
            null,
            $address->toArray(),
            null,
            $config?->phien_ban,
            $configSnapshot,
            new DateTimeImmutable('+15 minutes')
        );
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