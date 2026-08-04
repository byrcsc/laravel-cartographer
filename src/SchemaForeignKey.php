<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

final readonly class SchemaForeignKey
{
    /**
     * @param  list<string>  $columns
     * @param  list<string>  $referencedColumns
     */
    public function __construct(
        public string $name,
        public array $columns,
        public string $referencedTable,
        public array $referencedColumns,
    ) {}
}
