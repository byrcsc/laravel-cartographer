<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer\Tests;

use Byrcsc\Cartographer\CartographerServiceProvider;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Artisan;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    use WithWorkbench;

    protected function setUp(): void
    {
        parent::setUp();

        // migrate:fresh rather than migrate: the CI matrix runs MySQL and
        // PostgreSQL, where the database survives between tests.
        Artisan::call('migrate:fresh', [
            '--path' => __DIR__.'/../workbench/database/migrations',
            '--realpath' => true,
        ]);
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            CartographerServiceProvider::class,
        ];
    }

    /**
     * The CI matrix drives the driver through DB_CONNECTION, so the same
     * suite runs against SQLite, MySQL and PostgreSQL unchanged.
     */
    protected function defineEnvironment($app): void
    {
        $connection = Env::get('DB_CONNECTION', 'testing');

        $app['config']->set('database.default', is_string($connection) ? $connection : 'testing');
    }
}
