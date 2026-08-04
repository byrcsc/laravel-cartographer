<?php

declare(strict_types=1);

use Byrcsc\Cartographer\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

function activeTestDatabaseConnection(): string
{
    $connection = config('database.default');

    if (! is_string($connection) || $connection === '') {
        throw new RuntimeException('The active test database connection is not configured.');
    }

    return $connection;
}
