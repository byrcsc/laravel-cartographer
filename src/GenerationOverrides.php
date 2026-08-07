<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

/**
 * What a command line run says on top of the configuration. A null value means
 * the option was not given, so the configured value stands.
 */
final readonly class GenerationOverrides
{
    /**
     * @param  list<string>|null  $excludeRelations
     * @param  list<string>|null  $seeds
     * @param  list<string>|null  $only
     * @param  list<string>|null  $except
     */
    public function __construct(
        public ?string $connection = null,
        public ?string $output = null,
        public ?string $format = null,
        public ?string $columnMode = null,
        public ?array $excludeRelations = null,
        public ?array $seeds = null,
        public ?int $depth = null,
        public ?array $only = null,
        public ?array $except = null,
        public ?string $group = null,
        public bool $stdout = false,
        public ?string $theme = null,
        public ?string $font = null,
    ) {}

    /**
     * Whether this run produces one diagram of its own rather than regenerating
     * everything the config declares. Narrowing the models, or naming a single
     * destination, means the configured group files are not what is being
     * asked for.
     */
    public function narrowsToOneDiagram(): bool
    {
        return $this->stdout
            || $this->output !== null
            || $this->depth !== null
            || ($this->seeds ?? []) !== []
            || ($this->only ?? []) !== []
            || ($this->except ?? []) !== [];
    }
}
