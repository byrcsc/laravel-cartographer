<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

final readonly class SchemaIndex
{
    /** @param list<string> $columns */
    public function __construct(
        public string $name,
        public array $columns,
        public bool $unique,
        public bool $primary,
    ) {}
}
