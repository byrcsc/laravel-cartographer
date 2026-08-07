<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Everything a generation run needs, already validated. Both cartographer:erd
 * and cartographer:check resolve their settings through this class, so the
 * diagram check can never disagree with the diagram it checks.
 */
final readonly class GenerationSettings
{
    public const string DEFAULT_OUTPUT = 'docs/erd.md';

    public const string DEFAULT_FORMAT = 'markdown';

    public const string DEFAULT_COLUMN_MODE = 'all';

    /** @var list<string> */
    public const array FORMATS = ['markdown', 'mmd'];

    /** @var list<string> */
    public const array COLUMN_MODES = ['all', 'keys', 'none'];

    /**
     * @param  list<string>  $paths
     * @param  list<class-string<Model>>  $excludeModels
     * @param  array<class-string<Model>, list<string>>  $columnExcludes
     * @param  list<string>  $excludeRelations
     * @param  list<string>  $seeds
     */
    public function __construct(
        public array $paths,
        public array $excludeModels,
        public ?string $connection,
        public string $output,
        public string $format,
        public string $columnMode,
        public array $columnExcludes,
        public array $excludeRelations,
        public bool $strictTypesOnly,
        public RendererLimits $limits,
        public array $seeds = [],
        public ?int $depth = null,
    ) {
        self::assertOneOf($format, self::FORMATS, 'Format');
        self::assertOneOf($columnMode, self::COLUMN_MODES, 'Column mode');

        if ($depth !== null && $depth < 0) {
            throw new InvalidArgumentException('Depth must be zero or a positive integer.');
        }
    }

    /**
     * Read the package config. Every value is defaulted at the leaf, because a
     * published config file predating a key merges as a partial array.
     *
     * @param  array<array-key, mixed>  $config
     */
    public static function fromArray(array $config): self
    {
        return new self(
            paths: self::stringList($config, 'paths'),
            excludeModels: self::modelList($config, 'exclude_models'),
            connection: self::nullableString($config, 'connection'),
            output: self::string($config, 'output', self::DEFAULT_OUTPUT),
            format: self::string($config, 'format', self::DEFAULT_FORMAT),
            columnMode: self::string($config, 'columns.mode', self::DEFAULT_COLUMN_MODE),
            columnExcludes: self::columnExcludes($config),
            excludeRelations: self::stringList($config, 'relations.exclude'),
            strictTypesOnly: self::bool($config, 'relations.strict_types_only'),
            limits: new RendererLimits(
                self::nullablePositiveInt($config, 'limits.max_text_size', RendererLimits::DEFAULT_MAX_TEXT_SIZE),
                self::nullablePositiveInt($config, 'limits.max_edges', RendererLimits::DEFAULT_MAX_EDGES),
            ),
        );
    }

    /**
     * Apply command line overrides. A null argument leaves the configured value
     * in place, which is how every option on the command falls back to config.
     *
     * @param  list<string>|null  $excludeRelations
     * @param  list<string>|null  $seeds
     */
    public function with(
        ?string $connection = null,
        ?string $output = null,
        ?string $format = null,
        ?string $columnMode = null,
        ?array $excludeRelations = null,
        ?array $seeds = null,
        ?int $depth = null,
    ): self {
        return new self(
            paths: $this->paths,
            excludeModels: $this->excludeModels,
            connection: $connection ?? $this->connection,
            output: $output ?? $this->output,
            format: $format ?? $this->format,
            columnMode: $columnMode ?? $this->columnMode,
            columnExcludes: $this->columnExcludes,
            excludeRelations: $excludeRelations ?? $this->excludeRelations,
            strictTypesOnly: $this->strictTypesOnly,
            limits: $this->limits,
            seeds: $seeds ?? $this->seeds,
            depth: $depth ?? $this->depth,
        );
    }

    /**
     * The output path as written to disk. Relative paths resolve against the
     * project root; absolute and Windows drive paths are left alone.
     */
    public function outputPath(string $basePath): string
    {
        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/]{1,2})/', $this->output) === 1) {
            return $this->output;
        }

        return rtrim($basePath, '\\/').DIRECTORY_SEPARATOR.$this->output;
    }

    /**
     * The same message serves a bad config value and a bad command line
     * option, so it names neither source.
     *
     * @param  list<string>  $valid
     */
    private static function assertOneOf(string $value, array $valid, string $subject): void
    {
        if (! in_array($value, $valid, true)) {
            throw new InvalidArgumentException("{$subject} must be one of: ".implode(', ', $valid).'.');
        }
    }

    /**
     * A missing key falls back to the packaged default. A key present but set
     * to null keeps the null, which is how a limit is switched off.
     *
     * @param  array<array-key, mixed>  $config
     */
    private static function value(array $config, string $key, mixed $default = null): mixed
    {
        $value = $config;

        foreach (explode('.', $key) as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    /** @param array<array-key, mixed> $config */
    private static function string(array $config, string $key, string $default): string
    {
        $value = self::value($config, $key, $default);

        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("[cartographer.{$key}] must be a non-empty string.");
        }

        return trim($value);
    }

    /** @param array<array-key, mixed> $config */
    private static function nullableString(array $config, string $key): ?string
    {
        $value = self::value($config, $key);

        if ($value === null) {
            return null;
        }

        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("[cartographer.{$key}] must be null or a non-empty string.");
        }

        return trim($value);
    }

    /** @param array<array-key, mixed> $config */
    private static function bool(array $config, string $key): bool
    {
        $value = self::value($config, $key, false);

        if (! is_bool($value)) {
            throw new InvalidArgumentException("[cartographer.{$key}] must be a boolean.");
        }

        return $value;
    }

    /**
     * @param  array<array-key, mixed>  $config
     * @return list<string>
     */
    private static function stringList(array $config, string $key): array
    {
        $value = self::value($config, $key, []);

        if (! is_array($value)) {
            throw new InvalidArgumentException("[cartographer.{$key}] must be an array of strings.");
        }

        $strings = [];

        foreach ($value as $item) {
            if (! is_string($item) || trim($item) === '') {
                throw new InvalidArgumentException("[cartographer.{$key}] must contain only non-empty strings.");
            }

            $strings[] = trim($item);
        }

        return $strings;
    }

    /**
     * @param  array<array-key, mixed>  $config
     * @return list<class-string<Model>>
     */
    private static function modelList(array $config, string $key): array
    {
        $models = [];

        foreach (self::stringList($config, $key) as $model) {
            if (! is_a($model, Model::class, true)) {
                throw new InvalidArgumentException(
                    "[cartographer.{$key}] must contain only Eloquent model class names.",
                );
            }

            /** @var class-string<Model> $model */
            $models[] = $model;
        }

        return $models;
    }

    /**
     * @param  array<array-key, mixed>  $config
     * @return array<class-string<Model>, list<string>>
     */
    private static function columnExcludes(array $config): array
    {
        $value = self::value($config, 'columns.exclude', []);

        if (! is_array($value)) {
            throw new InvalidArgumentException('[cartographer.columns.exclude] must be an array keyed by model class.');
        }

        $excludes = [];

        foreach ($value as $model => $columns) {
            if (! is_string($model) || ! is_a($model, Model::class, true) || ! is_array($columns)) {
                throw new InvalidArgumentException(
                    '[cartographer.columns.exclude] must map Eloquent model classes to arrays of column names.',
                );
            }

            $columnNames = [];

            foreach ($columns as $column) {
                if (! is_string($column) || trim($column) === '') {
                    throw new InvalidArgumentException(
                        '[cartographer.columns.exclude] must contain only non-empty column names.',
                    );
                }

                $columnNames[] = trim($column);
            }

            /** @var class-string<Model> $model */
            $excludes[$model] = $columnNames;
        }

        return $excludes;
    }

    /** @param array<array-key, mixed> $config */
    private static function nullablePositiveInt(array $config, string $key, int $default): ?int
    {
        $value = self::value($config, $key, $default);

        if ($value === null) {
            return null;
        }

        if (! is_int($value) || $value < 1) {
            throw new InvalidArgumentException("[cartographer.{$key}] must be null or a positive integer.");
        }

        return $value;
    }
}
