<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use Throwable;

final class RelationshipDetector
{
    /**
     * Detection instantiates the model and invokes its methods, so it is by far
     * the most expensive step. A run that renders the same models into several
     * diagrams pays for it once.
     *
     * @var array<class-string<Model>, list<Relationship>>
     */
    private array $detected = [];

    public function __construct(private readonly bool $strictTypesOnly = false) {}

    /**
     * @param  class-string<Model>  $modelClass
     * @return list<Relationship>
     */
    public function detect(string $modelClass): array
    {
        return $this->detected[$modelClass] ??= $this->relationships($modelClass);
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @return list<Relationship>
     */
    private function relationships(string $modelClass): array
    {
        $reflection = new ReflectionClass($modelClass);
        $methods = array_filter(
            $reflection->getMethods(ReflectionMethod::IS_PUBLIC),
            fn (ReflectionMethod $method): bool => $this->isCandidate($method, $modelClass),
        );

        usort($methods, fn (ReflectionMethod $left, ReflectionMethod $right): int => $left->getName() <=> $right->getName());

        $model = new $modelClass;
        $relationships = [];

        foreach ($methods as $method) {
            try {
                $relation = $method->invoke($model);
            } catch (Throwable) {
                continue;
            }

            if ($relation instanceof Relation) {
                $relationships[] = $this->metadata($method->getName(), $relation);
            }
        }

        return $relationships;
    }

    /** @param class-string<Model> $modelClass */
    private function isCandidate(ReflectionMethod $method, string $modelClass): bool
    {
        if ($method->isStatic()
            || $method->getDeclaringClass()->getName() !== $modelClass
            || $method->getNumberOfRequiredParameters() > 0) {
            return false;
        }

        if (! $this->strictTypesOnly) {
            return true;
        }

        return $this->isRelationReturnType($method->getReturnType());
    }

    private function isRelationReturnType(?ReflectionType $returnType): bool
    {
        if ($returnType instanceof ReflectionNamedType) {
            return ! $returnType->isBuiltin()
                && is_a($returnType->getName(), Relation::class, true);
        }

        if ($returnType instanceof ReflectionUnionType) {
            foreach ($returnType->getTypes() as $type) {
                if (! $this->isRelationReturnType($type)) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }

    /** @param Relation<Model, Model, mixed> $relation */
    private function metadata(string $name, Relation $relation): Relationship
    {
        $type = $this->type($relation);
        $relatedModel = $relation instanceof MorphTo
            ? null
            : $relation->getRelated()::class;
        $foreignKey = null;
        $ownerKey = null;
        $pivotTable = null;
        $pivotForeignKey = null;
        $pivotRelatedKey = null;
        $morphName = null;
        $intermediateModel = null;

        if ($relation instanceof MorphToMany) {
            $ownerKey = $relation->getParentKeyName();
            $pivotTable = $relation->getTable();
            $pivotForeignKey = $relation->getForeignPivotKeyName();
            $pivotRelatedKey = $relation->getRelatedPivotKeyName();
            $morphName = $this->morphName($relation->getMorphType());
        } elseif ($relation instanceof BelongsToMany) {
            $ownerKey = $relation->getParentKeyName();
            $pivotTable = $relation->getTable();
            $pivotForeignKey = $relation->getForeignPivotKeyName();
            $pivotRelatedKey = $relation->getRelatedPivotKeyName();
        } elseif ($relation instanceof HasOneThrough || $relation instanceof HasManyThrough) {
            $foreignKey = $relation->getForeignKeyName();
            $ownerKey = $relation->getLocalKeyName();
            $intermediateModel = $relation->getParent()::class;
        } elseif ($relation instanceof MorphOne || $relation instanceof MorphMany) {
            $foreignKey = $relation->getForeignKeyName();
            $ownerKey = $relation->getLocalKeyName();
            $morphName = $this->morphName($relation->getMorphType());
        } elseif ($relation instanceof MorphTo) {
            $foreignKey = $relation->getForeignKeyName();
            $ownerKey = $relation->getOwnerKeyName();
            $morphName = $this->morphName($relation->getMorphType());
        } elseif ($relation instanceof BelongsTo) {
            $foreignKey = $relation->getForeignKeyName();
            $ownerKey = $relation->getOwnerKeyName();
        } elseif ($relation instanceof HasOne || $relation instanceof HasMany) {
            $foreignKey = $relation->getForeignKeyName();
            $ownerKey = $relation->getLocalKeyName();
        }

        return new Relationship(
            $name,
            $type,
            $relatedModel,
            $foreignKey,
            $ownerKey,
            $pivotTable,
            $pivotForeignKey,
            $pivotRelatedKey,
            $morphName,
            $intermediateModel,
        );
    }

    /** @param Relation<Model, Model, mixed> $relation */
    private function type(Relation $relation): string
    {
        return match (true) {
            $relation instanceof MorphToMany && $relation->getInverse() => 'morphed_by_many',
            $relation instanceof MorphToMany => 'morph_to_many',
            $relation instanceof MorphTo => 'morph_to',
            $relation instanceof MorphOne => 'morph_one',
            $relation instanceof MorphMany => 'morph_many',
            $relation instanceof HasOneThrough => 'has_one_through',
            $relation instanceof HasManyThrough => 'has_many_through',
            $relation instanceof BelongsToMany => 'belongs_to_many',
            $relation instanceof BelongsTo => 'belongs_to',
            $relation instanceof HasOne => 'has_one',
            $relation instanceof HasMany => 'has_many',
            default => class_basename($relation),
        };
    }

    private function morphName(string $morphType): string
    {
        return str_ends_with($morphType, '_type')
            ? substr($morphType, 0, -5)
            : $morphType;
    }
}
