<?php

declare(strict_types=1);

use Byrcsc\Cartographer\Commands\CheckCommand;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Command\Command;

function checkTestDirectory(): string
{
    $directory = config('cartographer.testing_output_directory');

    if (! is_string($directory)) {
        throw new RuntimeException('The check test output directory was not configured.');
    }

    return $directory;
}

function generatedOutputPath(): string
{
    $path = config('cartographer.output');

    if (! is_string($path)) {
        throw new RuntimeException('The check test output path was not configured.');
    }

    return $path;
}

beforeEach(function (): void {
    $directory = sys_get_temp_dir().'/cartographer-check-'.bin2hex(random_bytes(6));

    config()->set('cartographer.paths', [__DIR__.'/../../workbench/app/Models']);
    config()->set('cartographer.output', $directory.'/docs/erd.md');
    config()->set('cartographer.testing_output_directory', $directory);
});

afterEach(function (): void {
    File::deleteDirectory(checkTestDirectory());
});

it('registers the check command surface', function (): void {
    $command = Artisan::all()['cartographer:check'] ?? null;

    expect($command)->toBeInstanceOf(CheckCommand::class);

    if (! $command instanceof CheckCommand) {
        throw new RuntimeException('The cartographer:check command was not registered.');
    }

    expect(array_keys($command->getDefinition()->getOptions()))->toContain('connection')
        ->and($command->getDefinition()->hasOption('output'))->toBeFalse();
});

it('passes on freshly generated output', function (): void {
    Artisan::call('cartographer:erd');

    $exitCode = Artisan::call('cartographer:check');

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(Artisan::output())->toContain('1 diagram(s) up to date.')
        ->and(Artisan::output())->not->toContain('Stale', 'Missing');
});

it('fails on an edited file with a diff and the fix instruction', function (): void {
    Artisan::call('cartographer:erd');
    $path = generatedOutputPath();
    File::put($path, str_replace('erDiagram', 'erDiagram %% hand edited', File::get($path)));

    $exitCode = Artisan::call('cartographer:check');
    $output = Artisan::output();

    expect($exitCode)->toBe(Command::FAILURE)
        ->and($output)->toContain(
            'Stale',
            $path,
            '--- committed',
            '+++ generated',
            '-erDiagram %% hand edited',
            '+erDiagram',
            'php artisan cartographer:erd',
        );
});

it('reports a missing file as stale rather than as an error', function (): void {
    $exitCode = Artisan::call('cartographer:check');
    $output = Artisan::output();

    expect($exitCode)->toBe(Command::FAILURE)
        ->and($output)->toContain('Missing', generatedOutputPath(), 'php artisan cartographer:erd')
        ->and($output)->not->toContain('Unable to');
});

it('fails when the schema drifts away from the committed diagram', function (): void {
    Artisan::call('cartographer:erd');

    Schema::table('users', function (Blueprint $table): void {
        $table->string('nickname')->nullable();
    });

    expect(Artisan::call('cartographer:check'))->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('Stale', '+        varchar nickname');
});

it('fails when the config drifts away from the committed diagram', function (): void {
    Artisan::call('cartographer:erd');

    config()->set('cartographer.columns.mode', 'none');

    expect(Artisan::call('cartographer:check'))->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('Stale');
});

it('writes nothing to disk', function (): void {
    Artisan::call('cartographer:erd');
    $path = generatedOutputPath();
    $before = File::get($path);
    $directory = dirname($path);
    $filesBefore = File::files($directory);

    config()->set('cartographer.columns.mode', 'keys');

    expect(Artisan::call('cartographer:check'))->toBe(Command::FAILURE)
        ->and(File::get($path))->toBe($before)
        ->and(File::files($directory))->toHaveCount(count($filesBefore));
});

it('runs against a read-only checkout', function (): void {
    Artisan::call('cartographer:erd');
    $path = generatedOutputPath();
    $directory = dirname($path);
    File::put($path, str_replace('erDiagram', 'erDiagram %% drifted', File::get($path)));
    chmod($directory, 0555);

    try {
        expect(Artisan::call('cartographer:check'))->toBe(Command::FAILURE)
            ->and(Artisan::output())->toContain('Stale')
            ->and(Artisan::output())->not->toContain('Unable to');
    } finally {
        chmod($directory, 0755);
    }
})->skip(fn (): bool => posix_getuid() === 0, 'root ignores directory permissions');

it('creates no output directory when the file has never been generated', function (): void {
    $directory = dirname(generatedOutputPath());

    expect(Artisan::call('cartographer:check'))->toBe(Command::FAILURE)
        ->and(File::isDirectory($directory))->toBeFalse();
});

it('surfaces a generation failure instead of reporting staleness', function (): void {
    config()->set('cartographer.paths', [checkTestDirectory().'/missing-models']);

    expect(Artisan::call('cartographer:check'))->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('No Eloquent models', 'cartographer.paths')
        ->and(Artisan::output())->not->toContain('Stale', 'Missing');
});

it('checks against the connection it is pointed at', function (): void {
    Artisan::call('cartographer:erd');

    expect(Artisan::call('cartographer:check', ['--connection' => activeTestDatabaseConnection()]))
        ->toBe(Command::SUCCESS);
});
