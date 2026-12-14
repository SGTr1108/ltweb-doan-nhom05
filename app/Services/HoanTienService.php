<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\HoanTienServiceInterface;
use App\DTOs\RefundReason;
use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDonHang;
use App\Enums\TrangThaiGiaoDich;
use App\Enums\TrangThaiHoanTien as Status;
use App\Enums\TrangThaiThanhToan;
use App\Exceptions\BusinessException;
use App\Jobs\XuLyHoanTien;
use App\Models\DonHang;
use App\Models\GiaoDichThanhToan as Receipt;
use App\Models\HoanTien;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class HoanTienService implements HoanTienServiceInterface
{
    public function __construct(private MoMoGateway $gateway)
    {
    }

    public function taoYeuCau(Receipt $transaction, RefundReason $reason, int $amount, string $businessKey, ?User $actor): HoanTien
    {
        // IC04 receives a stable event key from the calling service, never the API17 token.
        abort_if(str_starts_with(strtolower($businessKey), 'admin-refund:'), 409);

        return $this->reserve($transaction, $reason, $amount, $businessKey, $actor);
    }

    public function confirm(Receipt $transaction, string $token, int $amount, string $description, User $actor): HoanTien
    {
        $operation = RefundOperation::verify($token, $transaction->id, $actor->id);
        $reason = new RefundReason($transaction->ly_do_bat_thuong ?: 'huy_don', $description);

        return $this->reserve($transaction, $reason, $amount, $operation->key, $actor, $operation->expiresAt);
    }

    private function reserve(
        Receipt $transaction,
        RefundReason $reason,
        int $amount,
        string $businessKey,
        ?User $actor,
        ?int $expiresAt = null
    ): HoanTien {
        abort_if($actor && (! $actor->laAdmin() || ! $actor->dangHoatDong()), 403);
        abort_if(! $transaction->exists || $amount <= 0 || blank($businessKey) || mb_strlen($businessKey) > 100
            || blank($reason->description) || mb_strlen($reason->description) > 500, 422);

        return DB::transaction(function () use ($transaction, $reason, $amount, $businessKey, $actor, $expiresAt) {
            $order = DonHang::lockForUpdate()->findOrFail($transaction->don_hang_id);
            $receipt = $order->giaoDichThanhToans()->lockForUpdate()->findOrFail($transaction->id);
            $lookup = fn () => HoanTien::where('khoa_nghiep_vu', $businessKey)->lockForUpdate()->first();
            $replay = function (HoanTien $existing) use ($businessKey, $receipt, $amount, $reason, $actor) {
                abort_if($existing->khoa_nghiep_vu !== $businessKey
                    || $existing->giao_dich_thanh_toan_id !== $receipt->id
                    || $existing->so_tien_yeu_cau !== $amount || $existing->loai_ly_do !== $reason->type
                    || $existing->ly_do !== $reason->description || $existing->nguoi_yeu_cau_id !== $actor?->id, 409);

                return $existing;
            };
            if ($existing = $lookup()) {
                return $replay($existing);
            }
            if ($expiresAt !== null && now()->timestamp >= $expiresAt) {
                throw new BusinessException('Mã thao tác đã hết hạn.', 'REFUND_OPERATION_EXPIRED', 422);
            }

            abort_unless($this->eligible($order, $receipt, $reason->type), 409);
            $remaining = $receipt->so_tien_thuc_thu;
            foreach ($receipt->hoanTiens()->lockForUpdate()->get() as $row) {
                $remaining -= $row->trang_thai === Status::THAT_BAI ? $row->so_tien_da_hoan : $row->so_tien_yeu_cau;
            }
            abort_if($amount > $remaining, 409);
            // Keep out-of-range abnormal receipts for manual review, never issue an invalid POST.
            $bankTransfer = $receipt->phuong_thuc === PhuongThucThanhToan::VIETQR;
            $manual = $bankTransfer || $amount < 1000 || $amount > 50000000;
            abort_if(! $bankTransfer && $manual && $reason->type === 'huy_don', 422);
            $attributes = [
                'giao_dich_thanh_toan_id' => $receipt->id,
                'ma_hoan_tien' => (string) Str::uuid(), 'ma_yeu_cau' => (string) Str::uuid(),
                'khoa_nghiep_vu' => $businessKey, 'so_tien_yeu_cau' => $amount,
                'loai_ly_do' => $reason->type, 'ly_do' => $reason->description,
                'nguoi_yeu_cau_id' => $actor?->id, 'yeu_cau_luc' => now(),
                'trang_thai' => $manual ? Status::CAN_DOI_SOAT : Status::CHO_XU_LY,
                'ma_ket_qua' => $bankTransfer ? 'SEPAY_MANUAL' : ($manual ? 'OUTSIDE_GATEWAY_LIMITS' : null),
            ];
            try {
                $refund = HoanTien::forceCreate($attributes);
            } catch (UniqueConstraintViolationException $e) {
                // Never treat a collision on a gateway ID as proof of a replay.
                return $replay($lookup() ?? throw $e);
            }
            if ($order->giao_dich_duoc_chap_nhan_id === $receipt->id) {
                $order->trang_thai_thanh_toan = TrangThaiThanhToan::CHO_HOAN_TIEN;
                $order->save();
            }

            // The durable row is also polled if dispatch is interrupted or the queue is synchronous.
            if (! $manual && config('queue.default') !== 'sync') {
                DB::afterCommit(fn () => XuLyHoanTien::dispatch($refund->id));
            }

            return $refund;
        });
    }

    private function eligible(DonHang $order, Receipt $receipt, string $reason): bool
    {
        if ($order->phuong_thuc_thanh_toan === PhuongThucThanhToan::VIETQR) {
            return $reason === 'huy_don' && $order->trang_thai === TrangThaiDonHang::DA_HUY
                && $receipt->phuong_thuc === PhuongThucThanhToan::VIETQR
                && $receipt->trang_thai === TrangThaiGiaoDich::THANH_CONG
                && $receipt->nguon_xac_minh === 'sepay' && $receipt->xac_minh_luc
                && $receipt->so_tien_thuc_thu === $order->tong_thanh_toan
                && $order->giao_dich_duoc_chap_nhan_id === $receipt->id;
        }
        if ($order->phuong_thuc_thanh_toan !== PhuongThucThanhToan::MOMO
            || $receipt->phuong_thuc !== PhuongThucThanhToan::MOMO
            || ! $receipt->xac_minh_luc || ! $receipt->thanh_cong_luc || $receipt->so_tien_thuc_thu <= 0
            || ! in_array($receipt->nguon_xac_minh, ['ipn', 'doi_soat'], true)
            || ! filter_var($receipt->ma_giao_dich_doi_tac, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            return false;
        }

        if ($reason === 'sai_so_tien') {
            return $receipt->trang_thai === TrangThaiGiaoDich::CAN_DOI_SOAT
                && $receipt->ly_do_bat_thuong === $reason && $order->giao_dich_duoc_chap_nhan_id !== $receipt->id;
        }
        if ($receipt->trang_thai !== TrangThaiGiaoDich::THANH_CONG) {
            return false;
        }
        if ($order->giao_dich_duoc_chap_nhan_id === $receipt->id) {
            return $reason === 'huy_don' && $order->trang_thai === TrangThaiDonHang::DA_HUY;
        }

        return in_array($reason, ['thanh_cong_muon', 'thanh_toan_trung'], true)
            && $receipt->ly_do_bat_thuong === $reason;
    }

    public function process(int $id): void
    {
        if (DB::transactionLevel() !== 0 || ! $this->gateway->configured(false)) {
            return;
        }
        $claim = $this->locked($id, function (DonHang $order, Receipt $receipt, HoanTien $refund) {
            if ($receipt->phuong_thuc !== PhuongThucThanhToan::MOMO
                || ! $this->eligible($order, $receipt, $refund->loai_ly_do)
                || $refund->so_tien_yeu_cau > $receipt->so_tien_thuc_thu
                || $refund->so_tien_yeu_cau < 1000 || $refund->so_tien_yeu_cau > 50000000) {
                return null;
            }
            // Persist intent BEFORE I/O. After a crash only query the original refund ID.
            $query = $refund->gui_doi_tac_luc !== null;
            $wait = min(30, 2 ** min(5, $refund->so_lan_doi_soat));
            if ($query && ($refund->doi_soat_lan_cuoi_luc ?? $refund->gui_doi_tac_luc)->gt(now()->subMinutes($wait))) {
                return null;
            }
            if ($query) {
                $refund->so_lan_doi_soat++;
                $refund->doi_soat_lan_cuoi_luc = now();
            } else {
                $refund->gui_doi_tac_luc = now();
            }
            $refund->trang_thai = Status::DANG_XU_LY;
            $refund->save();

            return [$refund, $receipt, $query];
        });
        if (! $claim) {
            return;
        }
        [$sent, $original, $query] = $claim;
        $reply = $this->gateway->refund($sent, $original, $query);
        $this->locked($id, function (DonHang $order, Receipt $receipt, HoanTien $refund) use ($sent, $original, $reply) {
            if (! $this->eligible($order, $receipt, $refund->loai_ly_do)
                || $receipt->so_tien_thuc_thu !== $original->so_tien_thuc_thu
                || $refund->so_lan_doi_soat !== $sent->so_lan_doi_soat
                || $refund->ma_yeu_cau !== $sent->ma_yeu_cau || $refund->ma_hoan_tien !== $sent->ma_hoan_tien
                || $refund->so_tien_yeu_cau !== $sent->so_tien_yeu_cau
                || $receipt->ma_giao_dich_doi_tac !== $original->ma_giao_dich_doi_tac) {
                return;
            }

            $code = $reply['code'] ?? null;
            $refund->ma_ket_qua = $code === null ? null : (string) $code;
            if ($code === 0) {
                $refund->trang_thai = Status::THANH_CONG;
                $refund->so_tien_da_hoan = $refund->so_tien_yeu_cau;
                $refund->ma_hoan_tien_doi_tac = $reply['reference'];
                $refund->hoan_thanh_luc = $refund->xac_minh_luc = now();
            } elseif (in_array($code, [1080, 1088], true)) {
                $refund->trang_thai = Status::THAT_BAI;
                $refund->xac_minh_luc = now();
            } else {
                // 1081 may mean an earlier refund already exists. Retain the reservation.
                $refund->trang_thai = Status::CAN_DOI_SOAT;
            }
            $refund->save();
            if ($code === 0 && $order->giao_dich_duoc_chap_nhan_id === $receipt->id
                && (int) $receipt->hoanTiens()->thanhCong()->sum('so_tien_da_hoan') === $receipt->so_tien_thuc_thu) {
                $order->trang_thai_thanh_toan = TrangThaiThanhToan::DA_HOAN_TIEN;
                $order->save();
            }
        });
    }

    private function locked(int $id, callable $action): mixed
    {
        $row = HoanTien::with('giaoDichThanhToan')->findOrFail($id);

        return DB::transaction(function () use ($row, $action) {
            $order = DonHang::lockForUpdate()->findOrFail($row->giaoDichThanhToan->don_hang_id);
            $receipt = $order->giaoDichThanhToans()->lockForUpdate()->findOrFail($row->giao_dich_thanh_toan_id);
            $refund = $receipt->hoanTiens()->lockForUpdate()->findOrFail($row->id);
            if (in_array($refund->trang_thai, [Status::THANH_CONG, Status::THAT_BAI], true)) {
                return null;
            }

            return $action($order, $receipt, $refund);
        });
    }
}
