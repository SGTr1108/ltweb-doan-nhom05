<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HoanTien;
use App\Models\User;
use App\Services\HoanTienService;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('mariadb-payment')]
class MoMoMariaDbTest extends TestCase
{
    use MoMoFixtures;

    public function test_mariadb_receipts_and_competing_order_lock(): void
    {
        if (getenv('LU16_MARIADB_TEST') !== '1') {
            $this->markTestSkipped('Explicit MariaDB payment opt-in required.');
        }
        $this->assertTrue(app()->environment('testing') && ! app()->configurationIsCached());
        $driver = config('database.default');
        $this->assertContains($driver, ['mysql', 'mariadb']);
        $this->assertSame('ltw01_bookstore_test', config("database.connections.$driver.database"));
        $this->assertEmpty(config("database.connections.$driver.url"));
        $db = DB::connection();
        config(['database.connections.contender' => config("database.connections.$driver")]);
        $other = DB::connection('contender');
        foreach ([$db, $other] as $connection) {
            $this->assertSame('ltw01_bookstore_test', $connection->getDatabaseName());
            $info = $connection->selectOne('SELECT DATABASE() db, VERSION() version', [], false);
            $this->assertSame('ltw01_bookstore_test', $info->db);
            $this->assertStringContainsStringIgnoringCase('MariaDB', $info->version);
        }

        $tables = ['users', 'don_hang', 'giao_dich_thanh_toan', 'hoan_tien'];
        $this->assertSame(4, $db->table('information_schema.tables')->where('TABLE_SCHEMA', 'ltw01_bookstore_test')
            ->where('ENGINE', 'InnoDB')->whereIn('TABLE_NAME', $tables)->count());
        $snapshot = fn () => array_map(fn ($table) => hash('sha256',
            serialize($db->table($table)->orderBy('id')->get()->all())), $tables);
        $before = $snapshot();
        $db->beginTransaction();
        try {
            $this->makeOrder();
            $first = $this->attempt();
            $second = $this->attempt();
            $this->postJson(route('momo.ipn'), $this->signed($first))->assertNoContent();
            $this->postJson(route('momo.ipn'), $this->signed($first))->assertNoContent();
            $this->postJson(route('momo.ipn'), $this->signed($second))->assertNoContent();
            $this->assertSame($first->id, $this->order->refresh()->giao_dich_duoc_chap_nhan_id);
            $this->assertSame('thanh_toan_trung', $second->refresh()->ly_do_bat_thuong);

            $auto = $second->hoanTiens()->sole();
            $this->assertSame(125000, $auto->so_tien_yeu_cau);
            $this->order->forceFill(['trang_thai' => 'da_huy', 'huy_at' => now(), 'ly_do_huy' => 'Test'])->save();
            $refunds = app(HoanTienService::class);
            $admin = User::factory()->create(['vai_tro' => 'admin']);
            $this->actingAs($admin);
            $issue = fn () => $this->postJson(route('momo.refund.issue', $first->id))
                ->assertOk()->json('data.refund_operation_id');
            $token = $issue();
            $otherToken = $issue();
            $this->assertNotSame($token, $otherToken);
            $refund = $refunds->confirm($first, $token, 80000, 'Test', $admin);
            $key = $refund->khoa_nghiep_vu;
            $this->assertSame($refund->id, $refunds->confirm($first, $token, 80000, 'Test', $admin)->id);
            $refund->forceFill(['trang_thai' => 'can_doi_soat'])->save();
            $this->assertSame('can_doi_soat', $refund->refresh()->trang_thai->value);
            try {
                $copy = $refund->replicate(['ma_hoan_tien', 'ma_yeu_cau']);
                $copy->forceFill(['ma_hoan_tien' => 'dup-'.$first->id, 'ma_yeu_cau' => 'dup-'.$first->id])->save();
                $this->fail('Expected business key uniqueness');
            } catch (UniqueConstraintViolationException $e) {
                $this->assertSame(1062, $e->errorInfo[1]);
                $this->assertStringContainsString('khoa_nghiep_vu', $e->getMessage());
            }
            // Independent session contends for the fixture lock. Neither session commits.
            $other->statement('SET SESSION innodb_lock_wait_timeout = 1');
            $other->beginTransaction();
            try {
                DB::usingConnection('contender', fn () =>
                    $refunds->confirm($first, $otherToken, 80000, 'Test', $admin));
                $this->fail('Expected InnoDB lock contention');
            } catch (DeadlockException|QueryException $e) {
                $query = $e instanceof DeadlockException ? $e->getPrevious() : $e;
                $this->assertInstanceOf(QueryException::class, $query);
                $this->assertSame(1205, $query->errorInfo[1]);
            } finally {
                $other->rollBack();
            }
            try {
                $refunds->confirm($first, $otherToken, 80000, 'Test', $admin);
                $this->fail('Expected cap rejection');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(409, $e->getStatusCode());
            }
            $this->assertSame(1, $first->hoanTiens()->count());
        } finally {
            $db->rollBack();
            DB::purge('contender');
        }
        $this->assertSame(0, $db->transactionLevel());
        $this->assertSame($before, $snapshot());
        $this->assertFalse(HoanTien::where('khoa_nghiep_vu', $key)->exists());
        $this->assertDatabaseMissing('don_hang', ['ma_don_hang' => $this->order->ma_don_hang]);
    }
}
