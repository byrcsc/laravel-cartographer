<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use PDOException;
use UnexpectedValueException;

final class SchemaReader
{
    public function __construct(
        private readonly DatabaseManager $database,
        private readonly ?string $configuredConnection = null,
        private readonly SchemaTypeNormalizer $typeNormalizer = new SchemaTypeNormalizer,
    ) {}

    public function read(?string $connection = null): DatabaseSchema
    {
        $connectionName = $connection ?? $this->configuredConnection;

        try {
            $database = $this->database->connection($connectionName);

            return $this->readConnection($database);
        } catch (InvalidArgumentException|PDOException|QueryException $exception) {
            $displayName = $connectionName ?? $this->database->getDefaultConnection();

            throw new SchemaReadException(
                "Unable to introspect database connection [{$displayName}]. Check the connection name, credentials, and database availability.",
                previous: $exception,
            );
        }
    }

    public function normalizeType(string $type): string
    {
        return $this->typeNormalizer->normalize($type, $type, false);
    }

    private function readConnection(Connection $connection): DatabaseSchema
    {
        $builder = $connection->getSchemaBuilder();
        $tables = [];

        foreach ($builder->getTables() as $table) {
            $name = $table['name'];
            $allIndexes = $builder->getIndexes($name);
            $nativeIndexes = array_values(array_filter(
                $allIndexes,
                fn (array $index): bool => $index['unique'] || $index['primary'],
            ));
            $nativeForeignKeys = $builder->getForeignKeys($name);
            $keyColumns = [];

            foreach ($allIndexes as $index) {
                foreach ($index['columns'] as $column) {
                    $keyColumns[$column] = true;
                }
            }

            foreach ($nativeForeignKeys as $foreignKey) {
                foreach ($this->foreignKey($foreignKey)->columns as $column) {
                    $keyColumns[$column] = true;
                }
            }

            $columns = array_map(
                fn (array $column): SchemaColumn => new SchemaColumn(
                    name: $column['name'],
                    type: $this->typeNormalizer->normalize(
                        $column['type_name'],
                        $column['type'],
                        isset($keyColumns[$column['name']]),
                    ),
                    nullable: $column['nullable'],
                ),
                $builder->getColumns($name),
            );
            $indexes = array_map(
                fn (array $index): SchemaIndex => new SchemaIndex(
                    name: $this->indexName($index['columns'], $index['unique'], $index['primary']),
                    columns: $index['columns'],
                    unique: $index['unique'],
                    primary: $index['primary'],
                ),
                $nativeIndexes,
            );
            $foreignKeys = array_map(
                fn (mixed $foreignKey): SchemaForeignKey => $this->foreignKey($foreignKey),
                $nativeForeignKeys,
            );

            usort($columns, fn (SchemaColumn $left, SchemaColumn $right): int => $left->name <=> $right->name);
            usort($indexes, fn (SchemaIndex $left, SchemaIndex $right): int => $left->name <=> $right->name);
            usort($foreignKeys, fn (SchemaForeignKey $left, SchemaForeignKey $right): int => $left->name <=> $right->name);

            $tables[] = new TableSchema($name, $columns, $indexes, $foreignKeys);
        }

        usort($tables, fn (TableSchema $left, TableSchema $right): int => $left->name <=> $right->name);

        return new DatabaseSchema($tables);
    }

    private function foreignKey(mixed $value): SchemaForeignKey
    {
        if (! is_array($value) || ! is_string($value['foreign_table'] ?? null)) {
            throw new UnexpectedValueException('The database returned malformed foreign key metadata.');
        }

        $columns = $this->stringList($value['columns'] ?? null);
        $referencedColumns = $this->stringList($value['foreign_columns'] ?? null);
        $referencedTable = $value['foreign_table'];

        return new SchemaForeignKey(
            name: $this->foreignKeyName($columns, $referencedTable, $referencedColumns),
            columns: $columns,
            referencedTable: $referencedTable,
            referencedColumns: $referencedColumns,
        );
    }

    /** @return list<string> */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            throw new UnexpectedValueException('The database returned malformed schema column metadata.');
        }

        $strings = [];

        foreach ($value as $item) {
            if (! is_string($item)) {
                throw new UnexpectedValueException('The database returned a non-string schema column name.');
            }

            $strings[] = $item;
        }

        return $strings;
    }

    /** @param list<string> $columns */
    private function indexName(array $columns, bool $unique, bool $primary): string
    {
        $kind = $primary ? 'primary' : ($unique ? 'unique' : 'index');

        return $kind.':'.implode(',', $columns);
    }

    /**
     * @param  list<string>  $columns
     * @param  list<string>  $referencedColumns
     */
    private function foreignKeyName(array $columns, string $referencedTable, array $referencedColumns): string
    {
        return 'foreign:'.implode(',', $columns).'->'.$referencedTable.'('.implode(',', $referencedColumns).')';
    }
}
