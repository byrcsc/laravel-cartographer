<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The generation pipeline, from configured settings to rendered diagrams.
 * Every command goes through here: cartographer:check compares against what
 * this produces, so a drift between generating and checking is not possible.
 */
final class DiagramGenerator
{
    public function __construct(
        private readonly SchemaReader $schemaReader,
        private readonly DiagramExporter $exporter,
    ) {}

    /**
     * Every diagram the settings declare, in target order. Models are
     * discovered and the schema is read once, however many diagrams come out
     * of them.
     *
     * With $render false an exported artifact is not produced, only the Mermaid
     * source and the paths. That is what cartographer:check needs, and it means
     * checking an exported diagram does not require mermaid-cli.
     *
     * @param  (Closure(string): void)|null  $warn
     * @return non-empty-list<GeneratedDiagram>
     */
    public function generate(
        GenerationSettings $settings,
        string $basePath,
        ?Closure $warn = null,
        bool $render = true,
    ): array {
        $targets = $settings->targets();
        $models = $this->models($settings, $warn);
        $schema = $this->schemaReader->read($settings->connection);
        $detector = new RelationshipDetector($settings->strictTypesOnly);
        $renderer = new MermaidRenderer($settings->columnExcludes);
        $diagrams = [];

        foreach ($targets as $index => $target) {
            // Model level warnings describe the models, not the diagram, so
            // only the first target reports them.
            $assembler = new GraphAssembler($detector, $index === 0 ? $warn : null);

            $graph = $assembler->assemble(
                $models,
                $schema,
                $settings->seeds,
                $settings->depth,
                $settings->excludeRelations,
                $target->scope,
            );

            if ($graph->entities === [] && $warn !== null) {
                $warn(sprintf(
                    'The diagram for [%s] is empty: the scope and the seeds do not overlap.',
                    $target->group ?? $target->output,
                ));
            }

            $mermaid = $renderer->diagram($graph, $settings->columnMode);
            $sourcePath = $settings->sourcePathFor($target->output);

            if ($settings->rendersImages()) {
                // The image is compared through the source beside it, so a
                // check does not have to render anything.
                $comparison = $mermaid;
                $contents = $render ? $this->exporter->export($mermaid, new ExportRequest(
                    format: $settings->format,
                    basePath: $basePath,
                    binary: $settings->mermaidCli,
                    mermaidConfig: $settings->mermaidConfig(),
                    backgroundColor: $settings->themePreset()?->backgroundColor(),
                )) : null;
            } else {
                $comparison = $contents = $renderer->wrap($mermaid, $settings->format);
            }

            $diagrams[] = new GeneratedDiagram(
                path: GenerationSettings::resolvePath($target->output, $basePath),
                mermaid: $mermaid,
                contents: $contents,
                comparison: $comparison,
                entityCount: count($graph->entities),
                edgeCount: count($graph->edges),
                // An export controls its own renderer, so the hosted limits do
                // not apply to it and warning about them would be noise.
                warnings: $settings->rendersImages()
                    ? []
                    : $settings->limits->warnings($mermaid, count($graph->edges)),
                group: $target->group,
                sourcePath: $sourcePath === null ? null : GenerationSettings::resolvePath($sourcePath, $basePath),
            );
        }

        return $diagrams;
    }

    /**
     * @param  (Closure(string): void)|null  $warn
     * @return non-empty-list<class-string<Model>>
     */
    private function models(GenerationSettings $settings, ?Closure $warn): array
    {
        $discovered = (new ModelDiscovery($settings->paths, $settings->excludeModels, $warn))->discover();
        $models = $this->withoutExcepted($discovered, $settings->except);

        if ($models === []) {
            throw new GenerationException($discovered === []
                ? 'No Eloquent models were discovered. Check the paths configured in [cartographer.paths].'
                : 'Every discovered model was excluded. Check [--except] and [cartographer.exclude_models].');
        }

        return $models;
    }

    /**
     * --except composes with the configured exclude_models: a model named
     * either way is left out of the diagram entirely, rather than stubbed on
     * the boundary the way a scoped-out model is.
     *
     * @param  list<class-string<Model>>  $models
     * @param  list<string>  $except
     * @return list<class-string<Model>>
     */
    private function withoutExcepted(array $models, array $except): array
    {
        if ($except === []) {
            return $models;
        }

        return array_values(array_filter(
            $models,
            fn (string $model): bool => ! in_array($model, $except, true)
                && ! in_array(class_basename($model), $except, true),
        ));
    }
}
