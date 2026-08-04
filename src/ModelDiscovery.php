<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Closure;
use Illuminate\Database\Eloquent\Model;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;

final class ModelDiscovery
{
    /**
     * @param  list<string>  $paths
     * @param  list<class-string<Model>>  $excludeModels
     * @param  (Closure(string): void)|null  $warn
     */
    public function __construct(
        private readonly array $paths,
        private readonly array $excludeModels = [],
        private readonly ?Closure $warn = null,
    ) {}

    /** @return list<class-string<Model>> */
    public function discover(): array
    {
        $models = [];

        foreach ($this->phpFiles() as $file) {
            foreach ($this->classNamesIn($file) as $class) {
                if (! class_exists($class) || ! is_subclass_of($class, Model::class)) {
                    continue;
                }

                $reflection = new ReflectionClass($class);

                if ($reflection->isAbstract() || in_array($class, $this->excludeModels, true)) {
                    continue;
                }

                $models[$class] = $class;
            }
        }

        ksort($models);

        return array_values($models);
    }

    /** @return list<string> */
    private function phpFiles(): array
    {
        $files = [];

        foreach ($this->paths as $path) {
            $directories = glob($path, GLOB_ONLYDIR);

            if ($directories === false || $directories === []) {
                $this->warn("Model discovery path matched no directories: {$path}");

                continue;
            }

            foreach ($directories as $directory) {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS),
                );

                /** @var SplFileInfo $file */
                foreach ($iterator as $file) {
                    if ($file->isFile() && $file->getExtension() === 'php') {
                        $files[$file->getRealPath()] = $file->getRealPath();
                    }
                }
            }
        }

        ksort($files);

        return array_values($files);
    }

    /** @return list<class-string> */
    private function classNamesIn(string $file): array
    {
        $contents = file_get_contents($file);

        if ($contents === false) {
            return [];
        }

        $tokens = token_get_all($contents);
        $namespace = '';
        $classes = [];
        $count = count($tokens);

        for ($index = 0; $index < $count; $index++) {
            $token = $tokens[$index];

            if (! is_array($token)) {
                continue;
            }

            if ($token[0] === T_NAMESPACE) {
                $namespace = $this->namespaceFrom($tokens, $index + 1);

                continue;
            }

            if ($token[0] !== T_CLASS) {
                continue;
            }

            if ($this->previousSignificantTokenIsOneOf($tokens, $index, [T_NEW, T_DOUBLE_COLON])) {
                continue;
            }

            for ($nameIndex = $index + 1; $nameIndex < $count; $nameIndex++) {
                $nameToken = $tokens[$nameIndex];

                if (is_array($nameToken) && $nameToken[0] === T_STRING) {
                    /** @var class-string $class */
                    $class = $namespace === '' ? $nameToken[1] : "{$namespace}\\{$nameToken[1]}";
                    $classes[] = $class;

                    break;
                }

                if ($nameToken === '{') {
                    break;
                }
            }
        }

        return $classes;
    }

    /**
     * @param  list<array{int, string, int}|string>  $tokens
     * @param  list<int>  $expected
     */
    private function previousSignificantTokenIsOneOf(array $tokens, int $index, array $expected): bool
    {
        for ($index--; $index >= 0; $index--) {
            $token = $tokens[$index];

            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return is_array($token) && in_array($token[0], $expected, true);
        }

        return false;
    }

    /**
     * @param  list<array{int, string, int}|string>  $tokens
     */
    private function namespaceFrom(array $tokens, int $start): string
    {
        $namespace = '';

        for ($index = $start, $count = count($tokens); $index < $count; $index++) {
            $token = $tokens[$index];

            if ($token === ';' || $token === '{') {
                break;
            }

            if (is_array($token) && in_array($token[0], [T_STRING, T_NAME_QUALIFIED, T_NS_SEPARATOR], true)) {
                $namespace .= $token[1];
            }
        }

        return $namespace;
    }

    private function warn(string $message): void
    {
        if ($this->warn !== null) {
            ($this->warn)($message);
        }
    }
}
