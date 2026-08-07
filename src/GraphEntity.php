<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Illuminate\Database\Eloquent\Model;

final readonly class GraphEntity
{
    /**
     * A stub sits on the boundary of a scoped diagram: its edges are drawn, but
     * it carries no columns because it belongs to another diagram.
     *
     * @param  class-string<Model>|null  $modelClass
     */
    public function __construct(
        public string $name,
        public ?string $modelClass,
        public TableSchema $schema,
        public bool $isStub = false,
    ) {}
}
