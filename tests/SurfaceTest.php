<?php

declare(strict_types=1);

use Byrcsc\Cartographer\AtomicFileWriter;
use Byrcsc\Cartographer\CartographerServiceProvider;
use Byrcsc\Cartographer\Commands\CheckCommand;
use Byrcsc\Cartographer\Commands\ErdCommand;
use Byrcsc\Cartographer\DatabaseSchema;
use Byrcsc\Cartographer\DiagramExporter;
use Byrcsc\Cartographer\DiagramGenerator;
use Byrcsc\Cartographer\DiagramGroup;
use Byrcsc\Cartographer\DiagramTarget;
use Byrcsc\Cartographer\ExportRequest;
use Byrcsc\Cartographer\GeneratedDiagram;
use Byrcsc\Cartographer\GenerationException;
use Byrcsc\Cartographer\GenerationOverrides;
use Byrcsc\Cartographer\GenerationSettings;
use Byrcsc\Cartographer\Graph;
use Byrcsc\Cartographer\GraphAssembler;
use Byrcsc\Cartographer\GraphAssemblyException;
use Byrcsc\Cartographer\GraphEdge;
use Byrcsc\Cartographer\GraphEntity;
use Byrcsc\Cartographer\MermaidCliExporter;
use Byrcsc\Cartographer\MermaidCliLocator;
use Byrcsc\Cartographer\MermaidRenderer;
use Byrcsc\Cartographer\ModelDiscovery;
use Byrcsc\Cartographer\Relationship;
use Byrcsc\Cartographer\RelationshipDetector;
use Byrcsc\Cartographer\RendererLimits;
use Byrcsc\Cartographer\SchemaColumn;
use Byrcsc\Cartographer\SchemaForeignKey;
use Byrcsc\Cartographer\SchemaIndex;
use Byrcsc\Cartographer\SchemaReader;
use Byrcsc\Cartographer\SchemaReadException;
use Byrcsc\Cartographer\SchemaTypeNormalizer;
use Byrcsc\Cartographer\TableSchema;
use Byrcsc\Cartographer\ThemePreset;
use Byrcsc\Cartographer\ThemeResolver;

/**
 * The public surface of the package. Every class a consumer may reference by
 * name belongs here, and this list grows with each issue. A rename that is not
 * reflected here is a breaking change that slipped through.
 */
dataset('public surface', [
    AtomicFileWriter::class,
    CartographerServiceProvider::class,
    CheckCommand::class,
    ErdCommand::class,
    DatabaseSchema::class,
    DiagramExporter::class,
    DiagramGenerator::class,
    DiagramGroup::class,
    DiagramTarget::class,
    GeneratedDiagram::class,
    GenerationException::class,
    GenerationOverrides::class,
    ExportRequest::class,
    GenerationSettings::class,
    Graph::class,
    GraphAssembler::class,
    GraphAssemblyException::class,
    GraphEdge::class,
    GraphEntity::class,
    MermaidCliExporter::class,
    MermaidCliLocator::class,
    MermaidRenderer::class,
    ModelDiscovery::class,
    Relationship::class,
    RelationshipDetector::class,
    RendererLimits::class,
    SchemaColumn::class,
    SchemaForeignKey::class,
    SchemaIndex::class,
    SchemaReader::class,
    SchemaReadException::class,
    SchemaTypeNormalizer::class,
    TableSchema::class,
    ThemePreset::class,
    ThemeResolver::class,
]);

it('exposes every public class', function (string $class): void {
    expect(class_exists($class) || interface_exists($class))->toBeTrue();
})->with('public surface');

it('resolves the export driver behind its interface', function (): void {
    expect(app(DiagramExporter::class))->toBeInstanceOf(MermaidCliExporter::class);
});

it('registers the service provider', function (): void {
    expect(app()->getProviders(CartographerServiceProvider::class))->not->toBeEmpty();
});

it('merges the package config', function (): void {
    expect(config('cartographer.output'))->toBe('docs/erd.md')
        ->and(config('cartographer.format'))->toBe('markdown')
        ->and(config('cartographer.columns.mode'))->toBe('all')
        ->and(config('cartographer.groups'))->toBe([])
        ->and(config('cartographer.export.mermaid_cli'))->toBeNull()
        ->and(config('cartographer.export.theme'))->toBe('light')
        ->and(config('cartographer.export.font'))->toBeNull()
        ->and(config('cartographer.themes'))->toBe([])
        ->and(config('cartographer.limits.max_text_size'))->toBe(50000)
        ->and(config('cartographer.limits.max_edges'))->toBe(500)
        ->and(config('cartographer.relations.strict_types_only'))->toBeFalse()
        ->and(config('cartographer.connection'))->toBeNull();
});
