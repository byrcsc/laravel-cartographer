<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Closure;

/**
 * The generation pipeline, from configured settings to a rendered diagram.
 * Every command goes through here: cartographer:check compares against what
 * this produces, so a drift between generating and checking is not possible.
 */
final class DiagramGenerator
{
    public function __construct(private readonly SchemaReader $schemaReader) {}

    /**
     * Every diagram the settings declare. Models are discovered and the schema
     * is read once, however many diagrams come out of them.
     *
     * @param  (Closure(string): void)|null  $warn
     * @return non-empty-list<GeneratedDiagram>
     */
    public function generate(GenerationSettings $settings, string $basePath, ?Closure $warn = null): array
    {
        $models = (new ModelDiscovery($settings->paths, $settings->excludeModels, $warn))->discover();

        if ($models === []) {
            throw new GenerationException(
                'No Eloquent models were discovered. Check the paths configured in [cartographer.paths].',
            );
        }

        $graph = (new GraphAssembler(
            new RelationshipDetector($settings->strictTypesOnly),
            $warn,
        ))->assemble(
            $models,
            $this->schemaReader->read($settings->connection),
            $settings->seeds,
            $settings->depth,
            $settings->excludeRelations,
        );

        $renderer = new MermaidRenderer($settings->columnExcludes);
        $mermaid = $renderer->diagram($graph, $settings->columnMode);

        return [
            new GeneratedDiagram(
                path: $settings->outputPath($basePath),
                mermaid: $mermaid,
                contents: $renderer->wrap($mermaid, $settings->format),
                entityCount: count($graph->entities),
                edgeCount: count($graph->edges),
                warnings: $settings->limits->warnings($mermaid, count($graph->edges)),
            ),
        ];
    }
}
