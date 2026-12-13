<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\TonKhoServiceInterface;
use App\Enums\LoaiBienDongTonKho;
use App\Exceptions\BusinessException;
use App\Models\BienDongTonKho;
use App\Models\ChiTietDon;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TonKhoService implements TonKhoServiceInterface
{
    /**
     * IC06 - Điều chỉnh tồn kho thủ công (Admin) hoặc khởi tạo.
     */
    public function dieuChinh(
        SanPham $product,
        int $delta,
        string $reason,
        User $actor,
        string $businessKey
    ): BienDongTonKho {
        if (blank($businessKey) || $delta === 0) {
            throw new BusinessException('Số lượng điều chỉnh tồn kho phải khác 0.', 'VALIDATION_ERROR', 422);
        }

        if (trim($reason) === '') {
            throw new BusinessException('Vui lòng nhập lý do điều chỉnh tồn kho.', 'VALIDATION_ERROR', 422);
        }

        return DB::transaction(function () use ($product, $delta, $reason, $actor, $businessKey): BienDongTonKho {
            $actor = User::lockForUpdate()->findOrFail($actor->id);
            if (! $actor->laAdmin() || ! $actor->dangHoatDong()) {
                throw new BusinessException('Không có quyền điều chỉnh tồn.', 'FORBIDDEN', 403);
            }
            $locked = SanPham::lockForUpdate()->findOrFail($product->id);
            $existing = BienDongTonKho::where('ma_nghiep_vu', $businessKey)->lockForUpdate()->first();
            if ($existing) {
                if ($existing->san_pham_id != $product->id || $existing->nguoi_thuc_hien_id != $actor->id || $existing->so_luong_thay_doi != $delta || $existing->ly_do !== $reason) {
                    throw new BusinessException('Khác nội dung điều chỉnh.', 'IDEMPOTENCY_CONFLICT', 409);
                }

                return $existing;
            }
            $tonTruoc = (int) $locked->so_luong_ton;
            $tonSau = $tonTruoc + $delta;

            if ($tonSau < 0 || $tonSau > 1_000_000_000) {
                throw new BusinessException(
                    "Tồn kho của sản phẩm \"{$locked->ten}\" không đủ hoặc vượt giới hạn cho phép.",
                    'INSUFFICIENT_STOCK',
                    409
                );
            }

            $locked->so_luong_ton = $tonSau;
            $locked->save();

            $log = new BienDongTonKho;
            $log->san_pham_id = $locked->id;
            $log->chi_tiet_don_hang_id = null;
            $log->loai_bien_dong = LoaiBienDongTonKho::DIEU_CHINH;
            $log->so_luong_thay_doi = $delta;
            $log->ton_truoc = $tonTruoc;
            $log->ton_sau = $tonSau;
            $log->ly_do = $reason;
            $log->nguoi_thuc_hien_id = $actor->id;
            $log->ma_nghiep_vu = $businessKey;
            $log->save();

            return $log;
        });
    }

    /**
     * Trừ tồn kho khi tạo đơn hàng (bắt buộc gọi bên trong transaction đang lock sản phẩm).
     */
    public function truTonBanHang(
        SanPham $lockedProduct,
        ChiTietDon $chiTietDon,
        ?User $actor,
        string $businessKey
    ): BienDongTonKho {
        $existing = BienDongTonKho::query()
            ->where('chi_tiet_don_hang_id', $chiTietDon->id)
            ->where('loai_bien_dong', LoaiBienDongTonKho::BAN_HANG->value)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $soLuong = (int) $chiTietDon->so_luong;
        $tonTruoc = (int) $lockedProduct->so_luong_ton;
        $tonSau = $tonTruoc - $soLuong;

        if ($tonSau < 0) {
            throw new BusinessException(
                "Sản phẩm \"{$lockedProduct->ten}\" chỉ còn {$tonTruoc} sản phẩm trong kho.",
                'INSUFFICIENT_STOCK',
                409
            );
        }

        $lockedProduct->so_luong_ton = $tonSau;
        $lockedProduct->save();

        $log = new BienDongTonKho;
        $log->san_pham_id = $lockedProduct->id;
        $log->chi_tiet_don_hang_id = $chiTietDon->id;
        $log->loai_bien_dong = LoaiBienDongTonKho::BAN_HANG;
        $log->so_luong_thay_doi = -$soLuong;
        $log->ton_truoc = $tonTruoc;
        $log->ton_sau = $tonSau;
        $log->ly_do = "Xuất bán cho đơn hàng #{$chiTietDon->don_hang_id}";
        $log->nguoi_thuc_hien_id = $actor?->id;
        $log->ma_nghiep_vu = $businessKey;
        $log->save();

        return $log;
    }

    /**
     * Hoàn tồn kho đúng một lần cho từng dòng chi tiết đơn khi hủy/trả hàng (gọi trong transaction đã lock sản phẩm).
     */
    public function hoanTonDonHang(
        SanPham $lockedProduct,
        ChiTietDon $chiTietDon,
        ?User $actor,
        string $reason,
        string $businessKey
    ): BienDongTonKho {
        $existing = BienDongTonKho::query()
            ->where('chi_tiet_don_hang_id', $chiTietDon->id)
            ->where('loai_bien_dong', LoaiBienDongTonKho::HOAN_TON->value)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $soLuong = (int) $chiTietDon->so_luong;
        $tonTruoc = (int) $lockedProduct->so_luong_ton;
        $tonSau = $tonTruoc + $soLuong;

        $lockedProduct->so_luong_ton = $tonSau;
        $lockedProduct->save();

        $log = new BienDongTonKho;
        $log->san_pham_id = $lockedProduct->id;
        $log->chi_tiet_don_hang_id = $chiTietDon->id;
        $log->loai_bien_dong = LoaiBienDongTonKho::HOAN_TON;
        $log->so_luong_thay_doi = $soLuong;
        $log->ton_truoc = $tonTruoc;
        $log->ton_sau = $tonSau;
        $log->ly_do = $reason;
        $log->nguoi_thuc_hien_id = $actor?->id;
        $log->ma_nghiep_vu = $businessKey;
        $log->save();

        return $log;
    }
}
