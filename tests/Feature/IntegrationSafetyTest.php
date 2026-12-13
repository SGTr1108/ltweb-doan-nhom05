<?php

namespace Tests\Feature;

use Tests\TestCase;

class IntegrationSafetyTest extends TestCase
{
    public function test_isolation_before_database_work(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertFalse(app()->configurationIsCached());
        $this->assertEmpty(env('DB_URL'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('array', config('mail.default'));
        $this->assertSame('sync', config('queue.default'));
        $this->assertTrue(\Illuminate\Support\Facades\Http::preventingStrayRequests());
        $this->assertSame('', app('db')->connection()->getPdo()->query('PRAGMA database_list')->fetchColumn(2));
        $this->assertSame(['sqlite'], array_keys(config('database.connections')));
        $this->assertSame(':memory:', app('db')->connection()->getDatabaseName());
        $this->assertSame('sqlite', app('db')->connection()->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME));
    }
}
