<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        // This runs before setUpTraits() can invoke RefreshDatabase.
        if (getenv('GI03B_ISOLATE') === '1' || static::class === Feature\IntegrationSafetyTest::class || isset($this->traitsUsedByTest[RefreshDatabase::class])) {
            $expected = [
                'app.env' => 'testing', 'database.default' => 'sqlite',
                'database.connections.sqlite.driver' => 'sqlite',
                'database.connections.sqlite.database' => ':memory:',
                'cache.default' => 'array', 'session.driver' => 'array',
                'mail.default' => 'array', 'queue.default' => 'sync',
            ];
            foreach ($expected as $key => $value) {
                if (config($key) !== $value) {
                    throw new \LogicException("Unsafe test configuration: $key");
                }
            }
            $sqlite = config('database.connections.sqlite');
            if ($app->configurationIsCached() || ! $app->environment('testing') ||
                env('DB_URL') || ! empty($sqlite['url']) || isset($sqlite['read']) || isset($sqlite['write'])) {
                throw new \LogicException('Unsafe test database overrides');
            }
            config(['database.connections' => ['sqlite' => $sqlite]]);
            $pdo = $app['db']->connection()->getPdo();
            if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'sqlite' ||
                $pdo->query('PRAGMA database_list')->fetchColumn(2) !== '') {
                throw new \LogicException('Expected SQLite in memory');
            }
            Http::preventStrayRequests();
        }

        return $app;
    }
}
