<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Throwable;

final class AtomicFileWriter
{
    public function __construct(private readonly Filesystem $files) {}

    public function write(string $path, string $contents): void
    {
        $temporaryPath = null;

        try {
            $directory = dirname($path);
            $this->files->ensureDirectoryExists($directory);

            if (! $this->files->isDirectory($directory)) {
                throw new RuntimeException('The output directory could not be created.');
            }

            $temporaryPath = @tempnam($directory, '.cartographer-');

            if ($temporaryPath === false) {
                throw new RuntimeException('A temporary output file could not be created.');
            }

            @chmod($temporaryPath, 0777 - umask());
            $bytes = @file_put_contents($temporaryPath, $contents, LOCK_EX);

            if ($bytes !== strlen($contents) || ! @rename($temporaryPath, $path)) {
                throw new RuntimeException('The output file could not be replaced.');
            }
        } catch (Throwable $exception) {
            throw new RuntimeException("Unable to write ERD to [{$path}].", previous: $exception);
        } finally {
            if (is_string($temporaryPath) && $this->files->exists($temporaryPath)) {
                $this->files->delete($temporaryPath);
            }
        }
    }
}
