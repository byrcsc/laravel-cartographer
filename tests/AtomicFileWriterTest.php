<?php

declare(strict_types=1);

use Byrcsc\Cartographer\AtomicFileWriter;
use Illuminate\Filesystem\Filesystem;

it('creates missing directories and replaces the destination file', function (): void {
    $directory = sys_get_temp_dir().'/cartographer-writer-'.bin2hex(random_bytes(6));
    $path = $directory.'/nested/erd.md';
    $writer = new AtomicFileWriter(new Filesystem);

    try {
        $writer->write($path, 'first');
        $writer->write($path, 'second');

        expect(file_get_contents($path))->toBe('second')
            ->and(glob(dirname($path).'/.cartographer-*'))->toBe([]);
    } finally {
        (new Filesystem)->deleteDirectory($directory);
    }
});

it('throws when the destination cannot be replaced and removes its temporary file', function (): void {
    $directory = sys_get_temp_dir().'/cartographer-writer-'.bin2hex(random_bytes(6));
    $path = $directory.'/erd.md';
    $writer = new AtomicFileWriter(new Filesystem);
    (new Filesystem)->makeDirectory($path, recursive: true);

    try {
        expect(fn () => $writer->write($path, 'diagram'))
            ->toThrow(RuntimeException::class, "Unable to write ERD to [{$path}].")
            ->and(glob($directory.'/.cartographer-*'))->toBe([]);
    } finally {
        (new Filesystem)->deleteDirectory($directory);
    }
});
