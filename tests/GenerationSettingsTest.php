<?php

declare(strict_types=1);

use Byrcsc\Cartographer\DiagramGroup;
use Byrcsc\Cartographer\GenerationOverrides;
use Byrcsc\Cartographer\GenerationSettings;
use Byrcsc\Cartographer\RendererLimits;
use Workbench\App\Models\Post;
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
    ])->with(new GenerationOverrides(format: 'markdown', seeds: ['Post'], depth: 1));

    expect($settings->format)->toBe('markdown')
        ->and($settings->columnMode)->toBe('keys')
        ->and($settings->excludeRelations)->toBe(['morph'])
        ->and($settings->seeds)->toBe(['Post'])
        ->and($settings->depth)->toBe(1);
});

it('resolves a relative output path against the project root', function (): void {
    $settings = GenerationSettings::fromArray(['output' => 'docs/erd.md']);

    expect(GenerationSettings::resolvePath($settings->output, '/app'))->toBe('/app'.DIRECTORY_SEPARATOR.'docs/erd.md')
        ->and(GenerationSettings::resolvePath($settings->output, '/app/'))->toBe('/app'.DIRECTORY_SEPARATOR.'docs/erd.md');
});

it('leaves an absolute output path alone', function (string $output): void {
    expect(GenerationSettings::resolvePath($output, '/app'))->toBe($output);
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
    'format' => [['format' => 'gif'], 'Format must be one of: markdown, mmd, svg, png.'],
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

it('reads a user theme preset and the export defaults', function (): void {
    $settings = GenerationSettings::fromArray([
        'themes' => ['midnight' => ['themeVariables' => [' background ' => '#11131a'], 'font' => 'sans']],
        'export' => ['theme' => 'midnight', 'font' => 'mono'],
    ]);

    expect($settings->themes['midnight']->themeVariables)->toBe(['background' => '#11131a'])
        ->and($settings->themes['midnight']->font)->toBe('sans')
        ->and($settings->theme)->toBe('midnight')
        ->and($settings->font)->toBe('mono')
        ->and($settings->themePreset())->toBeNull();
});

it('resolves the preset once for an image format', function (): void {
    $settings = GenerationSettings::fromArray([
        'format' => 'svg',
        'themes' => ['midnight' => ['themeVariables' => ['background' => '#11131a'], 'font' => 'sans']],
        'export' => ['theme' => 'midnight', 'font' => 'mono'],
    ]);

    expect($settings->themePreset())->not->toBeNull()
        ->and($settings->themePreset()?->font)->toBe('mono')
        ->and($settings->themePreset())->toBe($settings->themePreset());
});

it('ignores an unresolvable theme on a text format', function (): void {
    $settings = GenerationSettings::fromArray(['export' => ['theme' => 'solarized', 'font' => 'comic']]);

    expect($settings->themePreset())->toBeNull()
        ->and($settings->mermaidConfig())->toBe([]);
});

it('defaults a user preset without a font to the mono stack', function (): void {
    $settings = GenerationSettings::fromArray([
        'themes' => ['midnight' => ['themeVariables' => ['background' => '#11131a']]],
    ]);

    expect($settings->themes['midnight']->font)->toBe('mono');
});

it('carries no renderer config for a text format', function (): void {
    expect(GenerationSettings::fromArray(['export' => ['theme' => 'dracula']])->mermaidConfig())->toBe([])
        ->and(GenerationSettings::fromArray(['format' => 'svg', 'export' => ['theme' => 'dracula']])->mermaidConfig())
        ->toHaveKey('themeVariables');
});

it('rejects an invalid theme definition by name', function (array $config, string $message): void {
    expect(fn () => GenerationSettings::fromArray($config))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'not an array' => [['themes' => 'midnight'], '[cartographer.themes] must be an array keyed by theme name.'],
    'blank name' => [['themes' => ['' => ['themeVariables' => []]]], '[cartographer.themes] must be keyed by non-empty theme names.'],
    'no variables' => [['themes' => ['midnight' => ['font' => 'sans']]], '[cartographer.themes.midnight.themeVariables] must be an array of Mermaid theme variables.'],
    'non string variable' => [['themes' => ['midnight' => ['themeVariables' => ['background' => 5]]]], '[cartographer.themes.midnight.themeVariables] must map variable names to strings.'],
    'unknown font' => [['themes' => ['midnight' => ['themeVariables' => [], 'font' => 'comic']]], '[cartographer.themes.midnight.font] must be one of: mono, sans, default.'],
    'unknown theme' => [['format' => 'svg', 'export' => ['theme' => 'solarized']], 'Unknown theme [solarized]. Available themes: dracula, light.'],
    'unknown export font' => [['format' => 'svg', 'export' => ['font' => 'comic']], 'Unknown font [comic]. Available fonts: mono, sans, default.'],
]);

it('rejects a negative depth', function (): void {
    expect(fn () => GenerationSettings::fromArray([])->with(new GenerationOverrides(depth: -1)))
        ->toThrow(InvalidArgumentException::class, 'Depth must be zero or a positive integer.');
});

it('renders the full diagram then every group in config order', function (): void {
    $settings = GenerationSettings::fromArray([
        'output' => 'docs/erd.md',
        'groups' => ['content' => [Post::class], 'people' => [User::class]],
    ]);
    $targets = $settings->targets();

    expect($targets)->toHaveCount(3)
        ->and($targets[0]->output)->toBe('docs/erd.md')
        ->and($targets[0]->scope)->toBeNull()
        ->and($targets[0]->group)->toBeNull()
        ->and($targets[1]->output)->toBe('docs/erd/content.md')
        ->and($targets[1]->scope)->toBe([Post::class])
        ->and($targets[1]->group)->toBe('content')
        ->and($targets[2]->output)->toBe('docs/erd/people.md');
});

it('accepts the long group form with an output override', function (): void {
    $settings = GenerationSettings::fromArray([
        'groups' => ['content' => ['models' => [Post::class], 'output' => 'docs/content.md']],
    ]);

    expect($settings->groups['content'])->toBeInstanceOf(DiagramGroup::class)
        ->and($settings->groups['content']->models)->toBe([Post::class])
        ->and($settings->targets()[1]->output)->toBe('docs/content.md');
});

it('derives a group output from the main output', function (string $output, string $expected): void {
    $settings = GenerationSettings::fromArray(['output' => $output]);

    expect($settings->groupOutput(new DiagramGroup('content', [Post::class])))->toBe($expected);
})->with([
    'nested' => ['docs/erd.md', 'docs/erd/content.md'],
    'raw mmd' => ['docs/schema.mmd', 'docs/schema/content.mmd'],
    'project root' => ['erd.md', 'erd/content.md'],
    'no extension' => ['docs/erd', 'docs/erd-content.md'],
]);

it('narrows to the named group only', function (): void {
    $targets = GenerationSettings::fromArray([
        'groups' => ['content' => [Post::class], 'people' => [User::class]],
    ])->with(new GenerationOverrides(group: 'people'))->targets();

    expect($targets)->toHaveCount(1)
        ->and($targets[0]->group)->toBe('people');
});

it('fails an unknown group name listing what is configured', function (): void {
    $settings = GenerationSettings::fromArray([
        'groups' => ['content' => [Post::class]],
    ])->with(new GenerationOverrides(group: 'billing'));

    expect(fn () => $settings->targets())
        ->toThrow(InvalidArgumentException::class, 'Unknown group [billing]. Configured groups: content.');
});

it('leaves group files alone on an ad-hoc run', function (GenerationOverrides $overrides): void {
    $targets = GenerationSettings::fromArray([
        'groups' => ['content' => [Post::class]],
    ])->with($overrides)->targets();

    expect($targets)->toHaveCount(1)
        ->and($targets[0]->group)->toBeNull();
})->with([
    'only' => [new GenerationOverrides(only: ['Post'])],
    'except' => [new GenerationOverrides(except: ['Post'])],
    'seeds' => [new GenerationOverrides(seeds: ['Post'])],
    'depth' => [new GenerationOverrides(depth: 1)],
    'output' => [new GenerationOverrides(output: 'docs/other.md')],
    'stdout' => [new GenerationOverrides(stdout: true)],
]);

it('scopes the main diagram to --only', function (): void {
    $targets = GenerationSettings::fromArray([])
        ->with(new GenerationOverrides(only: ['Post', 'Category']))
        ->targets();

    expect($targets[0]->scope)->toBe(['Post', 'Category']);
});

it('rejects an invalid group definition by name', function (array $config, string $message): void {
    expect(fn () => GenerationSettings::fromArray($config))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'not an array' => [['groups' => 'billing'], '[cartographer.groups] must be an array keyed by group name.'],
    'blank name' => [['groups' => ['' => [Post::class]]], '[cartographer.groups] must be keyed by non-empty group names.'],
    'scalar definition' => [['groups' => ['content' => Post::class]], '[cartographer.groups.content] must be a list of model classes'],
    'empty models' => [['groups' => ['content' => []]], '[cartographer.groups.content.models] must list at least one model.'],
    'not a model' => [['groups' => ['content' => ['NotAModel']]], '[cartographer.groups.content.models] must contain only Eloquent model class names.'],
    'blank output' => [['groups' => ['content' => ['models' => [Post::class], 'output' => ' ']]], '[cartographer.groups.content.output] must be a non-empty string.'],
]);
