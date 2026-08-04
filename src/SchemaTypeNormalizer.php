<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

final class SchemaTypeNormalizer
{
    public function normalize(string $typeName, string $nativeType, bool $keyColumn): string
    {
        $originalTypeName = $typeName;
        $typeName = strtolower(trim($typeName));
        $nativeType = strtolower(trim($nativeType));

        if (preg_match('/^tinyint\s*\(\s*1\s*\)/', $nativeType) === 1) {
            return 'boolean';
        }

        $typeName = preg_replace('/\s+unsigned$/', '', $typeName) ?? $typeName;
        $base = preg_replace('/\(.+\)$/', '', $typeName) ?? $typeName;

        return match ($base) {
            'bigint', 'bigserial', 'int8' => 'bigint',
            'int', 'int4', 'integer', 'mediumint', 'serial' => $keyColumn ? 'bigint' : 'integer',
            'int2', 'smallint', 'smallserial', 'tinyint' => 'smallint',
            'bpchar', 'char', 'character', 'character varying', 'uuid', 'varchar' => 'varchar',
            'datetime', 'datetime2', 'smalldatetime', 'timestamp',
            'timestamp with time zone', 'timestamp without time zone', 'timestamptz' => 'timestamp',
            'json', 'jsonb', 'longtext', 'mediumtext', 'text', 'tinytext' => 'text',
            'decimal', 'double', 'double precision', 'float', 'numeric', 'real' => 'decimal',
            'bool', 'boolean' => 'boolean',
            default => $originalTypeName,
        };
    }
}
