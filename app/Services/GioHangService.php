<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\GioHangServiceInterface;
use App\DTOs\MergeResult;
use App\Enums\TrangThaiSuDungMa;
use App\Exceptions\BusinessException;
use App\Models\ChiTietGioHang;
use App\Models\GioHang;
use App\Models\MaGiamGia;
use App\Models\SanPham;
use App\Models\SuDungMa;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GioHangService implements GioHangServiceInterface
{
    public const SESSION_GUEST_CART_KEY = 'guest_cart_items';

    public const SESSION_COUPONS_KEY = 'applied_coupon_ids';

    public const SESSION_MERGE_TOKEN_KEY = 'guest_cart_merge_token';

    /**
     * IC01 - Hợp nhất giỏ hàng Guest vào tài khoản Customer sau khi đăng nhập.
     */
    public function hopNhatGioKhach(User $user, Session $session): MergeResult
    {
        if (! $user->dangHoatDong() || ! $user->laCustomer()) {
            return new MergeResult(null, [], []);
        }

        $guestItems = $this->readGuestItems($session);
        if ($guestItems === []) {
            $cart = GioHang::query()->where('user_id', $user->id)->first();

            return new MergeResult($cart?->id, [], []);
        }

        $mergeToken = $session->get(self::SESSION_MERGE_TOKEN_KEY);
        if (! is_string($mergeToken) || $mergeToken === '') {
            $mergeToken = (string) Str::uuid();
            $session->put(self::SESSION_MERGE_TOKEN_KEY, $mergeToken);
        }

        $identity = ['user_id' => $user->id, 'merge_token' => $mergeToken];
        $hash = hash('sha256', json_encode($guestItems, JSON_THROW_ON_ERROR));
        $productIds = array_keys($guestItems);
        $result = DB::transaction(function () use ($user, $identity, $hash, $guestItems, $productIds): MergeResult {
            $current = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($current->dangHoatDong() && $current->laCustomer(), 403);
            $previous = DB::table('lich_su_hop_nhat_gio_hang')->where($identity)->lockForUpdate()->first();
            if ($previous) {
                if (! hash_equals($previous->payload_hash, $hash)) {
                    throw new BusinessException('Nội dung giỏ khác lần hợp nhất trước.', 'MERGE_CONFLICT', 409);
                }
                $saved = json_decode($previous->result_snapshot, true, 512, JSON_THROW_ON_ERROR);

                return new MergeResult($saved['cartId'], $saved['changedLines'], $saved['warnings'], true);
            }

            $cart = GioHang::query()->where('user_id', $user->id)->lockForUpdate()->first();
            if ($cart === null) {
                $cart = new GioHang;
                $cart->user_id = $user->id;
                $cart->save();
            }

            $existingLines = ChiTietGioHang::query()
                ->where('gio_hang_id', $cart->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('san_pham_id');

            $products = SanPham::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $changedLines = [];
            $warnings = [];

            foreach ($productIds as $productId) {
                $guestQty = (int) ($guestItems[$productId] ?? 0);
                if ($guestQty <= 0) {
                    continue;
                }

                /** @var SanPham|null $product */
                $product = $products->get($productId);

                if (! self::visible($product)) {
                    $warnings[] = "Sản phẩm #{$productId} hiện không còn kinh doanh nên đã được bỏ qua.";

                    continue;
                }

                $stock = (int) $product->so_luong_ton;
                if ($stock <= 0) {
                    $warnings[] = "Sản phẩm \"{$product->ten}\" đã hết hàng nên không thể thêm vào giỏ.";

                    continue;
                }

                /** @var ChiTietGioHang|null $line */
                $line = $existingLines->get($productId);
                $oldQty = $line ? (int) $line->so_luong : 0;
                $desiredQty = $oldQty + $guestQty;
                $finalQty = min($desiredQty, $stock);

                if ($finalQty < $desiredQty) {
                    $warnings[] = "Sản phẩm \"{$product->ten}\" được điều chỉnh về tối đa {$stock} theo tồn kho hiện tại.";
                }

                if ($line === null) {
                    $line = new ChiTietGioHang;
                    $line->gio_hang_id = $cart->id;
                    $line->san_pham_id = $productId;
                }

                $line->so_luong = $finalQty;
                $this->saveLine($line);

                $changedLines[] = [
                    'san_pham_id' => $productId,
                    'so_luong_cu' => $oldQty,
                    'so_luong_moi' => $finalQty,
                ];
            }

            $merged = new MergeResult($cart->id, $changedLines, $warnings, false);
            DB::table('lich_su_hop_nhat_gio_hang')->insert($identity + [
                'payload_hash' => $hash, 'created_at' => now(),
                'result_snapshot' => json_encode($merged, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ]);

            return $merged;
        });

        DB::afterCommit(function () use ($session, $mergeToken, $guestItems) {
            if ($session->get(self::SESSION_MERGE_TOKEN_KEY) === $mergeToken && $this->readGuestItems($session) === $guestItems) {
                $session->forget([self::SESSION_GUEST_CART_KEY, self::SESSION_MERGE_TOKEN_KEY]);
            }
        });

        return $result;
    }

    /**
     * Lấy chi tiết giỏ hàng hiện tại (Guest hoặc Customer) kèm tính toán giảm giá.
     *
     * @return array<string, mixed>
     */
    public function layThongTinGioHang(?User $user, Session $session): array
    {
        $this->ensureNotAdmin($user);

        $items = [];
        $warnings = [];
        $cartId = null;

        if ($user !== null) {
            $cart = GioHang::query()->where('user_id', $user->id)->first();
            $cartId = $cart?->id;

            if ($cart !== null) {
                $lines = ChiTietGioHang::query()
                    ->with('sanPham.danhMuc')
                    ->where('gio_hang_id', $cart->id)
                    ->orderBy('id')
                    ->get();

                foreach ($lines as $line) {
                    $product = $line->sanPham;
                    if (! self::visible($product)) {
                        $items[] = $this->unavailable($line->id, $line->san_pham_id, $line->so_luong);
                        $warnings[] = 'Hãy xóa sản phẩm không còn bán.';

                        continue;
                    }

                    $tonKho = (int) $product->so_luong_ton;
                    if ((int) $line->so_luong > $tonKho) {
                        $warnings[] = "Sản phẩm \"{$product->ten}\" vượt tồn kho hiện tại ({$tonKho}).";
                    }

                    $donGia = (int) $product->gia_ban;
                    $soLuong = (int) $line->so_luong;
                    $items[] = [
                        'id' => $line->id,
                        'san_pham_id' => $product->id,
                        'ma_san_pham' => $product->ma_san_pham,
                        'ten' => $product->ten,
                        'slug' => $product->slug,
                        'hinh_anh' => $product->hinh_anh,
                        'don_gia' => $donGia,
                        'so_luong' => $soLuong,
                        'so_luong_ton' => $tonKho,
                        'thanh_tien' => $donGia * $soLuong,
                        'hop_le' => $tonKho > 0 && $soLuong <= $tonKho,
                    ];
                }
            }
        } else {
            $guestItems = $this->readGuestItems($session);
            if ($guestItems !== []) {
                $products = SanPham::query()
                    ->with('danhMuc')
                    ->whereIn('id', array_keys($guestItems))
                    ->get()
                    ->keyBy('id');

                foreach ($guestItems as $productId => $qty) {
                    /** @var SanPham|null $product */
                    $product = $products->get($productId);
                    if (! self::visible($product)) {
                        $items[] = $this->unavailable($productId, $productId, $qty);
                        $warnings[] = "Sản phẩm #{$productId} không còn hoạt động.";

                        continue;
                    }

                    $tonKho = (int) $product->so_luong_ton;
                    if ($qty > $tonKho) {
                        $warnings[] = "Sản phẩm \"{$product->ten}\" vượt tồn kho hiện tại ({$tonKho}).";
                    }

                    $donGia = (int) $product->gia_ban;
                    $items[] = [
                        'id' => $productId,
                        'san_pham_id' => $product->id,
                        'ma_san_pham' => $product->ma_san_pham,
                        'ten' => $product->ten,
                        'slug' => $product->slug,
                        'hinh_anh' => $product->hinh_anh,
                        'don_gia' => $donGia,
                        'so_luong' => $qty,
                        'so_luong_ton' => $tonKho,
                        'thanh_tien' => $donGia * $qty,
                        'hop_le' => $tonKho > 0 && $qty <= $tonKho,
                    ];
                }
            }
        }

        $tongTienHang = array_sum(array_column($items, 'thanh_tien'));
        $tongSoLuong = array_sum(array_column($items, 'so_luong'));

        $discountData = $user !== null
            ? $this->tinhToanMaGiamGia($user, $session, $tongTienHang)
            : [
                'coupons' => [],
                'giam_gia_phan_tram' => 0,
                'giam_gia_co_dinh' => 0,
                'tong_giam_gia' => 0,
                'coupon_warnings' => [],
            ];

        $warnings = array_values(array_unique(array_merge($warnings, $discountData['coupon_warnings'])));

        return [
            'cart_id' => $cartId,
            'items' => $items,
            'tong_so_luong' => $tongSoLuong,
            'tong_tien_hang' => $tongTienHang,
            'coupons' => $discountData['coupons'],
            'giam_gia_phan_tram' => $discountData['giam_gia_phan_tram'],
            'giam_gia_co_dinh' => $discountData['giam_gia_co_dinh'],
            'tong_giam_gia' => $discountData['tong_giam_gia'],
            'tam_tinh_sau_giam' => max(0, $tongTienHang - $discountData['tong_giam_gia']),
            'warnings' => $warnings,
        ];
    }

    /**
     * Thêm sản phẩm vào giỏ hàng (không giữ tồn kho).
     *
     * @return array<string, mixed>
     */
    public function themSanPham(?User $user, Session $session, int $sanPhamId, int $soLuong): array
    {
        $this->ensureNotAdmin($user);

        if ($soLuong <= 0) {
            throw new BusinessException('Số lượng sản phẩm phải lớn hơn 0.', 'VALIDATION_ERROR', 422);
        }

        /** @var SanPham|null $product */
        $product = SanPham::query()->find($sanPhamId);
        if (! self::visible($product)) {
            throw new BusinessException('Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.', 'NOT_FOUND', 404);
        }

        $tonKho = (int) $product->so_luong_ton;
        if ($tonKho <= 0) {
            throw new BusinessException("Sản phẩm \"{$product->ten}\" hiện đã hết hàng.", 'INSUFFICIENT_STOCK', 409);
        }

        if ($user !== null) {
            DB::transaction(function () use ($user, $sanPhamId, $soLuong): void {
                User::lockForUpdate()->findOrFail($user->id);
                $cart = GioHang::query()->where('user_id', $user->id)->lockForUpdate()->first();
                if ($cart === null) {
                    $cart = new GioHang;
                    $cart->user_id = $user->id;
                    $cart->save();
                }

                $line = ChiTietGioHang::query()
                    ->where('gio_hang_id', $cart->id)
                    ->where('san_pham_id', $sanPhamId)
                    ->lockForUpdate()
                    ->first();

                $current = SanPham::lockForUpdate()->find($sanPhamId);
                if (! self::visible($current)) {
                    throw new BusinessException('Sản phẩm không còn bán.', 'PRODUCT_UNAVAILABLE', 409);
                }
                $tonKho = (int) $current->so_luong_ton;
                $soLuongMoi = ($line ? (int) $line->so_luong : 0) + $soLuong;
                if ($soLuongMoi > $tonKho) {
                    throw new BusinessException(
                        "Tổng số lượng vượt quá tồn kho hiện có ({$tonKho}).",
                        'INSUFFICIENT_STOCK',
                        409
                    );
                }

                if ($line === null) {
                    $line = new ChiTietGioHang;
                    $line->gio_hang_id = $cart->id;
                    $line->san_pham_id = $sanPhamId;
                }

                $line->so_luong = $soLuongMoi;
                $this->saveLine($line);
            }, attempts: 3);
        } else {
            $guestItems = $this->readGuestItems($session);
            $soLuongMoi = ($guestItems[$sanPhamId] ?? 0) + $soLuong;
            if ($soLuongMoi > $tonKho) {
                throw new BusinessException(
                    "Tổng số lượng vượt quá tồn kho hiện có ({$tonKho}).",
                    'INSUFFICIENT_STOCK',
                    409
                );
            }

            $guestItems[$sanPhamId] = $soLuongMoi;
            $session->put([self::SESSION_GUEST_CART_KEY => $guestItems, self::SESSION_MERGE_TOKEN_KEY => (string) Str::uuid()]);

        }

        return $this->layThongTinGioHang($user, $session);
    }

    /**
     * Cập nhật số lượng một dòng trong giỏ (kiểm tra ownership).
     *
     * @return array<string, mixed>
     */
    public function capNhatSoLuong(?User $user, Session $session, int $lineId, int $soLuong): array
    {
        $this->ensureNotAdmin($user);

        if ($soLuong <= 0) {
            throw new BusinessException('Số lượng cập nhật phải lớn hơn 0.', 'VALIDATION_ERROR', 422);
        }

        if ($user !== null) {
            DB::transaction(function () use ($user, $lineId, $soLuong): void {
                $cart = GioHang::query()->where('user_id', $user->id)->lockForUpdate()->first();
                if ($cart === null) {
                    throw new BusinessException('Không tìm thấy giỏ hàng.', 'NOT_FOUND', 404);
                }

                /** @var ChiTietGioHang|null $line */
                $line = ChiTietGioHang::query()
                    ->with('sanPham')
                    ->where('id', $lineId)
                    ->where('gio_hang_id', $cart->id)
                    ->lockForUpdate()->first();

                if ($line === null) {
                    throw new BusinessException('Không tìm thấy sản phẩm trong giỏ hàng của bạn.', 'NOT_FOUND', 404);
                }

                $product = $line->sanPham;
                if (! self::visible($product)) {
                    throw new BusinessException('Sản phẩm không còn kinh doanh.', 'PRODUCT_UNAVAILABLE', 409);
                }

                if ($soLuong > (int) $product->so_luong_ton) {
                    throw new BusinessException(
                        "Sản phẩm \"{$product->ten}\" chỉ còn {$product->so_luong_ton} sản phẩm trong kho.",
                        'INSUFFICIENT_STOCK',
                        409
                    );
                }

                $line->so_luong = $soLuong;
                $this->saveLine($line);
            });
        } else {
            $guestItems = $this->readGuestItems($session);
            if (! isset($guestItems[$lineId])) {
                throw new BusinessException('Không tìm thấy sản phẩm trong giỏ hàng.', 'NOT_FOUND', 404);
            }

            /** @var SanPham|null $product */
            $product = SanPham::query()->find($lineId);
            if (! self::visible($product)) {
                throw new BusinessException('Sản phẩm không còn kinh doanh.', 'PRODUCT_UNAVAILABLE', 409);
            }

            if ($soLuong > (int) $product->so_luong_ton) {
                throw new BusinessException(
                    "Sản phẩm \"{$product->ten}\" chỉ còn {$product->so_luong_ton} sản phẩm trong kho.",
                    'INSUFFICIENT_STOCK',
                    409
                );
            }

            $guestItems[$lineId] = $soLuong;
            $session->put([self::SESSION_GUEST_CART_KEY => $guestItems, self::SESSION_MERGE_TOKEN_KEY => (string) Str::uuid()]);
        }

        return $this->layThongTinGioHang($user, $session);
    }

    /**
     * Xóa một dòng khỏi giỏ hàng (kiểm tra ownership).
     */
    public function xoaDong(?User $user, Session $session, int $lineId): void
    {
        $this->ensureNotAdmin($user);

        if ($user !== null) {
            $cart = GioHang::query()->where('user_id', $user->id)->first();
            if ($cart === null) {
                throw new BusinessException('Không tìm thấy sản phẩm trong giỏ hàng.', 'NOT_FOUND', 404);
            }

            $deleted = ChiTietGioHang::query()
                ->where('id', $lineId)
                ->where('gio_hang_id', $cart->id)
                ->delete();

            if ($deleted === 0) {
                throw new BusinessException('Không tìm thấy sản phẩm trong giỏ hàng của bạn.', 'NOT_FOUND', 404);
            }

            return;
        }

        $guestItems = $this->readGuestItems($session);
        if (! isset($guestItems[$lineId])) {
            throw new BusinessException('Không tìm thấy sản phẩm trong giỏ hàng.', 'NOT_FOUND', 404);
        }

        unset($guestItems[$lineId]);
        $session->put([self::SESSION_GUEST_CART_KEY => $guestItems, self::SESSION_MERGE_TOKEN_KEY => (string) Str::uuid()]);
    }

    /**
     * Áp dụng mã giảm giá vào session của Customer (tối đa 2 mã khác loại: 1 phần trăm + 1 cố định).
     *
     * @return array<string, mixed>
     */
    public function apDungMaGiamGia(User $user, Session $session, string $rawCode): array
    {
        $this->ensureNotAdmin($user);

        $code = Str::upper(trim($rawCode));
        if ($code === '') {
            throw new BusinessException('Vui lòng nhập mã giảm giá.', 'VALIDATION_ERROR', 422);
        }

        $cartSummary = $this->layThongTinGioHang($user, $session);
        $tongTienHang = (int) $cartSummary['tong_tien_hang'];
        if ($tongTienHang <= 0) {
            throw new BusinessException('Giỏ hàng đang trống, chưa thể áp dụng mã giảm giá.', 'EMPTY_CART', 422);
        }

        /** @var MaGiamGia|null $coupon */
        $coupon = MaGiamGia::query()->where('ma', $code)->first();
        if ($coupon === null) {
            throw new BusinessException('Mã giảm giá không tồn tại.', 'COUPON_NOT_FOUND', 404);
        }

        $this->validateCouponEligibility($coupon, $user, $tongTienHang);

        $appliedIds = $this->readAppliedCouponIds($session);
        if (in_array($coupon->id, $appliedIds, true)) {
            throw new BusinessException("Mã \"{$coupon->ma}\" đã được áp dụng trong giỏ hàng.", 'COUPON_ALREADY_APPLIED', 409);
        }

        $existingCoupons = MaGiamGia::query()->whereIn('id', $appliedIds)->get();
        if ($existingCoupons->count() >= 2) {
            throw new BusinessException(
                'Mỗi đơn hàng chỉ được áp dụng tối đa 2 mã giảm giá (1 phần trăm và 1 cố định).',
                'COUPON_LIMIT_EXCEEDED',
                422
            );
        }

        foreach ($existingCoupons as $existing) {
            if ($existing->loai_giam_gia === $coupon->loai_giam_gia) {
                throw new BusinessException(
                    'Không thể áp dụng hai mã giảm giá cùng loại. Hãy gỡ mã hiện tại trước khi đổi mã mới.',
                    'DUPLICATE_COUPON_TYPE',
                    422
                );
            }
        }

        $appliedIds[] = $coupon->id;
        $session->put(self::SESSION_COUPONS_KEY, array_values(array_unique($appliedIds)));

        return $this->layThongTinGioHang($user, $session);
    }

    /**
     * Gỡ bỏ mã giảm giá đã áp dụng khỏi giỏ hàng (không làm thay đổi lịch sử sử dụng).
     */
    public function boMaGiamGia(User $user, Session $session, int $couponId): void
    {
        $this->ensureNotAdmin($user);

        $appliedIds = $this->readAppliedCouponIds($session);
        if (! in_array($couponId, $appliedIds, true)) {
            throw new BusinessException('Mã giảm giá không nằm trong danh sách đang áp dụng.', 'NOT_FOUND', 404);
        }

        $remaining = array_values(array_filter($appliedIds, fn (int $id) => $id !== $couponId));
        $session->put(self::SESSION_COUPONS_KEY, $remaining);
    }

    /**
     * Kiểm tra điều kiện hợp lệ của một mã giảm giá đối với user và giá trị đơn hàng.
     */
    public function validateCouponEligibility(MaGiamGia $coupon, User $user, int $tongTienHang, bool $locking = false): void
    {
        $now = now();

        if ($coupon->trang_thai !== 'hoat_dong') {
            throw new BusinessException("Mã \"{$coupon->ma}\" hiện đã tạm khóa.", 'COUPON_INACTIVE', 422);
        }

        if ($coupon->bat_dau_at !== null && $now->lt($coupon->bat_dau_at)) {
            throw new BusinessException("Mã \"{$coupon->ma}\" chưa đến thời gian áp dụng.", 'COUPON_NOT_STARTED', 422);
        }

        if ($coupon->ket_thuc_at !== null && $now->gte($coupon->ket_thuc_at)) {
            throw new BusinessException("Mã \"{$coupon->ma}\" đã hết hạn sử dụng.", 'COUPON_EXPIRED', 422);
        }

        if ($tongTienHang < (int) $coupon->gia_tri_don_toi_thieu) {
            $minFormatted = number_format((int) $coupon->gia_tri_don_toi_thieu, 0, ',', '.');
            throw new BusinessException(
                "Đơn hàng cần đạt tối thiểu {$minFormatted}đ để dùng mã \"{$coupon->ma}\".",
                'COUPON_MIN_ORDER_NOT_MET',
                422
            );
        }

        // Use current reads after locking E09, even under REPEATABLE READ.
        $usage = SuDungMa::where('ma_giam_gia_id', $coupon->id)
            ->whereIn('trang_thai', [TrangThaiSuDungMa::GIU_CHO->value, TrangThaiSuDungMa::DA_SU_DUNG->value]);
        if ($locking) {
            $usage->lockForUpdate();
        }
        $alreadyUsedByUser = (clone $usage)->where('user_id', $user->id)->first(['id']) !== null;

        if ($alreadyUsedByUser) {
            throw new BusinessException("Bạn đã sử dụng mã \"{$coupon->ma}\" trước đó.", 'COUPON_ALREADY_USED', 409);
        }

        if ($coupon->gioi_han_su_dung !== null) {
            $usedCount = $locking ? $usage->orderBy('id')->get(['id'])->count() : $usage->count();

            if ($usedCount >= (int) $coupon->gioi_han_su_dung) {
                throw new BusinessException("Mã \"{$coupon->ma}\" đã hết lượt sử dụng.", 'COUPON_OUT_OF_QUOTA', 409);
            }
        }
    }

    /**
     * Tính toán số tiền giảm cho tối đa 2 mã (phần trăm trước, cố định sau; tổng giảm <= tiền hàng).
     *
     * @return array<string, mixed>
     */
    public function tinhToanMaGiamGia(User $user, Session $session, int $tongTienHang): array
    {
        $appliedIds = $this->readAppliedCouponIds($session);
        if ($appliedIds === [] || $tongTienHang <= 0) {
            return [
                'coupons' => [],
                'giam_gia_phan_tram' => 0,
                'giam_gia_co_dinh' => 0,
                'tong_giam_gia' => 0,
                'coupon_warnings' => [],
            ];
        }

        $coupons = MaGiamGia::query()->whereIn('id', $appliedIds)->get();
        $validCoupons = [];
        $validIds = [];
        $warnings = [];

        foreach ($coupons as $coupon) {
            try {
                $this->validateCouponEligibility($coupon, $user, $tongTienHang);
                $validCoupons[] = $coupon;
                $validIds[] = $coupon->id;
            } catch (BusinessException $e) {
                $warnings[] = $e->getMessage();
            }
        }

        if (count($validIds) !== count($appliedIds)) {
            $session->put(self::SESSION_COUPONS_KEY, $validIds);
        }

        [$giamPhanTram,$giamCoDinh,$snapshots] = CouponCalculator::calculate($tongTienHang, $validCoupons);
        $details = [];
        foreach ($snapshots as $snapshot) {
            $coupon = $snapshot['coupon'];
            $coSoTinhGiam = $snapshot['co_so_tinh_giam'];
            $soTienGiam = $snapshot['so_tien_giam'];
            $details[] = [
                'id' => $coupon->id,
                'ma' => $coupon->ma,
                'ten' => $coupon->ten,
                'loai_giam_gia' => $coupon->loai_giam_gia->value,
                'gia_tri' => (int) $coupon->gia_tri,
                'giam_toi_da' => $coupon->giam_toi_da !== null ? (int) $coupon->giam_toi_da : null,
                'co_so_tinh_giam' => $coSoTinhGiam,
                'so_tien_giam' => $soTienGiam,
            ];
        }

        return [
            'coupons' => $details,
            'giam_gia_phan_tram' => $giamPhanTram,
            'giam_gia_co_dinh' => $giamCoDinh,
            'tong_giam_gia' => $giamPhanTram + $giamCoDinh,
            'coupon_warnings' => $warnings,
        ];
    }

    /** @return array<int, int> */
    private function readGuestItems(Session $session): array
    {
        $raw = $session->get(self::SESSION_GUEST_CART_KEY, []);
        if (! is_array($raw)) {
            return [];
        }

        $normalized = [];
        foreach ($raw as $productId => $qty) {
            $id = (int) $productId;
            $count = (int) $qty;
            if ($id > 0 && $count > 0) {
                $normalized[$id] = ($normalized[$id] ?? 0) + $count;
            }
        }

        ksort($normalized);

        return $normalized;
    }

    /** @return list<int> */
    private function readAppliedCouponIds(Session $session): array
    {
        $raw = $session->get(self::SESSION_COUPONS_KEY, []);
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $raw),
            fn (int $id) => $id > 0
        )));
    }

    public static function visible(?SanPham $product): bool
    {
        return $product?->trang_thai === 'hoat_dong' && $product->danhMuc?->trang_thai === 'hoat_dong';
    }

    private function unavailable(int $id, int $product, int $quantity): array
    {
        return ['id' => $id, 'san_pham_id' => $product, 'ma_san_pham' => '—', 'slug' => null, 'ten' => 'Sản phẩm không còn bán', 'hinh_anh' => null, 'don_gia' => 0, 'so_luong' => $quantity, 'so_luong_ton' => 0, 'thanh_tien' => 0, 'hop_le' => false];
    }

    private function saveLine(ChiTietGioHang $line): void
    {
        // BR66 uses updated_at as a version. Writers hold the line lock.
        // The SQL column stores seconds, so successive edits must advance it.
        if ($line->exists && $line->isDirty('so_luong') && $line->updated_at) {
            $line->updated_at = now()->max($line->updated_at->copy()->addSecond());
        }
        $line->save();
    }

    private function ensureNotAdmin(?User $user): void
    {
        if ($user !== null && (! $user->dangHoatDong() || ! $user->laCustomer())) {
            throw new BusinessException('Tài khoản quản trị không thể sử dụng giỏ hàng.', 'FORBIDDEN', 403);
        }
    }
}
