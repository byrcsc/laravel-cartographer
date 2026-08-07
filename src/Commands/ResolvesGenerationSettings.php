<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer\Commands;

use Byrcsc\Cartographer\GenerationSettings;
use InvalidArgumentException;

/**
 * Command line resolution of the generation settings, shared so that
 * cartographer:check reads its configuration exactly the way cartographer:erd
 * writes it. Each command layers its own options on top with with().
 */
trait ResolvesGenerationSettings
{
    protected function configuredSettings(): GenerationSettings
    {
        $config = config('cartographer');

        if (! is_array($config)) {
            throw new InvalidArgumentException('[cartographer] configuration is missing or is not an array.');
        }

        return GenerationSettings::fromArray($config);
    }

    /** A null return means the option was not given, so config wins. */
    protected function stringOption(string $name): ?string
    {
        $value = $this->option($name);

        if ($value === null) {
            return null;
        }

        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("Option [--{$name}] must be a non-empty string.");
        }

        return trim($value);
    }

    /** @return list<string>|null */
    protected function csvOption(string $name): ?array
    {
        $value = $this->option($name);

        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException("Option [--{$name}] must be a comma-separated string.");
        }

        return array_values(array_filter(
            array_map(trim(...), explode(',', $value)),
            fn (string $item): bool => $item !== '',
        ));
    }
}
