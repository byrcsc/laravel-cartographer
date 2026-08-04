<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Command\Command;

it('registers the erd command', function (): void {
    expect(Artisan::all())->toHaveKey('cartographer:erd');
});

it('runs and exits successfully', function (): void {
    expect(Artisan::call('cartographer:erd'))->toBe(Command::SUCCESS);
});

it('accepts every documented option', function (): void {
    $exitCode = Artisan::call('cartographer:erd', [
        '--models' => 'Post,Tag',
        '--depth' => '2',
        '--columns' => 'keys',
        '--exclude-relations' => 'through,morph',
        '--format' => 'mmd',
        '--output' => 'docs/erd.mmd',
        '--stdout' => true,
        '--connection' => 'testing',
    ]);

    expect($exitCode)->toBe(Command::SUCCESS);
});
