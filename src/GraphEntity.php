<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Illuminate\Database\Eloquent\Model;

final readonly class GraphEntity
{
    /** @param class-string<Model>|null $modelClass */
    public function __construct(
        public string $name,
        public ?string $modelClass,
        public TableSchema $schema,
    ) {}
}
