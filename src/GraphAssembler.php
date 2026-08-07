<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Throwable;

final class GraphAssembler
{
    /** @param (Closure(string): void)|null $warn */
    public function __construct(
        private readonly RelationshipDetector $detector,
        private readonly ?Closure $warn = null,
    ) {}

    /**
     * @param  list<class-string<Model>>  $models
     * @param  list<string>  $seeds
     * @param  list<string>  $excludeRelations
     * @param  list<string>|null  $scope  models the diagram is limited to; a
     *                                    relation leaving the scope keeps its
     *                                    edge and stubs the foreign entity
     */
    public function assemble(
        array $models,
        DatabaseSchema $schema,
        array $seeds = [],
        ?int $depth = null,
        array $excludeRelations = [],
        ?array $scope = null,
    ): Graph {
        if ($depth !== null && $depth < 0) {
            throw new GraphAssemblyException('Graph depth cannot be negative.');
        }

        [$entities, $tablesByModel] = $this->modelEntities($models, $schema);
        $edges = $this->edges($models, $tablesByModel, $excludeRelations);
        $selected = $this->selectedEntities($seeds, $depth, $models, $tablesByModel, $edges);
        $inScope = $scope === null
            ? null
            : array_intersect_key($this->resolveScope($scope, $models, $tablesByModel), $selected);

        $scopedEdges = array_values(array_filter(
            $edges,
            fn (GraphEdge $edge): bool => isset($selected[$edge->source], $selected[$edge->target])
                && ($inScope === null || isset($inScope[$edge->source]) || isset($inScope[$edge->target])),
        ));

        $boundary = [];

        foreach ($scopedEdges as $edge) {
            foreach ([$edge->source, $edge->target] as $name) {
                if ($inScope !== null && ! isset($inScope[$name])) {
                    $boundary[$name] = true;
                }
            }
        }

        $scopedEntities = [];

        foreach ($selected as $name => $_selected) {
            if (! isset($entities[$name])) {
                continue;
            }

            if ($inScope === null || isset($inScope[$name])) {
                $scopedEntities[$name] = $entities[$name];

                continue;
            }

            if (isset($boundary[$name])) {
                $scopedEntities[$name] = new GraphEntity(
                    $entities[$name]->name,
                    $entities[$name]->modelClass,
                    $entities[$name]->schema,
                    isStub: true,
                );
            }
        }

        foreach ($scopedEdges as $edge) {
            if ($edge->pivotTable === null || isset($scopedEntities[$edge->pivotTable])) {
                continue;
            }

            $pivotSchema = $schema->table($edge->pivotTable);

            if ($pivotSchema !== null) {
                $scopedEntities[$edge->pivotTable] = new GraphEntity($edge->pivotTable, null, $pivotSchema);
            }
        }

        ksort($scopedEntities);
        usort($scopedEdges, fn (GraphEdge $left, GraphEdge $right): int => [
            $left->source,
            $left->target,
            $left->type,
            $left->name,
        ] <=> [
            $right->source,
            $right->target,
            $right->type,
            $right->name,
        ]);

        return new Graph(array_values($scopedEntities), $scopedEdges);
    }

    /**
     * @param  list<class-string<Model>>  $models
     * @return array{array<string, GraphEntity>, array<class-string<Model>, string>}
     */
    private function modelEntities(array $models, DatabaseSchema $schema): array
    {
        $entities = [];
        $tablesByModel = [];

        foreach ($models as $modelClass) {
            try {
                $model = new $modelClass;
                $tableName = $model->getTable();
            } catch (Throwable $exception) {
                $this->warn("Skipping model [{$modelClass}]: {$exception->getMessage()}");

                continue;
            }

            $tableSchema = $schema->table($tableName);

            if ($tableSchema === null) {
                $this->warn("Skipping model [{$modelClass}]: table [{$tableName}] does not exist.");

                continue;
            }

            $entities[$tableName] = new GraphEntity($tableName, $modelClass, $tableSchema);
            $tablesByModel[$modelClass] = $tableName;
        }

        ksort($entities);
        ksort($tablesByModel);

        return [$entities, $tablesByModel];
    }

    /**
     * @param  list<class-string<Model>>  $models
     * @param  array<class-string<Model>, string>  $tablesByModel
     * @param  list<string>  $excludeRelations
     * @return list<GraphEdge>
     */
    private function edges(array $models, array $tablesByModel, array $excludeRelations): array
    {
        $edges = [];
        $relationshipsByModel = [];

        foreach ($models as $modelClass) {
            if (isset($tablesByModel[$modelClass])) {
                $relationshipsByModel[$modelClass] = $this->detector->detect($modelClass);
            }
        }

        foreach ($relationshipsByModel as $modelClass => $relationships) {
            $source = $tablesByModel[$modelClass] ?? null;

            if ($source === null) {
                continue;
            }

            foreach ($relationships as $relationship) {
                if ($this->isExcluded($relationship->type, $excludeRelations)) {
                    continue;
                }

                if ($relationship->relatedModel === null) {
                    foreach ($this->morphTargets($modelClass, $relationship, $relationshipsByModel) as $targetModel) {
                        $edges[] = new GraphEdge(
                            source: $source,
                            target: $tablesByModel[$targetModel],
                            type: $relationship->type,
                            name: $relationship->name,
                            morphName: $relationship->morphName,
                        );
                    }

                    continue;
                }

                $target = $tablesByModel[$relationship->relatedModel] ?? null;

                if ($target === null) {
                    continue;
                }

                $edges[] = new GraphEdge(
                    source: $source,
                    target: $target,
                    type: $relationship->type,
                    name: $relationship->name,
                    morphName: $relationship->morphName,
                    pivotTable: $relationship->pivotTable,
                );
            }
        }

        return $edges;
    }

