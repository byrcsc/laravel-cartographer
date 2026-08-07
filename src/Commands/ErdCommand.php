<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer\Commands;

use Byrcsc\Cartographer\AtomicFileWriter;
use Byrcsc\Cartographer\GraphAssembler;
use Byrcsc\Cartographer\MermaidRenderer;
use Byrcsc\Cartographer\ModelDiscovery;
use Byrcsc\Cartographer\RelationshipDetector;
use Byrcsc\Cartographer\RendererLimits;
use Byrcsc\Cartographer\SchemaReader;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use RuntimeException;

final class ErdCommand extends Command
{
    protected $signature = 'cartographer:erd
        {--models= : Comma-separated seed models to focus on}
        {--depth= : How many relationship hops to follow from the seeds}
        {--columns= : Column detail per entity: all, keys or none}
        {--exclude-relations= : Comma-separated relation types to leave out}
        {--format= : Output format: markdown or mmd}
        {--output= : Where the file is written}
        {--stdout : Print to stdout instead of writing a file}
        {--connection= : Which database connection to introspect}';

    protected $description = 'Generate a Mermaid entity relationship diagram from your models and schema';

    public function __construct(
        private readonly SchemaReader $schemaReader,
        private readonly AtomicFileWriter $writer,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $columns = $this->enum('columns', 'cartographer.columns.mode', 'all', ['all', 'keys', 'none']);
            $format = $this->enum('format', 'cartographer.format', 'markdown', ['markdown', 'mmd']);
            $depth = $this->depth();
            $limits = $this->limits();
            $stdout = (bool) $this->option('stdout');
            $warn = $stdout ? null : function (string $message): void {
                $this->components->warn($message);
            };
            $models = (new ModelDiscovery(
                $this->configStringList('cartographer.paths'),
                $this->excludedModels(),
                $warn,
            ))->discover();

            if ($models === []) {
                $this->components->error(
                    'No Eloquent models were discovered. Check the paths configured in [cartographer.paths].',
                );

                return self::FAILURE;
            }

            $schema = $this->schemaReader->read($this->nullableOptionOrConfig('connection', 'cartographer.connection'));
            $graph = (new GraphAssembler(
                new RelationshipDetector($this->configBool('cartographer.relations.strict_types_only')),
                $warn,
            ))->assemble(
                $models,
                $schema,
                $this->csvOption('models'),
                $depth,
                $this->excludedRelations(),
            );
            $renderer = new MermaidRenderer($this->columnExcludes());
            $diagram = $renderer->diagram($graph, $columns);
            $rendered = $renderer->wrap($diagram, $format);

            if ($stdout) {
                $this->output->write($rendered);

                return self::SUCCESS;
            }

            foreach ($limits->warnings($diagram, count($graph->edges)) as $warning) {
                $this->components->warn($warning);
            }

            $path = $this->outputPath();
            $this->writer->write($path, $rendered);
            $this->components->info(sprintf(
                'Generated %d entities and %d edges. Written to [%s].',
                count($graph->entities),
                count($graph->edges),
                $path,
            ));

            return self::SUCCESS;
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    /** @param list<string> $valid */
    private function enum(string $option, string $config, string $default, array $valid): string
    {
        $value = $this->optionOrConfig($option, $config, $default);

        if (! in_array($value, $valid, true)) {
            throw new InvalidArgumentException(ucfirst($option).' must be one of: '.implode(', ', $valid).'.');
        }

        return $value;
    }

    private function depth(): ?int
    {
        $depth = $this->option('depth');

        if ($depth === null) {
            return null;
        }

        if (! is_string($depth) || $depth === '' || ! ctype_digit($depth)) {
            throw new InvalidArgumentException('Depth must be zero or a positive integer.');
        }

        return (int) $depth;
    }

    /** @return list<string> */
    private function csvOption(string $name): array
    {
        $value = $this->option($name);

        if ($value === null || $value === '') {
            return [];
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException("Option [--{$name}] must be a comma-separated string.");
        }

        return $this->csv($value);
    }

    /** @return list<string> */
    private function excludedRelations(): array
    {
        if ($this->option('exclude-relations') !== null) {
            return $this->csvOption('exclude-relations');
        }

        return $this->configStringList('cartographer.relations.exclude');
    }

    private function outputPath(): string
    {
        $path = $this->optionOrConfig('output', 'cartographer.output', 'docs/erd.md');

        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/]{1,2})/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    private function optionOrConfig(string $option, string $config, string $default): string
    {
        $value = $this->option($option);

        if ($value === null) {
            $value = config($config, $default);
        }

        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("[{$config}] must be a non-empty string.");
        }

        return trim($value);
    }

    private function nullableOptionOrConfig(string $option, string $config): ?string
    {
        $value = $this->option($option);

        if ($value === null) {
            $value = config($config);
        }

        if ($value === null) {
            return null;
        }

        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("[{$config}] must be null or a non-empty string.");
        }

        return trim($value);
    }

    /** @return list<string> */
    private function configStringList(string $key): array
    {
        $value = config($key, []);

        if (! is_array($value)) {
            throw new InvalidArgumentException("[{$key}] must be an array of strings.");
        }

        $strings = [];

        foreach ($value as $item) {
            if (! is_string($item) || trim($item) === '') {
                throw new InvalidArgumentException("[{$key}] must contain only non-empty strings.");
            }

            $strings[] = trim($item);
        }

        return $strings;
    }

    /** @return list<class-string<Model>> */
    private function excludedModels(): array
    {
        $models = $this->configStringList('cartographer.exclude_models');
        $excluded = [];

        foreach ($models as $model) {
            if (! is_a($model, Model::class, true)) {
                throw new InvalidArgumentException(
                    '[cartographer.exclude_models] must contain only Eloquent model class names.',
                );
            }

            /** @var class-string<Model> $model */
            $excluded[] = $model;
        }

        return $excluded;
    }

    /** @return array<class-string<Model>, list<string>> */
    private function columnExcludes(): array
    {
        $value = config('cartographer.columns.exclude', []);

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

    private function limits(): RendererLimits
    {
        return new RendererLimits(
            $this->configNullablePositiveInt('cartographer.limits.max_text_size', RendererLimits::DEFAULT_MAX_TEXT_SIZE),
            $this->configNullablePositiveInt('cartographer.limits.max_edges', RendererLimits::DEFAULT_MAX_EDGES),
        );
    }

    /**
     * A missing key falls back to the packaged default; an explicit null
     * switches the check off.
     */
    private function configNullablePositiveInt(string $key, int $default): ?int
    {
        $value = config($key, $default);

        if ($value === null) {
            return null;
        }

        if (! is_int($value) || $value < 1) {
            throw new InvalidArgumentException("[{$key}] must be null or a positive integer.");
        }

        return $value;
    }

    private function configBool(string $key): bool
    {
        $value = config($key, false);

        if (! is_bool($value)) {
            throw new InvalidArgumentException("[{$key}] must be a boolean.");
        }

        return $value;
    }

    /** @return list<string> */
    private function csv(string $value): array
    {
        return array_values(array_filter(
            array_map(trim(...), explode(',', $value)),
            fn (string $item): bool => $item !== '',
        ));
    }
}
