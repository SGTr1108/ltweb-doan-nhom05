<?php

namespace Tests\Feature;

use App\Contracts\GioHangServiceInterface;
use App\Models\User;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartMergeRestartTest extends TestCase
{
    public function test_marker_survives_failed_session_cleanup_and_application_restart(): void
    {
        if (getenv('GI03B_ISOLATE') !== '1') {
            $this->markTestSkipped('Requires the integration database guard.');
        }
        $pdo = DB::connection()->getPdo();
        $this->assertSame('sqlite', $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));
        $this->assertSame('', $pdo->query('PRAGMA database_list')->fetchColumn(2));
        $this->artisan('migrate')->assertSuccessful();
        $table = 'lich_su_hop_nhat_gio_hang';
        $this->assertTrue(Schema::hasIndex($table, ['user_id', 'merge_token'], 'unique'));
        $this->assertSame('users', Schema::getForeignKeys($table)[0]['foreign_table']);
        $user = User::factory()->create();
        $snapshot = ['guest_cart_items' => [999 => 1], 'guest_cart_merge_token' => (string) Str::uuid()];
        $session = new class('test', new ArraySessionHandler(120)) extends Store
        {
            public function forget($keys)
            {
                throw new \RuntimeException('session unavailable');
            }
        };
        $session->put($snapshot);
        try {
            app(GioHangServiceInterface::class)->hopNhatGioKhach($user, $session);
            $this->fail();
        } catch (\RuntimeException $e) {
            $this->assertSame('session unavailable', $e->getMessage());
        }
        $this->assertDatabaseCount($table, 1);

        // Boot a new container, keep only the guarded in-memory PDO.
        $this->refreshApplication();
        DB::connection()->setPdo($pdo);
        session()->put($snapshot);
        $result = app(GioHangServiceInterface::class)->hopNhatGioKhach(User::findOrFail($user->id), session()->driver());

        $this->assertTrue($result->replayed);
        $this->assertNotEmpty($result->warnings);
        $this->assertFalse(session()->has('guest_cart_items'));
        $this->assertDatabaseCount($table, 1);
    }
}
