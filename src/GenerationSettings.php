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
    public const array FORMATS = ['markdown', 'mmd', 'svg', 'png'];

    /**
     * Formats that leave the text world: rendered by mermaid-cli, and compared
     * by cartographer:check through the source beside them rather than the
     * bytes, which are not stable across renderer versions.
     *
     * @var list<string>
     */
    public const array IMAGE_FORMATS = ['svg', 'png'];

    /** @var list<string> */
    public const array COLUMN_MODES = ['all', 'keys', 'none'];

    /** Resolved once, and only for a run that actually renders an image. */
    private ?ThemePreset $preset;

    /**
     * @param  list<string>  $paths
     * @param  list<class-string<Model>>  $excludeModels
     * @param  array<class-string<Model>, list<string>>  $columnExcludes
     * @param  list<string>  $excludeRelations
     * @param  array<string, DiagramGroup>  $groups
     * @param  list<string>  $seeds
     * @param  list<string>  $only
     * @param  list<string>  $except
     * @param  array<string, ThemePreset>  $themes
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
        public array $groups = [],
        public array $seeds = [],
        public ?int $depth = null,
        public array $only = [],
        public array $except = [],
        public ?string $group = null,
        public bool $singleTarget = false,
        public bool $outputOverridden = false,
        public ?string $mermaidCli = null,
        public array $themes = [],
        public string $theme = ThemeResolver::DEFAULT_THEME,
        public ?string $font = null,
    ) {
        // Only a run that renders images reads a theme, so only that run is
        // failed by a name it cannot resolve. A text run ignores both, which is
        // what keeps a scripted --theme portable across formats.
        $this->preset = in_array($format, self::IMAGE_FORMATS, true)
            ? (new ThemeResolver)->resolve($themes, $theme, $font)
            : null;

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
            groups: self::groups($config),
            mermaidCli: self::nullableString($config, 'export.mermaid_cli'),
            themes: self::themes($config),
            theme: self::string($config, 'export.theme', ThemeResolver::DEFAULT_THEME),
            font: self::nullableString($config, 'export.font'),
        );
    }

    /**
     * Apply command line overrides. A null value leaves the configured value in
     * place, which is how every option on the command falls back to config.
     */
    public function with(GenerationOverrides $overrides): self
    {
        return new self(
            paths: $this->paths,
            excludeModels: $this->excludeModels,
            connection: $overrides->connection ?? $this->connection,
            output: $overrides->output ?? $this->output,
            format: $overrides->format ?? $this->format,
            columnMode: $overrides->columnMode ?? $this->columnMode,
            columnExcludes: $this->columnExcludes,
            excludeRelations: $overrides->excludeRelations ?? $this->excludeRelations,
            strictTypesOnly: $this->strictTypesOnly,
            limits: $this->limits,
            groups: $this->groups,
            seeds: $overrides->seeds ?? $this->seeds,
            depth: $overrides->depth ?? $this->depth,
            only: $overrides->only ?? $this->only,
            except: $overrides->except ?? $this->except,
            group: $overrides->group ?? $this->group,
            singleTarget: $overrides->narrowsToOneDiagram(),
            outputOverridden: $overrides->output !== null,
            mermaidCli: $this->mermaidCli,
            themes: $this->themes,
            theme: $overrides->theme ?? $this->theme,
            font: $overrides->font ?? $this->font,
        );
    }

    /**
     * The files this run produces, in a stable order: the full diagram first,
     * then each configured group in config order.
     *
     * @return non-empty-list<DiagramTarget>
     */
    public function targets(): array
    {
        if ($this->group !== null) {
            if ($this->only !== [] || $this->except !== [] || $this->seeds !== [] || $this->depth !== null) {
                throw new InvalidArgumentException(
                    'A group is already a scope, so [--group] cannot be combined with '
                    .'[--only], [--except], [--models] or [--depth].',
                );
            }

            if ($this->outputOverridden) {
                throw new InvalidArgumentException(
                    'A group writes to its own configured path, so [--group] cannot be combined with [--output].',
                );
            }

            $group = $this->groups[$this->group] ?? null;

            if ($group === null) {
                throw new InvalidArgumentException(sprintf(
                    'Unknown group [%s]. Configured groups: %s.',
                    $this->group,
                    $this->groups === [] ? 'none' : implode(', ', array_keys($this->groups)),
                ));
            }

            return [$this->groupTarget($group)];
        }

        $main = new DiagramTarget($this->outputName($this->output), $this->only === [] ? null : $this->only);

        if ($this->singleTarget) {
            return [$main];
        }

        return array_merge([$main], array_map($this->groupTarget(...), array_values($this->groups)));
    }

    /**
     * A group without an explicit output lands beside the main diagram, in a
     * directory named after it: docs/erd.md gives docs/erd/billing.md.
     */
    public function groupOutput(DiagramGroup $group): string
    {
        if ($group->output !== null) {
            return $group->output;
        }

        $directory = dirname($this->output);
        $extension = pathinfo($this->output, PATHINFO_EXTENSION);
        $stem = pathinfo($this->output, PATHINFO_FILENAME);
        $prefix = $directory === '' || $directory === '.' ? '' : $directory.'/';

        // With no extension on the main output, its own name is already taken
        // by a file, so the group cannot live in a directory of that name.
        if ($extension === '') {
            return $prefix.$stem.'-'.$group->name.'.'.self::extensionFor($this->format);
        }

        return $prefix.$stem.'/'.$group->name.'.'.$extension;
    }

    private static function extensionFor(string $format): string
    {
        return match ($format) {
            'markdown' => 'md',
            default => $format,
        };
    }

    /**
     * The renderer configuration an export is drawn with. Empty for text
     * formats, which carry no theme at all.
     *
     * @return array{theme: string, themeVariables: array<string, string>}|array{}
     */
    public function mermaidConfig(): array
    {
        return $this->preset?->mermaidConfig() ?? [];
    }

    /** Null for a text format, which carries no theme. */
    public function themePreset(): ?ThemePreset
    {
        return $this->preset;
    }

    public function rendersImages(): bool
    {
        return in_array($this->format, self::IMAGE_FORMATS, true);
    }

    /**
     * The source file written beside an exported image, so cartographer:check
     * has the Mermaid text to compare against.
     */
    public function sourcePathFor(string $output): ?string
    {
        return $this->rendersImages() ? $output.'.mmd' : null;
    }

    /**
     * An svg or png run writes to the matching extension whatever the
     * configured output says, so that --format=svg on the default docs/erd.md
     * cannot leave image bytes in a Markdown file.
     */
    private function outputName(string $output): string
    {
        if (! $this->rendersImages()) {
            return $output;
        }

        $extension = pathinfo($output, PATHINFO_EXTENSION);

        if ($extension === $this->format) {
            return $output;
        }

        $directory = dirname($output);
        $prefix = $directory === '' || $directory === '.' ? '' : $directory.'/';

        return $prefix.pathinfo($output, PATHINFO_FILENAME).'.'.$this->format;
    }

    private function groupTarget(DiagramGroup $group): DiagramTarget
    {
        return new DiagramTarget($this->outputName($this->groupOutput($group)), $group->models, $group->name);
    }

    /**
     * An output path as written to disk. Relative paths resolve against the
     * project root; absolute and Windows drive paths are left alone.
     */
    public static function resolvePath(string $output, string $basePath): string
    {
        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/]{1,2})/', $output) === 1) {
            return $output;
        }

        return rtrim($basePath, '\\/').DIRECTORY_SEPARATOR.$output;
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
    private static function stringList(array $config, string $key, ?string $label = null): array
    {
        $label ??= "cartographer.{$key}";
        $value = self::value($config, $key, []);

        if (! is_array($value)) {
            throw new InvalidArgumentException("[{$label}] must be an array of strings.");
        }

        $strings = [];

        foreach ($value as $item) {
            if (! is_string($item) || trim($item) === '') {
                throw new InvalidArgumentException("[{$label}] must contain only non-empty strings.");
            }

            $strings[] = trim($item);
        }

        return $strings;
    }

    /**
     * @param  array<array-key, mixed>  $config
     * @return list<class-string<Model>>
     */
    private static function modelList(array $config, string $key, ?string $label = null): array
    {
        $label ??= "cartographer.{$key}";
        $models = [];

        foreach (self::stringList($config, $key, $label) as $model) {
            if (! is_a($model, Model::class, true)) {
                throw new InvalidArgumentException(
                    "[{$label}] must contain only Eloquent model class names.",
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

    /**
     * A group is a list of model classes. The longer form adds an output
     * override: ['models' => [...], 'output' => 'docs/billing.md'].
     *
     * @param  array<array-key, mixed>  $config
     * @return array<string, DiagramGroup>
     */
    private static function groups(array $config): array
    {
        $value = self::value($config, 'groups', []);

        if (! is_array($value)) {
            throw new InvalidArgumentException('[cartographer.groups] must be an array keyed by group name.');
        }

        $groups = [];

        foreach ($value as $name => $definition) {
            if (! is_string($name) || trim($name) === '') {
                throw new InvalidArgumentException('[cartographer.groups] must be keyed by non-empty group names.');
            }

            $name = trim($name);

            if (! is_array($definition)) {
                throw new InvalidArgumentException(
                    "[cartographer.groups.{$name}] must be a list of model classes, or an array with a [models] key.",
                );
            }

            $models = array_key_exists('models', $definition) ? $definition['models'] : $definition;
            $output = array_key_exists('output', $definition) ? $definition['output'] : null;

            if (! is_array($models) || $models === []) {
                throw new InvalidArgumentException("[cartographer.groups.{$name}.models] must list at least one model.");
            }

            if ($output !== null && (! is_string($output) || trim($output) === '')) {
                throw new InvalidArgumentException("[cartographer.groups.{$name}.output] must be a non-empty string.");
            }

            $groups[$name] = new DiagramGroup(
                $name,
                self::modelList(['models' => $models], 'models', "cartographer.groups.{$name}.models"),
                $output === null ? null : trim($output),
            );
        }

        return $groups;
    }

    /**
     * A user preset is a themeVariables map plus an optional font name, and
     * may reuse a built-in name to replace it.
     *
     * @param  array<array-key, mixed>  $config
     * @return array<string, ThemePreset>
     */
    private static function themes(array $config): array
    {
        $value = self::value($config, 'themes', []);

        if (! is_array($value)) {
            throw new InvalidArgumentException('[cartographer.themes] must be an array keyed by theme name.');
        }

        $themes = [];

        foreach ($value as $name => $definition) {
            if (! is_string($name) || trim($name) === '') {
                throw new InvalidArgumentException('[cartographer.themes] must be keyed by non-empty theme names.');
            }

            $name = trim($name);

            if (! is_array($definition) || ! isset($definition['themeVariables']) || ! is_array($definition['themeVariables'])) {
                throw new InvalidArgumentException("[cartographer.themes.{$name}.themeVariables] must be an array of Mermaid theme variables.");
            }

            $variables = [];

            foreach ($definition['themeVariables'] as $variable => $setting) {
                if (! is_string($variable) || trim($variable) === '' || ! is_string($setting)) {
                    throw new InvalidArgumentException("[cartographer.themes.{$name}.themeVariables] must map variable names to strings.");
                }

                $variables[trim($variable)] = $setting;
            }

            $font = $definition['font'] ?? ThemeResolver::DEFAULT_FONT;

            if (! is_string($font) || ! array_key_exists($font, ThemeResolver::FONTS)) {
                throw new InvalidArgumentException(sprintf(
                    '[cartographer.themes.%s.font] must be one of: %s.',
                    $name,
                    implode(', ', array_keys(ThemeResolver::FONTS)),
                ));
            }

            $themes[$name] = new ThemePreset($name, $variables, $font);
        }

        return $themes;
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
