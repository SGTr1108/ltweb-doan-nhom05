<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\GiaoDichThanhToan;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

trait MoMoFixtures
{
    private DonHang $order;

    private function makeOrder(): void
    {
        Http::preventStrayRequests();
        config(['momo' => [
            'enabled' => true,
            'partner_code' => 'TEST', 'access_key' => 'fixture', 'secret_key' => 'fixture-only',
            'redirect_url' => 'https://example.org/thanh-toan/momo/return',
            'ipn_url' => 'https://example.org/thanh-toan/momo/ipn',
        ]]);
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $this->order = DonHang::forceCreate([
            'user_id' => $owner->id, 'ma_don_hang' => 'LU16-'.Str::random(16),
            'idempotency_key' => (string) Str::uuid(), 'request_hash' => hash('sha256', 'fixture'),
            'ten_nguoi_nhan' => 'Test', 'so_dien_thoai_nhan' => '0900000000',
            'hinh_thuc_nhan_hang' => 'nhan_tai_cua_hang', 'dia_chi_nhan_snapshot' => 'Test',
            'tong_tien_hang' => 125000, 'tong_thanh_toan' => 125000,
            'phuong_thuc_thanh_toan' => 'momo', 'het_han_thanh_toan_at' => now()->addMinutes(15),
        ]);
    }

    private function attempt(): GiaoDichThanhToan
    {
        return GiaoDichThanhToan::forceCreate([
            'don_hang_id' => $this->order->id, 'ma_giao_dich' => (string) Str::uuid(),
            'ma_yeu_cau' => (string) Str::uuid(), 'ma_don_cong_thanh_toan' => (string) Str::uuid(),
            'phuong_thuc' => 'momo', 'so_tien_yeu_cau' => 125000,
        ]);
    }

    private function signed(GiaoDichThanhToan $attempt, array $replace = []): array
    {
        $p = $replace + [
            'amount' => 125000, 'extraData' => '', 'message' => 'OK',
            'orderId' => $attempt->ma_don_cong_thanh_toan,
            'orderType' => 'momo_wallet', 'partnerCode' => 'TEST', 'payType' => 'qr',
            'requestId' => $attempt->ma_yeu_cau, 'responseTime' => 1700000000000,
            'resultCode' => 0, 'transId' => 8000000000 + $attempt->id,
        ];
        $p['orderInfo'] = 'Thanh toan '.$p['orderId'];
        $raw = "accessKey=fixture&amount={$p['amount']}&extraData=&message={$p['message']}"
            ."&orderId={$p['orderId']}&orderInfo={$p['orderInfo']}&orderType=momo_wallet"
            ."&partnerCode={$p['partnerCode']}&payType=qr&requestId={$p['requestId']}"
            ."&responseTime=1700000000000&resultCode={$p['resultCode']}&transId={$p['transId']}";
        $p['signature'] = hash_hmac('sha256', $raw, 'fixture-only');

        return $p;
    }
}
