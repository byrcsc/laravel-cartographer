<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

/**
 * Finds the mermaid-cli binary. It is never a dependency of this package: an
 * export either finds one on the machine or fails saying how to install it.
 */
final class MermaidCliLocator
{
    /** npm writes a shell script on Unix and a .cmd shim on Windows. */
    private const array BINARY_NAMES = ['mmdc', 'mmdc.cmd', 'mmdc.exe'];

    public const string INSTALL_HINT = 'Install it with [npm i -D @mermaid-js/mermaid-cli], '
        .'or point [cartographer.export.mermaid_cli] at the binary.';

    /**
     * In order: the configured path, the project's own node_modules, then
     * whatever is on PATH.
     */
    public function locate(?string $configured, string $basePath): string
    {
        if ($configured !== null) {
            if (! $this->isExecutable($configured)) {
                throw new GenerationException(
                    "The mermaid-cli binary configured at [{$configured}] is missing or not executable. "
                    .'Correct [cartographer.export.mermaid_cli], or remove it to search the project and PATH.',
                );
            }

            return $configured;
        }

        $local = $this->inDirectory(
            rtrim($basePath, '\\/').DIRECTORY_SEPARATOR.'node_modules'.DIRECTORY_SEPARATOR.'.bin',
        );

        if ($local !== null) {
            return $local;
        }

        $onPath = $this->onPath();

        if ($onPath !== null) {
            return $onPath;
        }

        throw new GenerationException('No mermaid-cli binary was found in [node_modules/.bin/mmdc] or on PATH. '.self::INSTALL_HINT);
    }

    private function isExecutable(string $path): bool
    {
        return is_file($path) && is_executable($path);
    }

    private function onPath(): ?string
    {
        foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $directory) {
            if ($directory === '') {
                continue;
            }

            $found = $this->inDirectory($directory);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    private function inDirectory(string $directory): ?string
    {
        foreach (self::BINARY_NAMES as $name) {
            $candidate = rtrim($directory, '\\/').DIRECTORY_SEPARATOR.$name;

            if ($this->isExecutable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
