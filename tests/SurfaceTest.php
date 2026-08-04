<?php

declare(strict_types=1);

use Byrcsc\Cartographer\CartographerServiceProvider;
use Byrcsc\Cartographer\Commands\ErdCommand;
use Byrcsc\Cartographer\ModelDiscovery;
use Byrcsc\Cartographer\Relationship;
use Byrcsc\Cartographer\RelationshipDetector;

/**
 * The public surface of the package. Every class a consumer may reference by
 * name belongs here, and this list grows with each issue. A rename that is not
 * reflected here is a breaking change that slipped through.
 */
dataset('public surface', [
    CartographerServiceProvider::class,
    ErdCommand::class,
    ModelDiscovery::class,
    Relationship::class,
    RelationshipDetector::class,
]);

it('exposes every public class', function (string $class): void {
    expect(class_exists($class))->toBeTrue();
})->with('public surface');

it('registers the service provider', function (): void {
    expect(app()->getProviders(CartographerServiceProvider::class))->not->toBeEmpty();
});

it('merges the package config', function (): void {
    expect(config('cartographer.output'))->toBe('docs/erd.md')
        ->and(config('cartographer.columns.mode'))->toBe('all')
        ->and(config('cartographer.relations.strict_types_only'))->toBeFalse()
        ->and(config('cartographer.connection'))->toBeNull();
});
