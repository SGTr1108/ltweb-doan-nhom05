<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\QueryException;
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

        $tables = ['users', 'don_hang', 'giao_dich_thanh_toan'];
        $this->assertSame(3, $db->table('information_schema.tables')->where('TABLE_SCHEMA', 'ltw01_bookstore_test')
            ->where('ENGINE', 'InnoDB')->whereIn('TABLE_NAME', $tables)->count());
        $before = array_map(fn ($table) => $db->table($table)->count(), $tables);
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

            // Independent session contends for the fixture lock. Neither session commits.
            $other->statement('SET SESSION innodb_lock_wait_timeout = 1');
            $other->beginTransaction();
            try {
                $other->table('don_hang')->where('id', $this->order->id)->lockForUpdate()->first();
                $this->fail('Expected InnoDB lock contention');
            } catch (QueryException $e) {
                $this->assertSame(1205, $e->errorInfo[1]);
            } finally {
                $other->rollBack();
            }
        } finally {
            $db->rollBack();
            DB::purge('contender');
        }
        $this->assertSame(0, $db->transactionLevel());
        $this->assertSame($before, array_map(fn ($table) => $db->table($table)->count(), $tables));
        $this->assertDatabaseMissing('don_hang', ['ma_don_hang' => $this->order->ma_don_hang]);
    }
}
