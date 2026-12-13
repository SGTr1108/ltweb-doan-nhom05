<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\DonHangServiceInterface;
use App\Contracts\HoanTienServiceInterface;
use App\Contracts\ThanhToanServiceInterface;
use App\DTOs\PaymentInitResult;
use App\DTOs\RefundReason;
use App\DTOs\VerifiedGatewayResult;
use App\Enums\PhuongThucThanhToan as Method;
use App\Enums\TrangThaiDonHang as OrderStatus;
use App\Enums\TrangThaiGiaoDich as Attempt;
use App\Enums\TrangThaiThanhToan as Payment;
use App\Models\DonHang;
use App\Models\GiaoDichThanhToan as Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ThanhToanService implements ThanhToanServiceInterface
{
    private const FAILED = [1001, 1002, 1003, 1004, 1005, 1006, 1007, 1017, 1026];

    public function __construct(private MoMoGateway $gateway) {}

    public function khoiTaoMoMo(DonHang $order): PaymentInitResult
    {
        $owner = auth()->user();
        abort_unless($owner?->laCustomer() && $owner->dangHoatDong(), 403);
        abort_if(! $order->exists || DB::transactionLevel() !== 0, 409);

        $reserved = DB::transaction(function () use ($order, $owner) {
            $locked = DonHang::cuaUser($owner->id)->lockForUpdate()->findOrFail($order->id);
            abort_unless($this->payable($locked) && $locked->tong_thanh_toan >= 1000
                && $locked->tong_thanh_toan <= 50000000, 409);

            $existing = $locked->giaoDichThanhToans()->where('phuong_thuc', 'momo')
                ->whereNotIn('trang_thai', ['that_bai', 'het_han'])->latest('id')->lockForUpdate()->first();
            if ($existing) {
                abort_if($existing->so_tien_yeu_cau !== $locked->tong_thanh_toan
                    || $existing->het_han_luc?->isPast() || $existing->so_tien_thuc_thu > 0, 409);

                return $this->result($existing);
            }

            abort_unless($this->gateway->configured(), 503);
            $locked->het_han_thanh_toan_at ??= now()->addMinutes(15);
            $locked->trang_thai_thanh_toan = Payment::DANG_XU_LY;
            $locked->save();

            return Transaction::forceCreate([
                'don_hang_id' => $locked->id,
                'ma_giao_dich' => (string) Str::uuid(),
                'ma_yeu_cau' => (string) Str::uuid(),
                'ma_don_cong_thanh_toan' => (string) Str::uuid(),
                'phuong_thuc' => Method::MOMO,
                'so_tien_yeu_cau' => $locked->tong_thanh_toan,
                'het_han_luc' => $locked->het_han_thanh_toan_at,
            ]);
        });

        if ($reserved instanceof PaymentInitResult) {
            return $reserved;
        }

        $reply = $this->gateway->create($reserved);

        return DB::transaction(function () use ($reserved, $reply) {
            $order = DonHang::lockForUpdate()->findOrFail($reserved->don_hang_id);
            $attempt = $order->giaoDichThanhToans()->lockForUpdate()->findOrFail($reserved->id);
            // IPN may have arrived while create was in flight.
            if ($attempt->trang_thai === Attempt::KHOI_TAO) {
                $code = $reply['code'] ?? null;
                $attempt->ma_ket_qua = $code === null ? null : (string) $code;
                if (! $this->payable($order) || $order->tong_thanh_toan !== $attempt->so_tien_yeu_cau) {
                    $attempt->trang_thai = Attempt::CAN_DOI_SOAT;
                } elseif ($code === 0) {
                    $attempt->trang_thai = Attempt::DANG_XU_LY;
                    $attempt->url_thanh_toan = $reply['url'];
                } elseif (in_array($code, self::FAILED, true)) {
                    $attempt->trang_thai = Attempt::THAT_BAI;
                    $order->trang_thai_thanh_toan = Payment::THAT_BAI;
                    $order->save();
                } else {
                    $attempt->trang_thai = Attempt::CAN_DOI_SOAT;
                }
                $attempt->save();
            }

            return $this->result($attempt);
        });
    }

    private function payable(DonHang $order): bool
    {
        return $order->phuong_thuc_thanh_toan === Method::MOMO
            && $order->trang_thai === OrderStatus::CHO_XAC_NHAN
            && ! $order->giao_dich_duoc_chap_nhan_id
            && ! $order->het_han_thanh_toan_at?->isPast()
            && in_array($order->trang_thai_thanh_toan, [
                Payment::CHUA_THANH_TOAN, Payment::DANG_XU_LY, Payment::THAT_BAI,
            ], true);
    }

    private function result(Transaction $attempt): PaymentInitResult
    {
        $url = $attempt->trang_thai === Attempt::DANG_XU_LY && $this->gateway->safeUrl($attempt->url_thanh_toan)
            ? $attempt->url_thanh_toan : null;

        return new PaymentInitResult(
            $attempt->id,
            $attempt->trang_thai,
            $url,
            $attempt->trang_thai === Attempt::THAT_BAI,
            match ($attempt->trang_thai) {
                Attempt::CAN_DOI_SOAT => 'MOMO_UNCONFIRMED',
                Attempt::THAT_BAI => 'MOMO_FAILED',
                default => null,
            }
        );
    }

    public function notify(array $body): int
    {
        if (! $this->gateway->verifyNotification($body)) {
            return 400;
        }

        return $this->applyVerified($body, 'ipn');
    }

    public function reconcile(int $id): bool
    {
        if (DB::transactionLevel() !== 0 || ! $this->gateway->configured(false)) {
            return false;
        }

        $attempt = Transaction::where('phuong_thuc', 'momo')->find($id);
        if (! $attempt || ! $attempt->ma_don_cong_thanh_toan || $attempt->so_tien_thuc_thu > 0
            || $attempt->trang_thai === Attempt::THANH_CONG) {
            return false;
        }

        $reply = $this->gateway->query($attempt);
        if ($reply && (in_array($reply['resultCode'], self::FAILED, true) || $reply['resultCode'] === 0)) {
            return $this->applyVerified($reply, 'doi_soat') === 204 && $reply['resultCode'] !== 0;
        }

        DB::transaction(function () use ($attempt, $reply) {
            $order = DonHang::lockForUpdate()->findOrFail($attempt->don_hang_id);
            $current = $order->giaoDichThanhToans()->lockForUpdate()->findOrFail($attempt->id);
            if ($current->so_tien_thuc_thu > 0 || $current->trang_thai === Attempt::THANH_CONG
                || $current->so_lan_doi_soat !== $attempt->so_lan_doi_soat) {
                return;
            }
            // An inconclusive follow-up must invalidate older expiry evidence, even
            // if both responses arrived within the same timestamp second.
            if ($current->trang_thai === Attempt::THAT_BAI && $current->nguon_xac_minh === 'doi_soat') {
                $current->trang_thai = Attempt::CAN_DOI_SOAT;
            }
            $current->so_lan_doi_soat++;
            $current->doi_soat_lan_cuoi_luc = now();
            if (! in_array($current->trang_thai, [Attempt::THAT_BAI, Attempt::HET_HAN], true)) {
                $pending = in_array($reply['resultCode'] ?? null, [1000, 7000, 7002, 9000], true);
                $current->trang_thai = $pending ? Attempt::DANG_XU_LY : Attempt::CAN_DOI_SOAT;
            }
            $current->save();
        });

        return false;
    }

    public function checkExpiry(int $id): void
    {
        if (DB::transactionLevel() !== 0) {
            return;
        }
        $order = DonHang::find($id);
        if (! $order || ! $this->expired($order)) {
            return;
        }

        // Query one outstanding attempt per invocation to bound worker time.
        $attempts = $order->giaoDichThanhToans()->where('phuong_thuc', 'momo');
        if ((clone $attempts)->where('so_tien_thuc_thu', '>', 0)->exists()) {
            return;
        }
        $target = $attempts->orderBy('doi_soat_lan_cuoi_luc')->orderBy('id')->first();
        if (! $target) {
            return; // No gateway evidence to hand to IC10.
        }
        if (! $this->reconcile($target->id)) {
            return;
        }
        $order->refresh();
        if (! $this->expired($order) || ! app()->bound(DonHangServiceInterface::class)) {
            return;
        }
        $all = $order->giaoDichThanhToans()->get();
        if ($all->isEmpty() || ! $all->every(fn ($row) => $row->phuong_thuc === Method::MOMO
            && $row->trang_thai === Attempt::THAT_BAI && $row->so_tien_thuc_thu === 0
            && $row->nguon_xac_minh === 'doi_soat' && $row->xac_minh_luc?->gte($order->het_han_thanh_toan_at)
            && $row->xac_minh_luc->equalTo($row->doi_soat_lan_cuoi_luc)
            && $row->so_tien_yeu_cau === $order->tong_thanh_toan)) {
            return;
        }

        $proof = $all->firstWhere('id', $target->id);
        if (! $proof || $proof->so_lan_doi_soat <= $target->so_lan_doi_soat) {
            return;
        }
        // Linh re-locks and rechecks order, accepted pointer and attempts in IC10.
        app(DonHangServiceInterface::class)->huyDonHetHan($order, new VerifiedGatewayResult(
            $proof->id,
            $proof->ma_yeu_cau,
            $proof->ma_don_cong_thanh_toan,
            $proof->trang_thai,
            $proof->so_tien_yeu_cau,
            0,
            $proof->ma_giao_dich_doi_tac,
            $proof->xac_minh_luc->toDateTimeImmutable(),
            'doi_soat'
        ));
    }

    private function expired(DonHang $order): bool
    {
        return $order->phuong_thuc_thanh_toan === Method::MOMO && $order->tong_thanh_toan > 0
            && $order->trang_thai === OrderStatus::CHO_XAC_NHAN && $order->het_han_thanh_toan_at?->isPast()
            && ! $order->giao_dich_duoc_chap_nhan_id
            && in_array($order->trang_thai_thanh_toan, [Payment::CHUA_THANH_TOAN, Payment::DANG_XU_LY, Payment::THAT_BAI], true);
    }

    private function applyVerified(array $body, string $source): int
    {
        $orderId = Transaction::where('ma_don_cong_thanh_toan', $body['orderId'])->value('don_hang_id');
        if (! $orderId) {
            return 404;
        }

        return DB::transaction(function () use ($orderId, $body, $source) {
            $order = DonHang::lockForUpdate()->findOrFail($orderId);
            $attempt = $order->giaoDichThanhToans()->where('ma_don_cong_thanh_toan', $body['orderId'])
                ->lockForUpdate()->first();
            if (! $attempt || $attempt->ma_don_cong_thanh_toan !== $body['orderId']
                || $attempt->ma_yeu_cau !== $body['requestId'] || $attempt->phuong_thuc !== Method::MOMO
                || $order->phuong_thuc_thanh_toan !== Method::MOMO) {
                return 409;
            }

            $success = $body['resultCode'] === 0;
            $reference = (string) $body['transId'];
            $wrongAmount = $body['amount'] !== $attempt->so_tien_yeu_cau || $body['amount'] !== $order->tong_thanh_toan;
            if ($attempt->so_tien_thuc_thu > 0 || $attempt->trang_thai === Attempt::THANH_CONG) {
                return $wrongAmount || ($success && ($attempt->ma_giao_dich_doi_tac !== $reference
                    || $attempt->so_tien_thuc_thu !== $body['amount'])) ? 409 : 204;
            }

            if ($source === 'doi_soat') {
                if ($wrongAmount) {
                    return 409;
                }
                $attempt->so_lan_doi_soat++;
                $attempt->doi_soat_lan_cuoi_luc = now();
            }

            if ($success) {
                if (($attempt->ma_giao_dich_doi_tac !== null && $attempt->ma_giao_dich_doi_tac !== $reference)
                    || Transaction::where('phuong_thuc', 'momo')->where('ma_giao_dich_doi_tac', $reference)
                        ->whereKeyNot($attempt->id)->exists()) {
                    return 409;
                }

                $attempt->ma_giao_dich_doi_tac = $reference;
                $attempt->so_tien_thuc_thu = $body['amount'];
                $attempt->thanh_cong_luc = now();
                $attempt->ly_do_bat_thuong = match (true) {
                    $wrongAmount => 'sai_so_tien',
                    (bool) $order->giao_dich_duoc_chap_nhan_id => 'thanh_toan_trung',
                    ! $this->payable($order), $attempt->het_han_luc?->isPast() => 'thanh_cong_muon',
                    default => null,
                };
                // Preserve actual receipts for reconciliation. Only E12 accepts a payment.
                $attempt->trang_thai = $wrongAmount ? Attempt::CAN_DOI_SOAT : Attempt::THANH_CONG;
            } elseif ($wrongAmount) {
                return 409;
            } elseif (in_array($body['resultCode'], self::FAILED, true)) {
                if ($source === 'ipn' && $attempt->trang_thai === Attempt::THAT_BAI) {
                    return 204;
                }
                $attempt->trang_thai = Attempt::THAT_BAI;
            } else {
                // A known pending or authorization-only event is not a capture.
                return in_array($body['resultCode'], [1000, 7000, 7002, 9000], true) ? 204 : 400;
            }

            $attempt->ma_ket_qua = (string) $body['resultCode'];
            $attempt->nguon_xac_minh = $source;
            $attempt->xac_minh_luc = $source === 'doi_soat' ? $attempt->doi_soat_lan_cuoi_luc : now();
            $attempt->url_thanh_toan = null;
            $attempt->save();

            if ($success && $attempt->ly_do_bat_thuong) {
                app(HoanTienServiceInterface::class)->taoYeuCau(
                    $attempt,
                    new RefundReason($attempt->ly_do_bat_thuong, 'Khoản thu bất thường từ MoMo'),
                    $attempt->so_tien_thuc_thu,
                    'momo-auto:'.$attempt->id,
                    null
                );
            }

            if ($success && ! $attempt->ly_do_bat_thuong) {
                $order->giao_dich_duoc_chap_nhan_id = $attempt->id;
                $order->trang_thai_thanh_toan = Payment::DA_THANH_TOAN;
                $order->da_thanh_toan_at = now();
                $order->suDungMas()->where('trang_thai', 'giu_cho')->update(['trang_thai' => 'da_su_dung', 'su_dung_at' => now()]);
                $order->save();
            } elseif (! $success && $this->payable($order)
                && ! $order->giaoDichThanhToans()->whereNotIn('trang_thai', ['that_bai', 'het_han'])->exists()) {
                $order->trang_thai_thanh_toan = Payment::THAT_BAI;
                $order->save();
            }

            return $wrongAmount ? 409 : 204;
        });
    }
}
