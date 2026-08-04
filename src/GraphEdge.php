<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

final readonly class GraphEdge
{
    public function __construct(
        public string $source,
        public string $target,
        public string $type,
        public string $name,
        public ?string $morphName = null,
        public ?string $pivotTable = null,
    ) {}
}