    /**
     * @param  class-string<Model>  $sourceModel
     * @param  array<class-string<Model>, list<Relationship>>  $relationshipsByModel
     * @return list<class-string<Model>>
     */
    private function morphTargets(
        string $sourceModel,
        Relationship $relationship,
        array $relationshipsByModel,
    ): array {
        $targets = [];

        foreach ($relationshipsByModel as $candidateModel => $candidateRelationships) {
            foreach ($candidateRelationships as $candidate) {
                if (in_array($candidate->type, ['morph_one', 'morph_many'], true)
                    && $candidate->relatedModel === $sourceModel
                    && $candidate->morphName === $relationship->morphName) {
                    $targets[$candidateModel] = $candidateModel;
                }
            }
        }

        ksort($targets);

        return array_values($targets);
    }

    /** @param list<string> $excludes */
    private function isExcluded(string $type, array $excludes): bool
    {
        foreach ($excludes as $exclude) {
            $exclude = strtolower(str_replace(['-', ' '], '_', trim($exclude)));

            if ($exclude === $type
                || ($exclude === 'through' && str_ends_with($type, '_through'))
                || ($exclude === 'morph' && (str_starts_with($type, 'morph_') || str_starts_with($type, 'morphed_')))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $seeds
     * @param  list<class-string<Model>>  $models
     * @param  array<class-string<Model>, string>  $tablesByModel
     * @param  list<GraphEdge>  $edges
     * @return array<string, true>
     */
    private function selectedEntities(
        array $seeds,
        ?int $depth,
        array $models,
        array $tablesByModel,
        array $edges,
    ): array {
        if ($seeds === []) {
            return array_fill_keys(array_values($tablesByModel), true);
        }

        $seedTables = $this->resolveSeeds($seeds, $models, $tablesByModel);
        $selected = array_fill_keys($seedTables, true);
        $frontier = array_fill_keys($seedTables, true);
        $hops = 0;

        while ($frontier !== [] && ($depth === null || $hops < $depth)) {
            $next = [];

            foreach ($edges as $edge) {
                if (isset($frontier[$edge->source]) && ! isset($selected[$edge->target])) {
                    $selected[$edge->target] = true;
                    $next[$edge->target] = true;
                }

                if (isset($frontier[$edge->target]) && ! isset($selected[$edge->source])) {
                    $selected[$edge->source] = true;
                    $next[$edge->source] = true;
                }
            }

            $frontier = $next;
            $hops++;
        }

        return $selected;
    }

    /**
     * Scope entries name models, by class or by basename, exactly like seeds.
     *
     * @param  list<string>  $scope
     * @param  list<class-string<Model>>  $models
     * @param  array<class-string<Model>, string>  $tablesByModel
     * @return array<string, true>
     */
    private function resolveScope(array $scope, array $models, array $tablesByModel): array
    {
        return array_fill_keys($this->resolveSeeds($scope, $models, $tablesByModel, 'Scoped model'), true);
    }

    /**
     * @param  list<string>  $seeds
     * @param  list<class-string<Model>>  $models
     * @param  array<class-string<Model>, string>  $tablesByModel
     * @return list<string>
     */
    private function resolveSeeds(array $seeds, array $models, array $tablesByModel, string $noun = 'Seed model'): array
    {
        $resolved = [];

        foreach ($seeds as $seed) {
            $availableModels = array_keys($tablesByModel);
            $matches = array_values(array_filter(
                $availableModels,
                fn (string $model): bool => $model === $seed || class_basename($model) === $seed,
            ));

            if (count($matches) > 1) {
                throw new GraphAssemblyException(
                    "{$noun} [{$seed}] is ambiguous. Use one of: ".implode(', ', $matches).'.',
                );
            }

            if ($matches === []) {
                $discovered = array_values(array_filter(
                    $models,
                    fn (string $model): bool => $model === $seed || class_basename($model) === $seed,
                ));

                if ($discovered !== []) {
                    throw new GraphAssemblyException("{$noun} [{$seed}] has no available database table.");
                }

                throw $this->unknownSeed($seed, $availableModels, $noun);
            }

            $resolved[] = $tablesByModel[$matches[0]];
        }

        return array_values(array_unique($resolved));
    }

    /** @param list<class-string<Model>> $models */
    private function unknownSeed(string $seed, array $models, string $noun): GraphAssemblyException
    {
        $names = array_map(class_basename(...), $models);
        usort($names, fn (string $left, string $right): int => levenshtein($seed, $left) <=> levenshtein($seed, $right));
        $suggestions = array_slice($names, 0, 3);
        $hint = $suggestions === [] ? '' : ' Did you mean: '.implode(', ', $suggestions).'?';

        return new GraphAssemblyException("{$noun} [{$seed}] was not found.{$hint}");
    }

    private function warn(string $message): void
    {
        if ($this->warn !== null) {
            ($this->warn)($message);
        }
    }
}
