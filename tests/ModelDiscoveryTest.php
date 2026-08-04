<?php

declare(strict_types=1);

use Byrcsc\Cartographer\ModelDiscovery;
use Byrcsc\Cartographer\Tests\Fixtures\Discovery\AbstractFixture;
use Byrcsc\Cartographer\Tests\Fixtures\Discovery\FixtureTrait;
use Byrcsc\Cartographer\Tests\Fixtures\Discovery\Modules\Billing\Models\Invoice;
use Byrcsc\Cartographer\Tests\Fixtures\Discovery\Modules\Sales\Models\Order;
use Workbench\App\Models\BaseModel;
use Workbench\App\Models\Category;
use Workbench\App\Models\Comment;
use Workbench\App\Models\Document;
use Workbench\App\Models\Ghost;
use Workbench\App\Models\Post;
use Workbench\App\Models\Tag;
use Workbench\App\Models\Telemetry;
use Workbench\App\Models\User;

it('discovers only concrete eloquent models in deterministic order', function (): void {
    $discovery = new ModelDiscovery([
        __DIR__.'/../workbench/app/Models',
        __DIR__.'/../workbench/app/Models',
    ]);

    $first = $discovery->discover();
    $second = $discovery->discover();

    expect($first)->toBe($second)
        ->and($first)->toBe([
            Category::class,
            Comment::class,
            Document::class,
            Ghost::class,
            Post::class,
            Tag::class,
            Telemetry::class,
            User::class,
        ])
        ->and($first)->not->toContain(BaseModel::class)
        ->and($first)->toBe(array_values(array_unique($first)));

    $sorted = $first;
    sort($sorted);

    expect($first)->toBe($sorted);
});

it('skips abstract classes traits non-class files and anonymous classes', function (): void {
    $models = (new ModelDiscovery([
        __DIR__.'/Fixtures/Discovery',
    ]))->discover();

    expect($models)->toBe([Invoice::class, Order::class])
        ->and($models)->not->toContain(AbstractFixture::class, FixtureTrait::class);
});

it('does not treat anonymous classes or class constants as declarations', function (): void {
    $models = (new ModelDiscovery([
        __DIR__.'/Fixtures/Discovery/AnonymousOnly',
    ]))->discover();

    expect($models)->toBe([]);
});

it('expands globbed model paths', function (): void {
    $models = (new ModelDiscovery([
        __DIR__.'/Fixtures/Discovery/Modules/*/Models',
    ]))->discover();

    expect($models)->toBe([Invoice::class, Order::class]);
});

it('excludes configured models', function (): void {
    $models = (new ModelDiscovery([
        __DIR__.'/../workbench/app/Models',
    ], [Post::class]))->discover();

    expect($models)->not->toContain(Post::class);
});

it('warns when a configured path does not exist', function (): void {
    $warnings = [];

    $models = (new ModelDiscovery(
        [__DIR__.'/Fixtures/Discovery/missing-*'],
        warn: function (string $message) use (&$warnings): void {
            $warnings[] = $message;
        },
    ))->discover();

    expect($models)->toBe([])
        ->and($warnings)->toBe([
            'Model discovery path matched no directories: '.__DIR__.'/Fixtures/Discovery/missing-*',
        ]);
});
