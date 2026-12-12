<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\GiaoDichThanhToan;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MoMoPaymentTest extends TestCase
{
    use MoMoFixtures;

    private const PAY = 'https://test-payment.momo.vn/v2/gateway/pay?t=fixture';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing') && ! app()->configurationIsCached());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        // No outer test transaction: IC03 must observe an already committed order.
        Artisan::call('migrate');
        $this->withoutVite();
        $this->makeOrder();
    }

    private function init()
    {
        return $this->postJson(route('momo.create'), ['ma_don_hang' => $this->order->ma_don_hang, 'amount' => 1]);
    }

    private function fakeCreate(array $override = []): void
    {
        Http::fake(function ($request) use ($override) {
            $this->assertSame('https://test-payment.momo.vn/v2/gateway/api/create', $request->url());
            $this->assertSame(0, DB::transactionLevel());
            $attempt = GiaoDichThanhToan::sole();
            $id = $attempt->ma_don_cong_thanh_toan;
            $raw = "accessKey=fixture&amount=125000&extraData=&ipnUrl=https://example.org/thanh-toan/momo/ipn"
                ."&orderId=$id&orderInfo=Thanh toan $id&partnerCode=TEST&redirectUrl=https://example.org/thanh-toan/momo/return"
                ."&requestId={$attempt->ma_yeu_cau}&requestType=captureWallet";
            $this->assertSame(hash_hmac('sha256', $raw, 'fixture-only'), $request['signature']);
            $this->assertSame(125000, $request['amount']);
            $this->assertArrayNotHasKey('secretKey', $request->data());

            return Http::response($override + [
                'partnerCode' => 'TEST', 'requestId' => $request['requestId'], 'orderId' => $request['orderId'],
                'amount' => 125000, 'message' => 'OK', 'responseTime' => 1700000000000,
                'resultCode' => 0, 'payUrl' => self::PAY,
            ]);
        });
    }

    public function test_create_signature_replay_and_browser_redirect(): void
    {
        $this->fakeCreate();
        $this->init()->assertOk()->assertJsonPath('data.paymentUrl', self::PAY)
            ->assertJsonPath('data.status', 'dang_xu_ly')->assertDontSee('signature');
        $this->post(route('momo.create'), ['ma_don_hang' => $this->order->ma_don_hang])
            ->assertStatus(303)->assertRedirect(self::PAY);
        Http::assertSentCount(1);
        $this->assertNull($this->order->refresh()->giao_dich_duoc_chap_nhan_id);
        $this->assertNull($this->order->da_thanh_toan_at);
    }

    public function test_create_rejects_ineligible_order_owner_and_missing_config(): void
    {
        Http::fake();
        config(['momo.secret_key' => null]);
        $this->init()->assertStatus(503);
        foreach (['tong_thanh_toan' => 0, 'phuong_thuc_thanh_toan' => 'cod', 'trang_thai' => 'da_huy',
            'het_han_thanh_toan_at' => now()->subMinute(), 'trang_thai_thanh_toan' => 'da_thanh_toan'] as $key => $value) {
            $old = $this->order->$key;
            $this->order->forceFill([$key => $value])->save();
            $this->init()->assertConflict();
            $this->order->forceFill([$key => $old])->save();
        }
        $this->actingAs(User::factory()->create());
        $this->init()->assertNotFound();
        Http::assertNothingSent();
        $this->assertDatabaseCount('giao_dich_thanh_toan', 0);
    }

    public static function badReplies(): array
    {
        return [
            'amount' => [['amount' => 1]], 'identity' => [['requestId' => 'wrong']],
            'URL' => [['payUrl' => 'https://test-payment.momo.vn.evil.example/v2/gateway/pay?t=x']],
            'signature' => [['signature' => 'wrong']], 'duplicate' => [['resultCode' => 41]],
            'timeout' => [null],
        ];
    }

    #[DataProvider('badReplies')]
    public function test_uncertain_create_never_generates_second_request(?array $reply): void
    {
        if ($reply === null) {
            Http::fake(['*' => Http::failedConnection()]);
        } else {
            $this->fakeCreate($reply);
        }
        $first = $this->init()->assertOk()->assertJsonPath('data.status', 'can_doi_soat')
            ->assertJsonPath('data.paymentUrl', null);
        $this->init()->assertJsonPath('data.transactionId', $first->json('data.transactionId'));
        $this->assertDatabaseCount('giao_dich_thanh_toan', 1);
        $this->assertNull($this->order->refresh()->da_thanh_toan_at);
    }

    public function test_ipn_can_resolve_unknown_create_without_retry(): void
    {
        Http::fake(['*' => Http::response([], 502)]);
        $this->init()->assertJsonPath('data.status', 'can_doi_soat');
        $attempt = GiaoDichThanhToan::sole();
        $this->postJson(route('momo.ipn'), $this->signed($attempt))->assertNoContent();
        $this->assertSame($attempt->id, $this->order->refresh()->giao_dich_duoc_chap_nhan_id);
        $this->init()->assertConflict();
        Http::assertSentCount(1);
    }

    public function test_final_failure_allows_explicit_retry(): void
    {
        $this->fakeCreate(['resultCode' => 1005]);
        $this->init()->assertJsonPath('data.retryable', true)->assertJsonPath('data.paymentUrl', null);
        $this->get(route('momo.result', ['ma_don_hang' => $this->order->ma_don_hang]))->assertSee('Thanh toán thất bại');
    }

    public function test_ipn_before_create_response_cannot_be_overwritten(): void
    {
        Http::fake(function ($request) {
            $attempt = GiaoDichThanhToan::sole();
            $this->assertSame(204, app(\App\Services\ThanhToanService::class)
                ->notify($this->signed($attempt, ['message' => ' OK '])));
            $url = self::PAY;
            $raw = "accessKey=fixture&amount=125000&message=OK&orderId={$request['orderId']}"
                ."&partnerCode=TEST&payUrl=$url&requestId={$request['requestId']}&responseTime=1700000000000&resultCode=0";

            return Http::response([
                'partnerCode' => 'TEST', 'requestId' => $request['requestId'], 'orderId' => $request['orderId'],
                'amount' => 125000, 'message' => 'OK', 'responseTime' => 1700000000000,
                'resultCode' => 0, 'payUrl' => $url, 'signature' => hash_hmac('sha256', $raw, 'fixture-only'),
            ]);
        });
        $this->init()->assertJsonPath('data.status', 'thanh_cong')->assertJsonPath('data.paymentUrl', null);
        $this->init()->assertConflict();
        Http::assertSentCount(1);
    }

    public function test_failed_ipn_then_verified_success_and_expired_attempt(): void
    {
        $first = $this->attempt();
        $this->postJson(route('momo.ipn'), $this->signed($first, ['resultCode' => 1006]))->assertNoContent();
        $this->assertSame('that_bai', $this->order->refresh()->trang_thai_thanh_toan->value);
        $second = $this->attempt();
        $second->forceFill(['het_han_luc' => now()->subMinute()])->save();
        $this->postJson(route('momo.ipn'), $this->signed($second))->assertNoContent();
        $this->assertNull($this->order->refresh()->giao_dich_duoc_chap_nhan_id);
        $this->assertSame('thanh_cong_muon', $second->refresh()->ly_do_bat_thuong);
        $this->postJson(route('momo.ipn'), $this->signed($first))->assertNoContent();
        $this->assertSame($first->id, $this->order->refresh()->giao_dich_duoc_chap_nhan_id);
    }

    public function test_browser_validation_and_return_without_gateway_query(): void
    {
        $this->postJson(route('momo.create'), ['ma_don_hang' => []])->assertUnprocessable();
        $this->get(route('momo.return'))->assertRedirect(route('momo.result'));
        $this->postJson(route('momo.ipn'), [])->assertStatus(400);
        $this->assertNull($this->order->refresh()->da_thanh_toan_at);
    }

    public function test_return_and_result_ignore_browser_claims_and_require_ownership(): void
    {
        $attempt = $this->attempt();
        $url = route('momo.return', ['orderId' => $attempt->ma_don_cong_thanh_toan, 'resultCode' => 0, 'amount' => 1]);
        $page = route('momo.result', ['ma_don_hang' => $this->order->ma_don_hang]);
        $this->get($url)->assertRedirect($page);
        $this->get($page)->assertSee('Đang chờ xác nhận')->assertDontSee('Thanh toán thành công')
            ->assertSee('<input type="hidden" name="_token" value="'.csrf_token().'">', false);
        $this->assertNull($this->order->refresh()->da_thanh_toan_at);
        $this->postJson(route('momo.ipn'), $this->signed($attempt))->assertNoContent();
        $this->followingRedirects()->get($url.'&resultCode=1006')->assertSee('Thanh toán thành công');
        $this->actingAs(User::factory()->create());
        $this->get($page)->assertNotFound();
        $this->get($url)->assertNotFound();
        auth()->logout();
        $this->followingRedirects()->get($url)->assertSee('Vui lòng đăng nhập')->assertDontSee($this->order->ma_don_hang);
    }

    public function test_invalid_notifications_are_not_acknowledged(): void
    {
        $attempt = $this->attempt();
        foreach ([['signature' => 'invalid'], ['amount' => 1], ['amount' => '125000'], ['transId' => 0]] as $bad) {
            $this->postJson(route('momo.ipn'), $bad + $this->signed($attempt))->assertStatus(400);
        }
        foreach (['partnerCode' => 400, 'requestId' => 409, 'orderId' => 404] as $field => $status) {
            $this->postJson(route('momo.ipn'), $this->signed($attempt, [$field => 'wrong']))->assertStatus($status);
        }
        $this->postJson(route('momo.ipn'), $this->signed($attempt, ['resultCode' => 99999]))->assertStatus(400);
        $this->assertNull($attempt->refresh()->xac_minh_luc);
        $this->postJson(route('momo.ipn'), $this->signed($attempt, ['amount' => 1]))->assertConflict();
        $this->assertSame('sai_so_tien', $attempt->refresh()->ly_do_bat_thuong);
        $this->assertNull($this->order->refresh()->giao_dich_duoc_chap_nhan_id);
    }

    public function test_replay_late_failure_and_second_receipt_preserve_accepted_pointer(): void
    {
        $first = $this->attempt();
        $second = $this->attempt();
        $this->postJson(route('momo.ipn'), $this->signed($first, ['resultCode' => 9000]))->assertNoContent();
        $this->assertNull($this->order->refresh()->da_thanh_toan_at);
        $this->postJson(route('momo.ipn'), $this->signed($first))->assertNoContent();
        $time = $this->order->refresh()->da_thanh_toan_at;
        $this->travel(2)->minutes();
        $this->postJson(route('momo.ipn'), $this->signed($first))->assertNoContent();
        $this->postJson(route('momo.ipn'), $this->signed($first, ['resultCode' => 1006]))->assertNoContent();
        $this->postJson(route('momo.ipn'), $this->signed($second, ['transId' => 8000000000 + $first->id]))->assertConflict();
        $this->postJson(route('momo.ipn'), $this->signed($second))->assertNoContent();
        $this->assertSame('thanh_toan_trung', $second->refresh()->ly_do_bat_thuong);
        $this->assertSame($first->id, $this->order->refresh()->giao_dich_duoc_chap_nhan_id);
        $this->assertEquals($time, $this->order->da_thanh_toan_at);
        $this->assertDatabaseCount('giao_dich_thanh_toan', 2);
    }

    public function test_late_capture_does_not_reopen_cancelled_order(): void
    {
        $attempt = $this->attempt();
        $this->order->forceFill(['trang_thai' => 'da_huy'])->save();
        $this->postJson(route('momo.ipn'), $this->signed($attempt))->assertNoContent();
        $this->assertSame(125000, $attempt->refresh()->so_tien_thuc_thu);
        $this->assertSame('thanh_cong_muon', $attempt->ly_do_bat_thuong);
        $this->assertNull($this->order->refresh()->giao_dich_duoc_chap_nhan_id);
        $this->assertSame('da_huy', $this->order->trang_thai->value);
    }

    public function test_order_write_failure_rolls_back_receipt(): void
    {
        $attempt = $this->attempt();
        DonHang::updating(fn () => throw new \RuntimeException('test rollback'));
        $this->postJson(route('momo.ipn'), $this->signed($attempt))->assertStatus(500);
        $this->assertSame(0, $attempt->refresh()->so_tien_thuc_thu);
        $this->assertNull($this->order->refresh()->da_thanh_toan_at);
    }
}
