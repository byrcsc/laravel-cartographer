<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

final readonly class TableSchema
{
    /**
     * @param  list<SchemaColumn>  $columns
     * @param  list<SchemaIndex>  $indexes
     * @param  list<SchemaForeignKey>  $foreignKeys
     */
    public function __construct(
        public string $name,
        public array $columns,
        public array $indexes,
        public array $foreignKeys,
    ) {}

    public function column(string $name): ?SchemaColumn
    {
        foreach ($this->columns as $column) {
            if ($column->name === $name) {
                return $column;
            }
        }

        return null;
    }

    public function hasPrimaryColumn(string $name): bool
    {
        return $this->hasIndexedColumn($name, fn (SchemaIndex $index): bool => $index->primary);
    }

    public function hasUniqueColumn(string $name): bool
    {
        return $this->hasIndexedColumn($name, fn (SchemaIndex $index): bool => $index->unique);
    }

    public function foreignKeyFor(string $column): ?SchemaForeignKey
    {
        foreach ($this->foreignKeys as $foreignKey) {
            if (in_array($column, $foreignKey->columns, true)) {
                return $foreignKey;
            }
        }

        return null;
    }

    /** @param callable(SchemaIndex): bool $predicate */
    private function hasIndexedColumn(string $name, callable $predicate): bool
    {
        foreach ($this->indexes as $index) {
            if ($predicate($index) && in_array($name, $index->columns, true)) {
                return true;
            }
        }

        return false;
    }
}
