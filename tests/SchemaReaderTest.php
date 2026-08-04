<?php

declare(strict_types=1);

use Byrcsc\Cartographer\SchemaReader;
use Byrcsc\Cartographer\SchemaReadException;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\DB;

it('reads tables columns indexes and foreign keys deterministically', function (): void {
    $schema = app(SchemaReader::class)->read();
    $second = app(SchemaReader::class)->read();

    expect($schema)->toEqual($second)
        ->and(array_column($schema->tables, 'name'))->toContain('users', 'posts', 'documents');

    $users = $schema->table('users');
    $posts = $schema->table('posts');
    $documents = $schema->table('documents');

    expect($users)->not->toBeNull()
        ->and($users?->column('id')?->type)->toBe('bigint')
        ->and($users?->column('remember_token')?->nullable)->toBeTrue()
        ->and($users?->hasUniqueColumn('email'))->toBeTrue()
        ->and($posts?->foreignKeyFor('author_id')?->referencedTable)->toBe('users')
        ->and($posts?->foreignKeyFor('author_id')?->referencedColumns)->toBe(['id'])
        ->and($documents?->hasPrimaryColumn('id'))->toBeTrue();
});

it('matches the normalized cross-driver schema snapshot', function (): void {
    $schema = json_encode(
        app(SchemaReader::class)->read(),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
    );

    expect($schema)->toMatchSnapshot();
});

it('uses configured connections and explicit overrides', function (): void {
    $connection = activeTestDatabaseConnection();
    $configured = new SchemaReader(app(DatabaseManager::class), $connection);
    $reader = new SchemaReader(app(DatabaseManager::class), 'broken_schema');

    $schema = $reader->read($connection);

    expect($configured->read()->table('users'))->not->toBeNull()
        ->and($schema->table('users'))->not->toBeNull();
});

it('resolves the configured connection through the service container', function (): void {
    config()->set('cartographer.connection', 'broken_schema');
    app()->forgetInstance(SchemaReader::class);

    expect(fn () => app(SchemaReader::class)->read())
        ->toThrow(SchemaReadException::class, 'database connection [broken_schema]')
        ->and(app(SchemaReader::class)->read(activeTestDatabaseConnection())->table('users'))->not->toBeNull();
});

it('never reads rows from user tables', function (): void {
    DB::flushQueryLog();
    DB::enableQueryLog();

    app(SchemaReader::class)->read();

    $queries = array_column(DB::getQueryLog(), 'query');

    $sql = implode('\n', $queries);

    foreach (['users', 'categories', 'posts', 'comments', 'tags', 'post_tag', 'taggables', 'documents', 'telemetry_events', 'legacy_audit_log'] as $table) {
        expect($sql)->not->toMatch(
            '/\b(?:from|join)\s+(?:["`\w]+\.)?["`]?'.preg_quote($table, '/').'["`]?\b/i',
        );
    }
});

it('reports an actionable connection error', function (): void {
    config()->set('database.connections.broken_schema', [
        'driver' => 'sqlite',
        'database' => '/definitely/missing/cartographer.sqlite',
        'prefix' => '',
    ]);

    expect(fn () => app(SchemaReader::class)->read('broken_schema'))
        ->toThrow(SchemaReadException::class, 'Unable to introspect database connection [broken_schema]');
});

it('passes unknown types through unchanged', function (): void {
    $reader = new SchemaReader(app(DatabaseManager::class));

    expect($reader->normalizeType(' Future_Vector_Type '))->toBe(' Future_Vector_Type ');
});
