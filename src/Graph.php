<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

final readonly class Graph
{
    /**
     * @param  list<GraphEntity>  $entities
     * @param  list<GraphEdge>  $edges
     */
    public function __construct(
        public array $entities,
        public array $edges,
    ) {}

    public function entity(string $name): ?GraphEntity
    {
        foreach ($this->entities as $entity) {
            if ($entity->name === $name) {
                return $entity;
            }
        }

        return null;
    }
}
