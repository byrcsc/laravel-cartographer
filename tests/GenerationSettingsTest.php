<?php

declare(strict_types=1);

use Byrcsc\Cartographer\GenerationSettings;
use Byrcsc\Cartographer\RendererLimits;
use Workbench\App\Models\User;

it('falls back to the packaged defaults for every missing key', function (): void {
    $settings = GenerationSettings::fromArray([]);

    expect($settings->paths)->toBe([])
        ->and($settings->excludeModels)->toBe([])
        ->and($settings->connection)->toBeNull()
        ->and($settings->output)->toBe('docs/erd.md')
        ->and($settings->format)->toBe('markdown')
        ->and($settings->columnMode)->toBe('all')
        ->and($settings->columnExcludes)->toBe([])
        ->and($settings->excludeRelations)->toBe([])
        ->and($settings->strictTypesOnly)->toBeFalse()
        ->and($settings->limits->maxTextSize)->toBe(RendererLimits::DEFAULT_MAX_TEXT_SIZE)
        ->and($settings->limits->maxEdges)->toBe(RendererLimits::DEFAULT_MAX_EDGES)
        ->and($settings->seeds)->toBe([])
        ->and($settings->depth)->toBeNull();
});

it('defaults a limit that a partial published config left out', function (): void {
    $settings = GenerationSettings::fromArray(['limits' => ['max_edges' => 10]]);

    expect($settings->limits->maxEdges)->toBe(10)
        ->and($settings->limits->maxTextSize)->toBe(RendererLimits::DEFAULT_MAX_TEXT_SIZE);
});

it('keeps an explicit null limit rather than defaulting it', function (): void {
    $settings = GenerationSettings::fromArray(['limits' => ['max_text_size' => null]]);

    expect($settings->limits->maxTextSize)->toBeNull()
        ->and($settings->limits->maxEdges)->toBe(RendererLimits::DEFAULT_MAX_EDGES);
});

it('reads and trims every configured value', function (): void {
    $settings = GenerationSettings::fromArray([
        'paths' => ['  app/Models  '],
        'exclude_models' => [User::class],
        'connection' => ' pgsql ',
        'output' => ' docs/schema.mmd ',
        'format' => 'mmd',
        'columns' => ['mode' => 'keys', 'exclude' => [User::class => [' remember_token ']]],
        'relations' => ['exclude' => ['morph'], 'strict_types_only' => true],
    ]);

    expect($settings->paths)->toBe(['app/Models'])
        ->and($settings->excludeModels)->toBe([User::class])
        ->and($settings->connection)->toBe('pgsql')
        ->and($settings->output)->toBe('docs/schema.mmd')
        ->and($settings->format)->toBe('mmd')
        ->and($settings->columnMode)->toBe('keys')
        ->and($settings->columnExcludes)->toBe([User::class => ['remember_token']])
        ->and($settings->excludeRelations)->toBe(['morph'])
        ->and($settings->strictTypesOnly)->toBeTrue();
});

it('overrides only what a command line option supplies', function (): void {
    $settings = GenerationSettings::fromArray([
        'format' => 'mmd',
        'columns' => ['mode' => 'keys'],
        'relations' => ['exclude' => ['morph']],
    ])->with(format: 'markdown', seeds: ['Post'], depth: 1);

    expect($settings->format)->toBe('markdown')
        ->and($settings->columnMode)->toBe('keys')
        ->and($settings->excludeRelations)->toBe(['morph'])
        ->and($settings->seeds)->toBe(['Post'])
        ->and($settings->depth)->toBe(1);
});

it('resolves a relative output path against the project root', function (): void {
    $settings = GenerationSettings::fromArray(['output' => 'docs/erd.md']);

    expect($settings->outputPath('/app'))->toBe('/app'.DIRECTORY_SEPARATOR.'docs/erd.md')
        ->and($settings->outputPath('/app/'))->toBe('/app'.DIRECTORY_SEPARATOR.'docs/erd.md');
});

it('leaves an absolute output path alone', function (string $output): void {
    expect(GenerationSettings::fromArray(['output' => $output])->outputPath('/app'))->toBe($output);
})->with([
    'unix' => ['/var/docs/erd.md'],
    'windows drive' => ['C:\\docs\\erd.md'],
    'unc' => ['\\\\server\\docs\\erd.md'],
]);

it('rejects invalid configuration by name', function (array $config, string $message): void {
    expect(fn () => GenerationSettings::fromArray($config))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'output' => [['output' => '  '], '[cartographer.output] must be a non-empty string.'],
    'format' => [['format' => 'svg'], 'Format must be one of: markdown, mmd.'],
    'column mode' => [['columns' => ['mode' => 'everything']], 'Column mode must be one of: all, keys, none.'],
    'connection' => [['connection' => 5], '[cartographer.connection] must be null or a non-empty string.'],
    'paths' => [['paths' => 'app/Models'], '[cartographer.paths] must be an array of strings.'],
    'path item' => [['paths' => ['']], '[cartographer.paths] must contain only non-empty strings.'],
    'exclude models' => [['exclude_models' => ['NotAModel']], '[cartographer.exclude_models] must contain only Eloquent model class names.'],
    'strict types' => [['relations' => ['strict_types_only' => 'yes']], '[cartographer.relations.strict_types_only] must be a boolean.'],
    'column excludes' => [['columns' => ['exclude' => ['NotAModel' => []]]], '[cartographer.columns.exclude] must map Eloquent model classes'],
    'column name' => [['columns' => ['exclude' => [User::class => ['']]]], '[cartographer.columns.exclude] must contain only non-empty column names.'],
    'limit' => [['limits' => ['max_edges' => 0]], '[cartographer.limits.max_edges] must be null or a positive integer.'],
]);

it('rejects a negative depth', function (): void {
    expect(fn () => GenerationSettings::fromArray([])->with(depth: -1))
        ->toThrow(InvalidArgumentException::class, 'Depth must be zero or a positive integer.');
});
