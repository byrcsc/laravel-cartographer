<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

final readonly class DatabaseSchema
{
    /** @param list<TableSchema> $tables */
    public function __construct(public array $tables) {}

    public function table(string $name): ?TableSchema
    {
        foreach ($this->tables as $table) {
            if ($table->name === $name) {
                return $table;
            }
        }

        return null;
    }
}
