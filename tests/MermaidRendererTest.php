<?php

declare(strict_types=1);

use Byrcsc\Cartographer\Graph;
use Byrcsc\Cartographer\GraphAssembler;
use Byrcsc\Cartographer\GraphEdge;
use Byrcsc\Cartographer\GraphEntity;
use Byrcsc\Cartographer\MermaidRenderer;
use Byrcsc\Cartographer\ModelDiscovery;
use Byrcsc\Cartographer\RelationshipDetector;
use Byrcsc\Cartographer\SchemaColumn;
use Byrcsc\Cartographer\SchemaIndex;
use Byrcsc\Cartographer\SchemaReader;
use Byrcsc\Cartographer\TableSchema;
use Workbench\App\Models\User;

/** @param list<string> $seeds */
function renderFixtureGraph(array $seeds = [], ?int $depth = null): Graph
{
    $models = (new ModelDiscovery([__DIR__.'/../workbench/app/Models']))->discover();

    return (new GraphAssembler(new RelationshipDetector))->assemble(
        $models,
        app(SchemaReader::class)->read(),
        $seeds,
        $depth,
    );
}

it('matches the :mode column snapshot', function (string $mode): void {
    $output = (new MermaidRenderer)->render(renderFixtureGraph(), $mode, 'markdown');

    expect($output)->toMatchSnapshot();
})->with(['all', 'keys', 'none']);

it('matches the raw mmd snapshot', function (): void {
    $output = (new MermaidRenderer)->render(renderFixtureGraph(), 'all', 'mmd');

    expect($output)->toMatchSnapshot()
        ->and($output)->toContain('comments }o--|| posts : "commentable (morph)"')
        ->and($output)->toContain('posts ||--o{ comments : "commentable (morph)"')
        ->and($output)->toContain('posts }o--o{ tags : "tags"')
        ->and($output)->toContain('users ||--o{ comments : "postComments (through)"');
});

it('renders the same source it wraps, without the markdown fence', function (): void {
    $renderer = new MermaidRenderer;
    $graph = renderFixtureGraph();
    $diagram = $renderer->diagram($graph, 'all');

    expect($diagram)->toStartWith("erDiagram\n")
        ->and($diagram)->not->toContain('```')
        ->and($renderer->wrap($diagram, 'mmd'))->toBe($diagram)
        ->and($renderer->wrap($diagram, 'markdown'))->toBe($renderer->render($graph, 'all', 'markdown'))
        ->and($renderer->wrap($diagram, 'markdown'))->toContain("```mermaid\n{$diagram}```");
});

it('rejects an unknown wrap format', function (): void {
    expect(fn () => (new MermaidRenderer)->wrap('erDiagram', 'svg'))
        ->toThrow(InvalidArgumentException::class, 'markdown, mmd');
});

it('matches a group scoped graph snapshot with boundary stubs', function (): void {
    $graph = (new GraphAssembler(new RelationshipDetector))->assemble(
        (new ModelDiscovery([__DIR__.'/../workbench/app/Models']))->discover(),
        app(SchemaReader::class)->read(),
        scope: ['Post', 'Category'],
    );
    $output = (new MermaidRenderer)->render($graph, 'all', 'mmd');

    expect($output)->toMatchSnapshot()
        ->and($output)->toContain('posts }o--|| users : "author"')
        ->and($output)->toContain("    users\n")
        ->and($output)->not->toContain('    users {');
});

it('leaves a stub empty whatever the column mode', function (string $mode): void {
    $graph = new Graph(
        [new GraphEntity('users', null, new TableSchema('users', [new SchemaColumn('id', 'bigint', false)], [new SchemaIndex('users_pk', ['id'], true, true)], []), isStub: true)],
        [],
    );

    expect((new MermaidRenderer)->diagram($graph, $mode))->toBe("erDiagram\n    users\n");
})->with(['all', 'keys', 'none']);

it('matches a scoped graph snapshot', function (): void {
    $output = (new MermaidRenderer)->render(renderFixtureGraph(['Post'], 1));

    expect($output)->toMatchSnapshot();
});

it('excludes configured columns for model entities', function (): void {
    $output = (new MermaidRenderer([User::class => ['remember_token']]))
        ->render(renderFixtureGraph(['User'], 0));

    expect($output)->not->toContain('remember_token');
});

it('escapes hostile identifiers and labels deterministically', function (): void {
    $hostile = new TableSchema(
        'order items',
        [new SchemaColumn('select value', 'custom type!', true)],
        [new SchemaIndex('primary:select value', ['select value'], true, true)],
        [],
    );
    $target = new TableSchema('end', [], [], []);
    $graph = new Graph(
        [
            new GraphEntity('end', null, $target),
            new GraphEntity('order items', null, $hostile),
        ],
        [new GraphEdge('order items', 'end', 'has_many', 'has "many"')],
    );

    $first = (new MermaidRenderer)->render($graph, format: 'mmd');
    $second = (new MermaidRenderer)->render($graph, format: 'mmd');

    expect($first)->toBe($second)
        ->and($first)->toContain('entity_', '["order items"]', '["end"]', 'custom_type_ select_value')
        ->and($first)->not->toContain(': "has "many""');
});

it('allocates unique identifiers when escaped names collide', function (): void {
    $hostile = new TableSchema(
        'order items',
        [
            new SchemaColumn('select value', 'string', false),
            new SchemaColumn('select@value', 'string', false),
        ],
        [],
        [],
    );
    $generatedName = new TableSchema('entity_69a135d7d611', [], [], []);
    $graph = new Graph(
        [
            new GraphEntity('entity_69a135d7d611', null, $generatedName),
            new GraphEntity('order items', null, $hostile),
        ],
        [new GraphEdge('order items', 'entity_69a135d7d611', 'has_many', 'items')],
    );

    $output = (new MermaidRenderer)->render($graph, format: 'mmd');

    expect($output)
        ->toContain('entity_69a135d7d611_2 ||--o{ entity_69a135d7d611 : "items"')
        ->toContain('string select_value', 'string select_value_2');
});
