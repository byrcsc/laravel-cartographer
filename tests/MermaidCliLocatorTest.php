<?php

declare(strict_types=1);

use Byrcsc\Cartographer\GenerationException;
use Byrcsc\Cartographer\MermaidCliLocator;
use Illuminate\Support\Facades\File;

function locatorWorkspacePath(): string
{
    $directory = config('cartographer.testing_locator_workspace');

    if (! is_string($directory)) {
        throw new RuntimeException('The locator test workspace was not configured.');
    }

    return $directory;
}

function originalSearchPath(): string
{
    $path = config('cartographer.testing_original_path');

    return is_string($path) ? $path : '';
}

function fakeBinary(string $directory, string $name = 'mmdc'): string
{
    File::ensureDirectoryExists($directory);
    $path = $directory.'/'.$name;
    File::put($path, "#!/bin/sh\nexit 0\n");
    chmod($path, 0755);

    return $path;
}

beforeEach(function (): void {
    $directory = sys_get_temp_dir().'/cartographer-locator-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($directory);
    config()->set('cartographer.testing_locator_workspace', $directory);
    config()->set('cartographer.testing_original_path', (string) getenv('PATH'));
    putenv('PATH='.$directory.'/empty');
});

afterEach(function (): void {
    putenv('PATH='.originalSearchPath());
    File::deleteDirectory(locatorWorkspacePath());
});

it('prefers the configured binary over everything else', function (): void {
    $configured = fakeBinary(locatorWorkspacePath().'/custom');
    fakeBinary(locatorWorkspacePath().'/project/node_modules/.bin');
    putenv('PATH='.locatorWorkspacePath().'/path');
    fakeBinary(locatorWorkspacePath().'/path');

    expect((new MermaidCliLocator)->locate($configured, locatorWorkspacePath().'/project'))->toBe($configured);
});

it('prefers the project binary over the one on PATH', function (): void {
    $local = fakeBinary(locatorWorkspacePath().'/project/node_modules/.bin');
    putenv('PATH='.locatorWorkspacePath().'/path');
    fakeBinary(locatorWorkspacePath().'/path');

    expect((new MermaidCliLocator)->locate(null, locatorWorkspacePath().'/project'))->toBe($local);
});

it('falls back to the binary on PATH', function (): void {
    putenv('PATH='.locatorWorkspacePath().'/path');
    $onPath = fakeBinary(locatorWorkspacePath().'/path');

    expect((new MermaidCliLocator)->locate(null, locatorWorkspacePath().'/project'))->toBe($onPath);
});

it('fails with an install hint when nothing is found', function (): void {
    expect(fn () => (new MermaidCliLocator)->locate(null, locatorWorkspacePath().'/project'))
        ->toThrow(
            GenerationException::class,
            'No mermaid-cli binary was found in [node_modules/.bin/mmdc] or on PATH. '
            .'Install it with [npm i -D @mermaid-js/mermaid-cli], '
            .'or point [cartographer.export.mermaid_cli] at the binary.',
        );
});

it('fails naming the config key when the configured binary is wrong', function (): void {
    $missing = locatorWorkspacePath().'/nowhere/mmdc';

    expect(fn () => (new MermaidCliLocator)->locate($missing, locatorWorkspacePath()))
        ->toThrow(GenerationException::class, "The mermaid-cli binary configured at [{$missing}] is missing or not executable.");
});

it('does not silently fall back when the configured binary is not executable', function (): void {
    File::ensureDirectoryExists(locatorWorkspacePath().'/custom');
    File::put(locatorWorkspacePath().'/custom/mmdc', 'not executable');
    chmod(locatorWorkspacePath().'/custom/mmdc', 0644);
    fakeBinary(locatorWorkspacePath().'/project/node_modules/.bin');

    expect(fn () => (new MermaidCliLocator)->locate(locatorWorkspacePath().'/custom/mmdc', locatorWorkspacePath().'/project'))
        ->toThrow(GenerationException::class, 'cartographer.export.mermaid_cli');
});
