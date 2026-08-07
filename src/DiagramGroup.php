<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Illuminate\Database\Eloquent\Model;

/**
 * A named subset of the application that gets its own committed diagram. The
 * definition is a list of models; the output path, the scoping and the stub
 * entities on the boundary all follow by convention.
 */
final readonly class DiagramGroup
{
    /** @param list<class-string<Model>> $models */
    public function __construct(
        public string $name,
        public array $models,
        public ?string $output = null,
    ) {}
}
