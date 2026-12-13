<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\DonHangServiceInterface;
use App\Contracts\HoanTienServiceInterface;
use App\DTOs\ExpiryResult;
use App\DTOs\RefundReason;
use App\DTOs\VerifiedGatewayResult;
use App\Enums\TrangThaiDonHang;
use App\Jobs\DoiSoatGiaoDich;
use App\Jobs\KiemTraDonHetHan;
use App\Jobs\XuLyHoanTien;
use App\Models\DonHang;
use App\Models\GiaoDichThanhToan;
use App\Models\HoanTien;
use App\Models\MaGiamGia;
use App\Models\SuDungMa;
use App\Models\User;
use App\Services\HoanTienService;
use App\Services\ThanhToanService;
use Illuminate\Bus\UniqueLock;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MoMoSettlementTest extends TestCase
{
    use MoMoFixtures;

    private ThanhToanService $payments;

    private HoanTienService $refunds;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing') && ! app()->configurationIsCached());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Artisan::call('migrate');
        $this->makeOrder();
        $this->payments = app(ThanhToanService::class);
        $this->refunds = app(HoanTienServiceInterface::class);
    }

    private function gateway(callable $response): void
    {
        Http::fake(function ($request) use ($response) {
            $this->assertSame(0, DB::transactionLevel());
            $this->assertStringStartsWith('https://test-payment.momo.vn/v2/gateway/api/', $request->url());
            $raw = 'accessKey=fixture';
            if (str_ends_with($request->url(), '/refund')) {
                $raw .= "&amount={$request['amount']}&description=Refund {$request['orderId']}";
            }
            $raw .= "&orderId={$request['orderId']}&partnerCode=TEST&requestId={$request['requestId']}";
            if (str_ends_with($request->url(), '/refund')) {
                $raw .= "&transId={$request['transId']}";
            }
            $this->assertSame(hash_hmac('sha256', $raw, 'fixture-only'), $request['signature']);

            return Http::response($response($request) + [
                'partnerCode' => 'TEST', 'orderId' => $request['orderId'], 'requestId' => $request['requestId'],
                'amount' => $request['amount'] ?? 125000, 'transId' => 98765,
                'responseTime' => 1700000000000, 'resultCode' => 0, 'message' => 'OK',
            ]);
        });
    }

    private function expire(): void
    {
        $this->order->forceFill(['het_han_thanh_toan_at' => now()->subMinute()])->save();
    }

    public function test_accepted_payment_redeems_held_coupon_once(): void
    {
        $coupon = MaGiamGia::create(['ma' => 'TEST', 'ten' => 'Test', 'loai_giam_gia' => 'co_dinh', 'gia_tri' => 500,
            'bat_dau_at' => now()->subDay(), 'ket_thuc_at' => now()->addDay()]);
        $usage = SuDungMa::forceCreate(['ma_giam_gia_id' => $coupon->id, 'user_id' => $this->order->user_id,
            'don_hang_id' => $this->order->id, 'trang_thai' => 'giu_cho', 'giu_cho_at' => now()]);
        $attempt = $this->attempt();
        $body = $this->signed($attempt, ['transId' => 98765]);
        $this->postJson(route('momo.ipn'), $body)->assertNoContent();
        $this->assertSame('da_su_dung', $usage->refresh()->trang_thai->value);
        $stamp = $usage->su_dung_at;
        $this->travel(1)->minute();
        $this->postJson(route('momo.ipn'), $body)->assertNoContent();
        $this->assertTrue($usage->refresh()->su_dung_at->equalTo($stamp));
        $this->assertDatabaseCount('su_dung_ma', 1);
        $duplicate = $this->attempt();
        $this->postJson(route('momo.ipn'), $this->signed($duplicate, ['transId' => 98766]))->assertNoContent();
        $this->assertDatabaseCount('hoan_tien', 1);
        $this->assertSame('da_su_dung', $usage->refresh()->trang_thai->value);
        $this->assertNull($usage->giai_phong_at);
    }

    public function test_query_capture_and_ipn_replay(): void
    {
        $attempt = $this->attempt();
        $this->gateway(function ($request) use ($attempt) {
            $this->assertStringEndsWith('/api/query', $request->url());
            $this->assertSame($attempt->ma_don_cong_thanh_toan, $request['orderId']);
            $this->assertNotSame($attempt->ma_yeu_cau, $request['requestId']);

            return [];
        });
        $this->payments->reconcile($attempt->id);
        $this->payments->reconcile($attempt->id);
        $this->postJson(route('momo.ipn'), $this->signed($attempt, ['transId' => 98765]))->assertNoContent();
        $this->assertSame($attempt->id, $this->order->refresh()->giao_dich_duoc_chap_nhan_id);
        $this->assertSame('doi_soat', $attempt->refresh()->nguon_xac_minh);
        Http::assertSentCount(1);
        $this->assertDatabaseCount('hoan_tien', 0);
    }

    public function test_ipn_during_query_wins_over_stale_failure(): void
    {
        $attempt = $this->attempt();
        $this->gateway(function () use ($attempt) {
            $this->payments->notify($this->signed($attempt));

            return ['resultCode' => 1006];
        });
        $this->payments->reconcile($attempt->id);
        $this->payments->reconcile($attempt->id);
        $this->assertSame('ipn', $attempt->refresh()->nguon_xac_minh);
        $this->assertSame('da_thanh_toan', $this->order->refresh()->trang_thai_thanh_toan->value);
        Http::assertSentCount(1);
    }

    public static function uncertain(): array
    {
        return [
            'timeout' => [null], 'partner' => [['partnerCode' => 'other']],
            'order' => [['orderId' => 'other']], 'request' => [['requestId' => 'other']],
            'amount' => [['amount' => 1]], 'reference' => [['transId' => 0]],
            'unknown code' => [['resultCode' => 99]], 'pending' => [['resultCode' => 7002]],
        ];
    }

    #[DataProvider('uncertain')]
    public function test_uncertain_expiry_never_cancels(?array $reply): void
    {
        $attempt = $this->attempt();
        $this->expire();
        $this->mock(DonHangServiceInterface::class)->shouldNotReceive('huyDonHetHan');
        if ($reply === null) {
            Http::fake(['*' => Http::failedConnection()]);
        } else {
            $this->gateway(fn () => $reply);
        }
        $this->payments->checkExpiry($this->order->id);
        $this->assertSame(
            ($reply['resultCode'] ?? null) === 7002 ? 'dang_xu_ly' : 'can_doi_soat',
            $attempt->refresh()->trang_thai->value
        );
        $this->assertNull($this->order->refresh()->da_thanh_toan_at);
        $this->assertDatabaseCount('giao_dich_thanh_toan', 1);
    }

    public function test_expiry_requires_all_attempts_verified_and_calls_ic10_once(): void
    {
        $this->attempt();
        $last = $this->attempt();
        $this->expire();
        $this->gateway(fn () => ['resultCode' => 1005, 'transId' => 0]);
        $this->mock(DonHangServiceInterface::class)->shouldReceive('huyDonHetHan')->once()
            ->andReturnUsing(function (DonHang $order, VerifiedGatewayResult $result) use ($last) {
                $this->assertSame($last->ma_yeu_cau, $result->requestId);
                $this->assertSame('that_bai', $result->status->value);
                $this->assertSame(0, $result->receivedAmount);
                $order->forceFill(['trang_thai' => 'da_huy'])->save();

                return new ExpiryResult($order->id, TrangThaiDonHang::DA_HUY, true, false);
            });
        $this->payments->checkExpiry($this->order->id);
        $this->assertSame('cho_xac_nhan', $this->order->refresh()->trang_thai->value);
        $this->payments->checkExpiry($this->order->id);
        $this->payments->checkExpiry($this->order->id);
        Http::assertSentCount(2);
    }

    public function test_expired_capture_never_calls_cancellation_and_reserves_late_receipt(): void
    {
        $this->attempt();
        $this->expire();
        $this->gateway(fn () => []);
        $this->mock(DonHangServiceInterface::class)->shouldNotReceive('huyDonHetHan');
        $this->payments->checkExpiry($this->order->id);
        $this->assertSame('thanh_cong_muon', HoanTien::sole()->loai_ly_do);
        $this->assertSame('cho_xac_nhan', $this->order->refresh()->trang_thai->value);
    }

    public function test_cod_zero_and_not_yet_due_are_ignored(): void
    {
        Http::fake();
        $this->attempt();
        $this->payments->checkExpiry($this->order->id);
        $this->expire();
        $this->order->forceFill(['phuong_thuc_thanh_toan' => 'cod'])->save();
        $this->payments->checkExpiry($this->order->id);
        $this->order->forceFill(['phuong_thuc_thanh_toan' => 'khong_can_thanh_toan', 'tong_thanh_toan' => 0])->save();
        $this->payments->checkExpiry($this->order->id);
        Http::assertNothingSent();
    }

    public function test_query_order_write_failure_rolls_back(): void
    {
        $attempt = $this->attempt();
        $this->gateway(fn () => []);
        DonHang::updating(fn () => throw new \RuntimeException('test'));
        try {
            $this->payments->reconcile($attempt->id);
            $this->fail('Expected rollback');
        } catch (\RuntimeException $e) {
            $this->assertSame('test', $e->getMessage());
        }
        $this->assertSame(0, $attempt->refresh()->so_tien_thuc_thu);
    }

    public function test_scheduler_dispatches_bounded_batches_and_recovers_unsent_refunds(): void
    {
        Queue::fake();
        $refund = $this->reserve($this->cancelled());
        $this->makeOrder();
        $this->attempt();
        $this->expire();
        $this->makeOrder();
        foreach (range(1, 26) as $i) {
            $this->attempt();
        }
        $this->travel(2)->minutes();
        $scheduler = app(Schedule::class);
        $event = collect($scheduler->events())->firstWhere('description', 'momo:dispatch');
        $this->assertNotNull($event);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame('* * * * *', $event->expression);
        $event->run(app());
        Queue::assertPushed(DoiSoatGiaoDich::class, 25);
        Queue::assertPushed(KiemTraDonHetHan::class, 1);
        Queue::assertPushed(XuLyHoanTien::class, fn ($job) => $job->id === $refund->id);
        Http::assertNothingSent();
    }

    private function useTestQueue(): void
    {
        config([
            'queue.default' => 'database',
            'queue.connections.database.connection' => 'sqlite',
            'queue.connections.database.queue' => 'lu19',
            'queue.failed.database' => 'sqlite',
            'queue.failed.driver' => 'database-uuids',
        ]);
    }

    private function consumeOneJob(): void
    {
        $this->assertSame(0, Artisan::call('queue:work', [
            'connection' => 'database', '--queue' => 'lu19', '--once' => true, '--sleep' => 0,
        ]));
    }

    public function test_worker_exhausts_retries_before_http_then_recovers_from_durable_refund(): void
    {
        $this->useTestQueue();
        $this->gateway(fn () => []);
        $row = $this->reserve($this->cancelled());
        $blocked = true;
        HoanTien::updating(function () use (&$blocked) {
            if ($blocked) {
                throw new \RuntimeException('Simulated claim failure');
            }
        });
        foreach ([60, 180] as $delay) {
            $this->consumeOneJob();
            $this->assertEqualsWithDelta(now()->timestamp + $delay, DB::table('jobs')->sole()->available_at, 1);
            $this->travel($delay + 1)->seconds();
        }
        $this->consumeOneJob();
        $this->assertDatabaseCount('failed_jobs', 1);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertNull($row->refresh()->gui_doi_tac_luc);
        Http::assertNothingSent();

        $blocked = false;
        XuLyHoanTien::dispatch($row->id);
        $this->consumeOneJob();
        $this->assertSame(125000, HoanTien::sole()->so_tien_da_hoan);
        Http::assertSentCount(1);
    }

    public function test_database_worker_consumes_one_job_and_releases_the_unique_lock(): void
    {
        $this->useTestQueue();
        $this->gateway(fn () => []);
        $row = $this->reserve($this->cancelled());
        XuLyHoanTien::dispatch($row->id);
        $this->assertDatabaseCount('jobs', 1);
        $consume = function () {
            $this->consumeOneJob();
            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('failed_jobs', 0);
        };
        $consume();
        $this->assertSame('thanh_cong', $row->refresh()->trang_thai->value);
        XuLyHoanTien::dispatch($row->id);
        $this->assertDatabaseCount('jobs', 1);
        $consume();
        Http::assertSentCount(1);
    }

    public function test_ipn_capture_during_expiry_query_prevents_cancellation_and_reserves_once(): void
    {
        $attempt = $this->attempt();
        $this->expire();
        $this->mock(DonHangServiceInterface::class)->shouldNotReceive('huyDonHetHan');
        $this->gateway(function () use ($attempt) {
            $this->assertSame(204, $this->payments->notify($this->signed($attempt)));

            return ['transId' => 8000000000 + $attempt->id];
        });
        $this->payments->checkExpiry($this->order->id);
        $this->assertNull($this->order->refresh()->giao_dich_duoc_chap_nhan_id);
        $this->assertSame('thanh_cong_muon', $attempt->refresh()->ly_do_bat_thuong);
        $row = HoanTien::sole();
        $this->assertSame('momo-auto:'.$attempt->id, $row->khoa_nghiep_vu);
        $this->assertSame(125000, $row->so_tien_yeu_cau);
        Http::assertSentCount(1);
    }

    public function test_payment_jobs_share_a_retry_budget_but_isolate_unique_locks(): void
    {
        $locks = app(UniqueLock::class);
        foreach ([DoiSoatGiaoDich::class, KiemTraDonHetHan::class, XuLyHoanTien::class] as $class) {
            $job = new $class(12);
            $this->assertInstanceOf(ShouldBeUnique::class, $job);
            $this->assertSame('12', unserialize(serialize($job))->uniqueId());
            $this->assertGreaterThan(30, $job->timeout);
            $this->assertLessThan(config('queue.connections.database.retry_after'), $job->timeout);
            $this->assertGreaterThan($job->tries * $job->timeout + array_sum($job->backoff), $job->uniqueFor);
            $this->assertTrue($locks->acquire($job));
            $this->assertFalse($locks->acquire(new $class(12)));
            $locks->release($job);
            $this->assertTrue($locks->acquire(new $class(12)));
        }
        $this->travel(601)->seconds();
        $this->assertTrue($locks->acquire(new XuLyHoanTien(12)));
    }

    public function test_worker_loses_refund_result_and_only_queries_until_confirmed(): void
    {
        $row = $this->reserve($this->cancelled());
        $job = new XuLyHoanTien($row->id);
        $calls = 0;
        $this->gateway(function ($request) use (&$calls, $row) {
            $calls++;
            $this->assertSame($row->ma_hoan_tien, $request['orderId']);
            if ($calls === 1) {
                $this->assertStringEndsWith('/refund', $request->url());
                $this->assertSame($row->ma_yeu_cau, $request['requestId']);

                return [];
            }
            $this->assertStringEndsWith('/refund/query', $request->url());

            return ['refundTrans' => [[
                'orderId' => $row->ma_hoan_tien, 'amount' => 125000, 'transId' => 98765,
                'resultCode' => $calls === 2 ? 7002 : 0,
            ]]];
        });
        // Simulate a crash after successful HTTP, before persisting the gateway result.
        $failOnce = true;
        HoanTien::updating(function (HoanTien $refund) use (&$failOnce) {
            if ($failOnce && $refund->trang_thai->value === 'thanh_cong') {
                $failOnce = false;
                throw new \RuntimeException('Interrupted write');
            }
        });
        try {
            $job->handle($this->refunds);
            $this->fail('Expected interrupted write');
        } catch (\RuntimeException $e) {
            $this->assertSame('Interrupted write', $e->getMessage());
        }
        $this->assertSame('dang_xu_ly', $row->refresh()->trang_thai->value);
        $job->handle($this->refunds);
        $this->assertSame(1, $calls);
        $this->travel(2)->minutes();
        $job->handle($this->refunds);
        $this->assertSame('can_doi_soat', $row->refresh()->trang_thai->value);
        $this->assertSame(0, $row->so_tien_da_hoan);
        $this->travel(3)->minutes();
        $job->handle($this->refunds);
        $job->handle($this->refunds);
        $this->assertSame(3, $calls);
        $this->assertSame(125000, HoanTien::sole()->so_tien_da_hoan);
    }

    public function test_interrupted_worker_queries_instead_of_resending(): void
    {
        $refund = $this->reserve($this->cancelled());
        $refund->forceFill(['gui_doi_tac_luc' => now()->subMinutes(5), 'trang_thai' => 'dang_xu_ly'])->save();
        $this->gateway(function ($request) {
            $this->assertStringEndsWith('/refund/query', $request->url());

            return ['refundTrans' => [['orderId' => 'other', 'amount' => 125000, 'resultCode' => 0, 'transId' => 77]]];
        });
        $this->refunds->process($refund->id);
        $this->assertSame('can_doi_soat', $refund->refresh()->trang_thai->value);
        $this->assertSame(0, $refund->so_tien_da_hoan);
    }

    public function test_late_after_cancel_and_wrong_amount_preserve_actual_receipts(): void
    {
        $first = $this->attempt();
        $second = $this->attempt();
        $this->order->forceFill(['trang_thai' => 'da_huy'])->save();
        $this->assertSame(204, $this->payments->notify($this->signed($first)));
        $this->assertSame(409, $this->payments->notify($this->signed($second, ['amount' => 90000])));
        $this->assertSame(204, $this->payments->notify($this->signed($first)));
        $this->assertSame(409, $this->payments->notify($this->signed($second, ['amount' => 90000])));
        $this->assertDatabaseCount('hoan_tien', 2);
        $this->assertSame(
            ['thanh_cong_muon' => 125000, 'sai_so_tien' => 90000],
            HoanTien::orderBy('id')->pluck('so_tien_yeu_cau', 'loai_ly_do')->all()
        );
        $this->assertNull($this->order->refresh()->giao_dich_duoc_chap_nhan_id);
    }

    private function cancelled(): GiaoDichThanhToan
    {
        $attempt = $this->attempt();
        $this->payments->notify($this->signed($attempt));
        $this->order->refresh()->forceFill(['trang_thai' => 'da_huy'])->save();

        return $attempt->refresh();
    }

    private function reserve(GiaoDichThanhToan $attempt, int $amount = 125000, string $key = 'cancel'): HoanTien
    {
        return $this->refunds->taoYeuCau($attempt, new RefundReason('huy_don', 'Hủy đơn'), $amount, $key, null);
    }

    public function test_rollback_and_after_commit_dispatch(): void
    {
        Queue::fake();
        config(['queue.default' => 'database']);
        $receipt = $this->cancelled();
        DB::beginTransaction();
        $this->reserve($receipt);
        DB::rollBack();
        Queue::assertNothingPushed();
        $this->assertDatabaseCount('hoan_tien', 0);
        DB::beginTransaction();
        $row = $this->reserve($receipt);
        $this->assertSame($row->id, $this->reserve($receipt)->id);
        $this->refunds->process($row->id);
        Queue::assertNothingPushed();
        Http::assertNothingSent();
        DB::commit();
        Queue::assertPushed(XuLyHoanTien::class, 1);
    }

    public function test_partial_then_full_refund_uses_original_reference(): void
    {
        $receipt = $this->cancelled();
        $first = $this->reserve($receipt, 50000);
        $this->assertSame($first->id, $this->reserve($receipt, 50000)->id);
        $this->gateway(function ($request) use ($receipt) {
            $this->assertSame((int) $receipt->ma_giao_dich_doi_tac, $request['transId']);

            return ['transId' => $request['amount'] + 123];
        });
        $this->refunds->process($first->id);
        $this->refunds->process($first->id);
        $this->assertSame('cho_hoan_tien', $this->order->refresh()->trang_thai_thanh_toan->value);
        $this->refunds->process($this->reserve($receipt, 75000, 'second')->id);
        $this->assertSame('da_hoan_tien', $this->order->refresh()->trang_thai_thanh_toan->value);
        Http::assertSentCount(2);
    }

    public function test_timeout_reserves_amount_and_queries_existing_refund(): void
    {
        $receipt = $this->cancelled();
        $row = $this->reserve($receipt);
        Http::fake([
            '*/refund' => Http::failedConnection(),
            '*/refund/query' => function ($request) use ($row, $receipt) {
                $this->assertSame($row->ma_hoan_tien, $request['orderId']);
                $raw = "accessKey=fixture&orderId={$row->ma_hoan_tien}&partnerCode=TEST&requestId={$request['requestId']}";
                $this->assertSame(hash_hmac('sha256', $raw, 'fixture-only'), $request['signature']);

                return Http::response([
                    'partnerCode' => 'TEST', 'orderId' => $receipt->ma_don_cong_thanh_toan,
                    'requestId' => $request['requestId'], 'resultCode' => 0, 'message' => 'OK',
                    'responseTime' => 1700000000000, 'refundTrans' => [
                        ['orderId' => 'other', 'amount' => 125000, 'transId' => 5, 'resultCode' => 0],
                        ['orderId' => $row->ma_hoan_tien, 'amount' => 125000, 'transId' => 678, 'resultCode' => 0],
                    ],
                ]);
            },
        ]);
        $this->refunds->process($row->id);
        $this->assertSame('can_doi_soat', $row->refresh()->trang_thai->value);
        $this->refunds->process($row->id);
        $this->travel(2)->minutes();
        $this->refunds->process($row->id);
        $this->assertSame('678', $row->refresh()->ma_hoan_tien_doi_tac);
        $this->assertSame(125000, $row->so_tien_da_hoan);
    }

    public static function refundErrors(): array
    {
        return [
            [['resultCode' => 1088], 'that_bai'], [['resultCode' => 1081], 'can_doi_soat'],
            [['resultCode' => 7002], 'can_doi_soat'], [['amount' => 1], 'can_doi_soat'],
            [['requestId' => 'bad'], 'can_doi_soat'], [['orderId' => 'bad'], 'can_doi_soat'],
        ];
    }

    #[DataProvider('refundErrors')]
    public function test_refund_error_handling(array $reply, string $status): void
    {
        $row = $this->reserve($this->cancelled());
        $this->gateway(fn () => $reply);
        $this->refunds->process($row->id);
        $this->assertSame($status, $row->refresh()->trang_thai->value);
        $this->assertSame(0, $row->so_tien_da_hoan);
    }

    private function issue(GiaoDichThanhToan $receipt): string
    {
        $response = $this->postJson('/admin/giao-dich/'.$receipt->id.'/hoan-tien/operation')
            ->assertOk()->assertJsonStructure(['data' => ['refund_operation_id', 'expires_at']]);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        return $response->json('data.refund_operation_id');
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['vai_tro' => 'admin']);
        $this->actingAs($admin);

        return $admin;
    }

    private function payload(string $token): array
    {
        return ['refund_operation_id' => $token, 'so_tien' => 30000, 'ly_do' => 'Hoàn một phần'];
    }

    public static function operations(): array
    {
        return [
            'FX01 same key and operation' => [false, 'key-A', 1, 30000],
            'FX02 retry with changed client key' => [false, 'key-B', 1, 30000],
            'FX03 FX24 independent operations with identical amount and reason' => [true, 'key-B', 2, 60000],
            'independent operations may share a client key' => [true, 'key-A', 2, 60000],
        ];
    }

    #[DataProvider('operations')]
    public function test_refund_operation_identity(bool $independent, string $key, int $count, int $held): void
    {
        $receipt = $this->cancelled();
        $this->assertSame(125000, $receipt->so_tien_thuc_thu);
        $this->admin();
        $url = route('momo.refund', $receipt->id);
        $first = $this->issue($receipt);
        $second = $independent ? $this->issue($receipt) : $first;
        $created = $this->postJson($url, $this->payload($first) + ['khoa_nghiep_vu' => 'key-A'])->assertCreated();
        $id = $created->json('data.id');
        $request = HoanTien::findOrFail($id)->ma_yeu_cau;
        $other = $this->postJson($url, $this->payload($second) + ['khoa_nghiep_vu' => $key])
            ->assertStatus($independent ? 201 : 200);
        $this->assertSame($independent, $id !== $other->json('data.id'));
        $rows = $receipt->hoanTiens()->choXuLy()->get();
        $this->assertCount($count, $rows);
        $this->assertSame($held, $rows->sum('so_tien_yeu_cau'));
        $this->assertCount($count, $rows->pluck('ma_yeu_cau')->unique());
        $this->assertSame($request, HoanTien::findOrFail($id)->ma_yeu_cau);
        Http::fake(['*/refund' => Http::response([], 503)]);
        foreach ($rows as $row) {
            $this->refunds->process($row->id);
        }
        Http::assertSentCount($count);
        $this->assertSame($held, (int) $receipt->hoanTiens()->canDoiSoat()->sum('so_tien_yeu_cau'));
    }

    public function test_fx07_fx22_fx23_retry_after_commit_or_double_click_dispatches_once(): void
    {
        Queue::fake();
        config(['queue.default' => 'database']);
        $receipt = $this->cancelled();
        $this->admin();
        $url = route('momo.refund', $receipt->id);
        $body = $this->payload($this->issue($receipt));
        $this->postJson($url, $body)->assertCreated(); // Caller loses the response.
        $pending = HoanTien::sole();
        $this->postJson($url, $body)->assertOk()->assertJsonPath('data.id', $pending->id)
            ->assertJsonPath('data.trang_thai', 'cho_xu_ly');
        $this->assertSame($pending->ma_yeu_cau, HoanTien::sole()->ma_yeu_cau);
        Queue::assertPushed(XuLyHoanTien::class, 1);
        Http::assertNothingSent();
    }

    public function test_fx08_fx21_completed_refund_replays_after_expiry_without_another_payment(): void
    {
        $receipt = $this->cancelled();
        $admin = $this->admin();
        $url = route('momo.refund', $receipt->id);
        $data = $this->payload($this->issue($receipt));
        $this->postJson($url, $data)->assertCreated();
        $row = HoanTien::sole();
        $this->gateway(fn () => []);
        $this->refunds->process($row->id);
        $this->travel(16)->minutes();
        $this->postJson($url, $data + ['khoa_nghiep_vu' => 'new-key'])->assertOk()
            ->assertJsonPath('data.id', $row->id)->assertJsonPath('data.trang_thai', 'thanh_cong');
        $this->postJson($url, ['so_tien' => 20000] + $data)->assertConflict();
        $this->admin();
        $this->postJson($url, $data)->assertUnprocessable();
        $this->actingAs($admin);
        $this->assertSame($row->ma_yeu_cau, HoanTien::sole()->ma_yeu_cau);
        $this->assertSame(30000, $row->refresh()->so_tien_da_hoan);
        Http::assertSentCount(1);
    }

    public function test_fx09_unknown_refund_replay_does_not_resubmit_or_release_cap(): void
    {
        $receipt = $this->cancelled();
        $this->admin();
        $url = route('momo.refund', $receipt->id);
        $data = $this->payload($this->issue($receipt));
        $this->postJson($url, $data)->assertCreated();
        $row = HoanTien::sole();
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;
            throw new ConnectionException('fixture timeout');
        });
        $this->refunds->process($row->id);
        $this->postJson($url, $data + ['khoa_nghiep_vu' => 'retry'])->assertOk()
            ->assertJsonPath('data.trang_thai', 'can_doi_soat');
        $this->postJson($url, ['so_tien' => 96000] + $this->payload($this->issue($receipt)))->assertConflict();
        $this->assertSame($row->ma_yeu_cau, HoanTien::sole()->ma_yeu_cau);
        $this->assertSame(1, $calls);
    }

    public function test_fx16_fx28_no_legacy_fallback_or_token_in_url(): void
    {
        $receipt = $this->cancelled();
        $this->admin();
        $url = route('momo.refund', $receipt->id);
        $old = ['so_tien' => 30000, 'ly_do' => 'Test'];
        foreach ([$old, $old + ['khoa_nghiep_vu' => 'key-A']] as $payload) {
            $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('refund_operation_id');
        }
        $this->postJson($url.'?refund_operation_id='.rawurlencode($this->issue($receipt)), $old)
            ->assertUnprocessable();
        $this->assertDatabaseCount('hoan_tien', 0);
        Http::assertNothingSent();
    }

    public function test_fx17_fx18_fx19_token_integrity_and_scope(): void
    {
        $receipt = $this->cancelled();
        $other = $this->attempt();
        $this->admin();
        $url = route('momo.refund', $receipt->id);
        $token = $this->issue($receipt);
        $claims = json_decode(Crypt::decryptString($token), true);
        $claims['purpose'] = 'another-operation';
        $this->postJson($url, $this->payload(Crypt::encryptString(json_encode($claims))))->assertUnprocessable();
        $envelope = json_decode(base64_decode($token), true);
        foreach (['mac', 'value'] as $field) {
            $copy = $envelope;
            $copy[$field][0] = $copy[$field][0] === 'a' ? 'b' : 'a';
            $this->postJson($url, $this->payload(base64_encode(json_encode($copy))))
                ->assertUnprocessable()->assertJsonValidationErrors('refund_operation_id');
        }
        $this->postJson($url, $this->payload('invalid'))->assertUnprocessable();
        $this->postJson($url, $this->payload($this->issue($other)))->assertUnprocessable();
        $this->admin();
        $this->postJson($url, $this->payload($token))->assertUnprocessable();
        $this->assertDatabaseCount('hoan_tien', 0);
        Http::assertNothingSent();
    }

    public function test_fx20_unused_expired_operation_never_creates_a_refund(): void
    {
        $receipt = $this->cancelled();
        $this->admin();
        $token = $this->issue($receipt);
        $this->travel(15)->minutes();
        $this->postJson(route('momo.refund', $receipt->id), $this->payload($token))
            ->assertUnprocessable()->assertJsonPath('error', 'REFUND_OPERATION_EXPIRED');
        $this->assertDatabaseCount('hoan_tien', 0);
        Http::assertNothingSent();
    }

    public function test_fx26_fx27_issuance_is_rate_limited_without_side_effects(): void
    {
        $receipt = $this->cancelled();
        $this->admin();
        $tokens = [];
        for ($i = 0; $i < 10; $i++) {
            $tokens[] = $this->issue($receipt);
        }
        $this->assertCount(10, array_unique($tokens));
        $this->postJson(route('momo.refund.issue', $receipt->id))->assertStatus(429);
        $this->assertDatabaseCount('hoan_tien', 0);
        Http::assertNothingSent();
    }

    public function test_fx13_fx27_issuance_and_confirmation_require_active_admin_and_csrf(): void
    {
        $receipt = $this->cancelled();
        $issue = route('momo.refund.issue', $receipt->id);
        $url = route('momo.refund', $receipt->id);
        $this->postJson($issue)->assertForbidden();
        auth()->logout();
        $this->postJson($issue)->assertUnauthorized();
        $admin = $this->admin();
        $body = $this->payload($this->issue($receipt));
        $admin->forceFill(['trang_thai' => 'vo_hieu_hoa'])->save();
        $this->postJson($url, $body)->assertForbidden();
        $this->actingAs($admin)->postJson($issue)->assertForbidden();
        $this->admin();
        app()->instance('env', 'local');
        $this->postJson($issue)->assertStatus(419);
        $this->postJson($url, $body)->assertStatus(419);
        $this->assertDatabaseCount('hoan_tien', 0);
    }

    public function test_fx11_fx29_fx30_auto_late_capture_from_query_and_ipn_has_one_namespace(): void
    {
        $receipt = $this->cancelled();
        $late = $this->attempt();
        $reference = 8000000000 + $late->id;
        $this->gateway(fn () => ['transId' => $reference]);
        $this->payments->reconcile($late->id);
        $this->payments->notify($this->signed($late));
        $this->payments->reconcile($late->id);
        $auto = HoanTien::sole();
        $this->assertSame('thanh_toan_trung', $auto->loai_ly_do);
        $this->assertSame('momo-auto:'.$late->id, $auto->khoa_nghiep_vu);
        $this->admin();
        $payload = $this->payload($this->issue($receipt)) + ['khoa_nghiep_vu' => $auto->khoa_nghiep_vu];
        $this->postJson(route('momo.refund', $receipt->id), $payload)->assertCreated();
        $manual = $receipt->hoanTiens()->sole();
        $this->assertStringStartsWith('admin-refund:v1:', $manual->khoa_nghiep_vu);
        $this->assertLessThanOrEqual(100, strlen($manual->khoa_nghiep_vu));
        $this->assertSame(1, $late->hoanTiens()->count());
        Http::assertSentCount(1);
    }

    public function test_admin_authorization_idempotency_and_cap(): void
    {
        $receipt = $this->cancelled();
        $url = route('momo.refund', $receipt->id);
        $data = ['so_tien' => 80000, 'ly_do' => 'Hủy đơn', 'khoa_nghiep_vu' => 'key', 'trang_thai' => 'thanh_cong'];
        $this->postJson($url, $data)->assertForbidden();
        auth()->logout();
        $this->postJson($url, $data)->assertUnauthorized();
        $this->actingAs(User::factory()->create(['vai_tro' => 'admin']));
        $this->postJson($url, [])->assertUnprocessable();
        $data['refund_operation_id'] = $this->issue($receipt);
        $this->postJson($url, $data)->assertCreated()->assertJsonPath('data.trang_thai', 'cho_xu_ly');
        $this->postJson($url, $data)->assertOk();
        $this->postJson($url, ['so_tien' => 1000] + $data)->assertConflict();
        $this->postJson($url, ['ly_do' => 'Khác'] + $data)->assertConflict();
        $this->postJson($url, ['refund_operation_id' => $this->issue($receipt), 'khoa_nghiep_vu' => 'another'] + $data)
            ->assertConflict();
        $this->assertDatabaseCount('hoan_tien', 1);
    }

    public function test_csrf_and_ineligible_receipt(): void
    {
        $attempt = $this->attempt();
        $this->actingAs(User::factory()->create(['vai_tro' => 'admin']));
        $url = route('momo.refund', $attempt->id);
        $data = ['so_tien' => 125000, 'ly_do' => 'Hủy', 'khoa_nghiep_vu' => 'key'];
        $data['refund_operation_id'] = $this->issue($attempt);
        $this->postJson($url, $data)->assertConflict();
        app()->instance('env', 'local');
        $this->postJson($url, $data)->assertStatus(419);
        $this->assertDatabaseCount('hoan_tien', 0);
    }

    public function test_duplicate_and_late_captures_reserve_once_without_touching_accepted_payment(): void
    {
        $this->cancelled();
        $second = $this->attempt();
        $this->payments->notify($this->signed($second));
        $this->payments->notify($this->signed($second));
        $this->assertSame('thanh_toan_trung', HoanTien::sole()->loai_ly_do);
        $this->gateway(fn () => []);
        $this->refunds->process(HoanTien::sole()->id);
        $this->assertSame('da_thanh_toan', $this->order->refresh()->trang_thai_thanh_toan->value);
    }
}
