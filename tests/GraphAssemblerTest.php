<?php

declare(strict_types=1);

use Byrcsc\Cartographer\Graph;
use Byrcsc\Cartographer\GraphAssembler;
use Byrcsc\Cartographer\GraphAssemblyException;
use Byrcsc\Cartographer\ModelDiscovery;
use Byrcsc\Cartographer\RelationshipDetector;
use Byrcsc\Cartographer\SchemaReader;
use Workbench\App\Models\Post;

/**
 * @param  list<string>  $seeds
 * @param  list<string>  $excludes
 */
function assembleFixtureGraph(
    array $seeds = [],
    ?int $depth = null,
    array $excludes = [],
    ?Closure $warn = null,
): Graph {
    $models = (new ModelDiscovery([__DIR__.'/../workbench/app/Models']))->discover();

    return (new GraphAssembler(new RelationshipDetector, $warn))->assemble(
        $models,
        app(SchemaReader::class)->read(),
        $seeds,
        $depth,
        $excludes,
    );
}

it('assembles a deterministic full graph with reached pivot entities', function (): void {
    $first = assembleFixtureGraph();
    $second = assembleFixtureGraph();

    expect($first)->toEqual($second)
        ->and($first->edges)->toHaveCount(24);

    $edges = array_map(
        fn ($edge): string => implode('|', [$edge->source, $edge->target, $edge->type, $edge->name]),
        $first->edges,
    );

    expect($edges)->toBe([
        'categories|categories|belongs_to|parent',
        'categories|categories|has_many|children',
        'categories|posts|has_many|posts',
        'comments|posts|morph_to|commentable',
        'comments|users|belongs_to|author',
        'comments|users|morph_to|commentable',
        'documents|users|belongs_to|owner',
        'posts|categories|belongs_to|category',
        'posts|comments|morph_many|comments',
        'posts|comments|morph_one|featuredComment',
        'posts|tags|belongs_to_many|tags',
        'posts|tags|morph_to_many|morphTags',
        'posts|users|belongs_to|author',
        'tags|posts|belongs_to_many|posts',
        'tags|posts|morphed_by_many|taggedPosts',
        'telemetry_events|users|belongs_to|alternateUser',
        'telemetry_events|users|belongs_to|untypedUser',
        'telemetry_events|users|belongs_to|user',
        'users|comments|has_many_through|postComments',
        'users|comments|has_one_through|firstPostComment',
        'users|comments|morph_many|comments',
        'users|documents|has_many|documents',
        'users|documents|has_one|primaryDocument',
        'users|posts|has_many|posts',
    ]);

    expect(array_column($first->entities, 'name'))->toContain('post_tag', 'taggables');
    expect(array_column($first->entities, 'name'))->not->toContain('legacy_audit_log', 'missing_ghosts');
    expect(array_column($first->edges, 'target'))->not->toContain('models');
});

it('scopes from short or fully qualified seed names at each depth', function (): void {
    $depthZero = assembleFixtureGraph(['Post'], 0);
    $depthOne = assembleFixtureGraph([Post::class], 1);
    $unlimited = assembleFixtureGraph(['Post']);

    expect(array_column($depthZero->entities, 'name'))->toBe(['posts'])
        ->and(array_column($depthOne->entities, 'name'))->toBe([
            'categories',
            'comments',
            'post_tag',
            'posts',
            'taggables',
            'tags',
            'users',
        ])
        ->and(count($unlimited->entities))->toBeGreaterThan(count($depthOne->entities));
});

it('removes excluded relation groups before traversal', function (): void {
    $withoutThrough = assembleFixtureGraph(excludes: ['through']);
    $withoutMorphs = assembleFixtureGraph(excludes: ['morph']);
    $withoutBelongsToMany = assembleFixtureGraph(excludes: ['belongs_to_many']);

    expect(array_column($withoutThrough->edges, 'type'))->not->toContain('has_one_through', 'has_many_through');
    expect(array_column($withoutMorphs->edges, 'type'))->not->toContain('morph_one', 'morph_many', 'morph_to_many', 'morphed_by_many');
    expect(array_column($withoutBelongsToMany->edges, 'type'))->not->toContain('belongs_to_many');
});

it('excludes each exact relation type', function (string $type): void {
    expect(array_column(assembleFixtureGraph(excludes: [$type])->edges, 'type'))
        ->not->toContain($type);
})->with([
    'belongs_to',
    'has_one',
    'has_many',
    'belongs_to_many',
    'morph_to',
    'morph_one',
    'morph_many',
    'morph_to_many',
    'morphed_by_many',
    'has_one_through',
    'has_many_through',
]);

it('applies exclusions before seeded depth traversal', function (): void {
    $graph = assembleFixtureGraph(['Post'], 1, ['morph']);

    expect(array_column($graph->entities, 'name'))->not->toContain('comments');
});

it('does not remove derived morph edges when excluding an inverse type', function (): void {
    $graph = assembleFixtureGraph(excludes: ['morph_many']);
    $morphToEdges = array_values(array_filter(
        $graph->edges,
        fn ($edge): bool => $edge->type === 'morph_to',
    ));

    expect($morphToEdges)->toHaveCount(2);
});

it('warns and skips a model whose table is missing', function (): void {
    $warnings = [];

    $graph = assembleFixtureGraph(warn: function (string $message) use (&$warnings): void {
        $warnings[] = $message;
    });

    expect(array_column($graph->entities, 'name'))->not->toContain('missing_ghosts')
        ->and($warnings)->toContain(
            'Skipping model [Workbench\\App\\Models\\Ghost]: table [missing_ghosts] does not exist.',
        );
});

it('fails unknown seeds with near matches', function (): void {
    expect(fn () => assembleFixtureGraph(['Posts']))
        ->toThrow(GraphAssemblyException::class, 'Did you mean: Post');
});

it('fails seeds whose discovered model has no table', function (): void {
    expect(fn () => assembleFixtureGraph(['Ghost']))
        ->toThrow(GraphAssemblyException::class, 'has no available database table');
});
