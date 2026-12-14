<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDonHang;
use App\Enums\TrangThaiThanhToan;
use App\Models\DonHang;
use App\Models\GiaoDichThanhToan;
use Illuminate\Support\Facades\DB;

final class SePay
{
    public static function enabled(): bool
    {
        return config('sepay.enabled') === true && self::configured();
    }

    public static function webhookEnabled(): bool
    {
        return config('sepay.webhook_enabled') === true && self::configured();
    }

    private static function configured(): bool
    {
        return config('sepay.bank') === 'MBBank'
            && is_string(config('sepay.secret')) && filled(config('sepay.secret'))
            && is_string(config('sepay.account')) && ctype_digit(config('sepay.account'));
    }

    public static function qr(DonHang $order): string
    {
        return 'https://vietqr.app/img?'.http_build_query([
            'acc' => config('sepay.account'), 'bank' => config('sepay.bank'),
            'amount' => $order->tong_thanh_toan, 'des' => $order->ma_don_hang, 'template' => 'compact',
        ]);
    }

    public function receive(array $data): void
    {
        $content = $data['content'] ?? null;
        $reference = null;
        if (is_string($content) && preg_match_all('/\bDH[0-9]{6}[A-Z0-9]{6}\b/', $content, $matches) === 1) {
            $reference = $matches[0][0];
        }
        $amount = $data['transferAmount'] ?? null;
        $amount = is_int($amount) && $amount > 0 ? $amount : null;

        DB::transaction(function () use ($data, $reference, $amount) {
            // Reserve the provider ID before locking an order. Rollback releases both.
            $events = DB::table('sepay_events');
            if (! $events->insertOrIgnore([
                'id' => $data['id'], 'reference' => $reference, 'amount' => $amount,
                'outcome' => 'pending', 'received_at' => now(),
            ])) {
                return;
            }
            $outcome = match (true) {
                ($data['transferType'] ?? null) !== 'in' => 'not_incoming',
                ($data['gateway'] ?? null) !== config('sepay.bank') => 'wrong_bank',
                ($data['accountNumber'] ?? null) !== config('sepay.account') => 'wrong_account',
                ! $reference || ! in_array($data['code'] ?? null, [null, '', $reference], true) => 'invalid_reference',
                default => $this->apply($reference, $amount, $data['id']),
            };
            $events->where('id', $data['id'])->update(['outcome' => $outcome]);
        }, 3);
    }

    private function apply(string $reference, ?int $amount, int $id): string
    {
        $order = DonHang::where('ma_don_hang', $reference)->lockForUpdate()->first();
        if (! $order || $order->ma_don_hang !== $reference) {
            return 'unknown_order';
        }
        if ($order->phuong_thuc_thanh_toan !== PhuongThucThanhToan::VIETQR) {
            return 'wrong_method';
        }
        if ($order->trang_thai === TrangThaiDonHang::DA_HUY) {
            return 'cancelled';
        }
        if ($order->giao_dich_duoc_chap_nhan_id || $order->da_thanh_toan_at) {
            return 'already_paid';
        }
        if ($order->trang_thai !== TrangThaiDonHang::CHO_XAC_NHAN
            || $order->trang_thai_thanh_toan !== TrangThaiThanhToan::CHUA_THANH_TOAN) {
            return 'not_payable';
        }
        if (! $amount || $amount !== (int) $order->tong_thanh_toan) {
            return 'amount_mismatch';
        }

        $receipt = GiaoDichThanhToan::forceCreate([
            'don_hang_id' => $order->id, 'phuong_thuc' => 'vietqr',
            'ma_giao_dich' => 'SEPAY-'.$id, 'ma_yeu_cau' => 'SEPAY-'.$id,
            'ma_giao_dich_doi_tac' => (string) $id,
            'so_tien_yeu_cau' => $amount, 'so_tien_thuc_thu' => $amount,
            'trang_thai' => 'thanh_cong', 'nguon_xac_minh' => 'sepay',
            'thanh_cong_luc' => now(), 'xac_minh_luc' => now(),
        ]);
        $order->giao_dich_duoc_chap_nhan_id = $receipt->id;
        $order->trang_thai_thanh_toan = TrangThaiThanhToan::DA_THANH_TOAN;
        $order->da_thanh_toan_at = now();
        $order->suDungMas()->where('trang_thai', 'giu_cho')
            ->update(['trang_thai' => 'da_su_dung', 'su_dung_at' => now()]);
        $order->save();

        return 'paid';
    }
}
