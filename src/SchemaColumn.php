<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

final readonly class SchemaColumn
{
    public function __construct(
        public string $name,
        public string $type,
        public bool $nullable,
    ) {}
}
