<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Command\Command;
use Workbench\App\Models\Category;
use Workbench\App\Models\Comment;
use Workbench\App\Models\Document;
use Workbench\App\Models\Post;
use Workbench\App\Models\User;

function groupTestDirectory(): string
{
    $directory = config('cartographer.testing_output_directory');

    if (! is_string($directory)) {
        throw new RuntimeException('The group test output directory was not configured.');
    }

    return $directory;
}

beforeEach(function (): void {
    $directory = sys_get_temp_dir().'/cartographer-groups-'.bin2hex(random_bytes(6));

    config()->set('cartographer.paths', [__DIR__.'/../../workbench/app/Models']);
    config()->set('cartographer.output', $directory.'/docs/erd.md');
    config()->set('cartographer.testing_output_directory', $directory);
    config()->set('cartographer.groups', [
        'content' => [Post::class, Category::class],
        'people' => [User::class, Document::class],
    ]);
});

afterEach(function (): void {
    File::deleteDirectory(groupTestDirectory());
});

it('writes the full diagram and every group in one bare run', function (): void {
    $directory = groupTestDirectory();

    $exitCode = Artisan::call('cartographer:erd');

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(File::exists($directory.'/docs/erd.md'))->toBeTrue()
        ->and(File::exists($directory.'/docs/erd/content.md'))->toBeTrue()
        ->and(File::exists($directory.'/docs/erd/people.md'))->toBeTrue()
        ->and(Artisan::output())->toContain('docs/erd/content.md', 'docs/erd/people.md');
});

it('derives the group extension from the main output', function (): void {
    config()->set('cartographer.output', groupTestDirectory().'/docs/schema.mmd');
    config()->set('cartographer.format', 'mmd');

    Artisan::call('cartographer:erd');

    expect(File::exists(groupTestDirectory().'/docs/schema/content.mmd'))->toBeTrue()
        ->and(File::get(groupTestDirectory().'/docs/schema/content.mmd'))->toStartWith("erDiagram\n");
});

it('honours a per-group output override', function (): void {
    config()->set('cartographer.groups', [
        'content' => ['models' => [Post::class], 'output' => groupTestDirectory().'/elsewhere/content.md'],
    ]);

    Artisan::call('cartographer:erd');

    expect(File::exists(groupTestDirectory().'/elsewhere/content.md'))->toBeTrue()
        ->and(File::exists(groupTestDirectory().'/docs/erd/content.md'))->toBeFalse();
});

it('keeps a boundary relation and draws the foreign entity as an empty stub', function (): void {
    config()->set('cartographer.groups', ['content' => [Post::class, Comment::class]]);

    Artisan::call('cartographer:erd', ['--group' => 'content']);
    $diagram = File::get(groupTestDirectory().'/docs/erd/content.md');

    expect($diagram)->toContain('posts }o--|| users : "author"')
        ->and($diagram)->toContain("    users\n")
        ->and($diagram)->not->toContain('    users {')
        ->and($diagram)->toContain('    posts {', '    comments {');
});

it('renders only the named group when one is given', function (): void {
    $exitCode = Artisan::call('cartographer:erd', ['--group' => 'people']);

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(File::exists(groupTestDirectory().'/docs/erd/people.md'))->toBeTrue()
        ->and(File::exists(groupTestDirectory().'/docs/erd.md'))->toBeFalse()
        ->and(File::exists(groupTestDirectory().'/docs/erd/content.md'))->toBeFalse();
});

it('fails an unknown group with the configured names', function (): void {
    $exitCode = Artisan::call('cartographer:erd', ['--group' => 'billing']);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('Unknown group [billing]', 'content, people');
});

it('refuses to narrow a group run further', function (array $options, string $message): void {
    $exitCode = Artisan::call('cartographer:erd', ['--group' => 'content'] + $options);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain($message)
        ->and(File::exists(groupTestDirectory().'/docs/erd/content.md'))->toBeFalse();
})->with([
    'only' => [['--only' => 'Post'], 'cannot be combined with [--only]'],
    'except' => [['--except' => 'Post'], 'cannot be combined with [--only]'],
    'models' => [['--models' => 'Post'], 'cannot be combined with [--only]'],
    'depth' => [['--depth' => '1'], 'cannot be combined with [--only]'],
    'output' => [['--output' => 'docs/other.md'], 'cannot be combined with [--output]'],
]);

it('names the group in the summary line', function (): void {
    Artisan::call('cartographer:erd', ['--group' => 'content']);

    expect(Artisan::output())->toContain('for group [content]');
});

it('warns when a scope and the seeds do not overlap', function (): void {
    Artisan::call('cartographer:erd', ['--only' => 'Document', '--models' => 'Post', '--depth' => '0']);

    expect(Artisan::output())->toContain('is empty');
});

it('scopes an ad-hoc run without touching the group files', function (): void {
    Artisan::call('cartographer:erd');
    $before = File::get(groupTestDirectory().'/docs/erd/content.md');
    File::delete(groupTestDirectory().'/docs/erd/people.md');

    $exitCode = Artisan::call('cartographer:erd', ['--only' => 'Post,Category']);
    $diagram = File::get(groupTestDirectory().'/docs/erd.md');

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and($diagram)->toContain('    posts {', '    categories {')
        ->and($diagram)->not->toContain('    documents {')
        ->and(File::get(groupTestDirectory().'/docs/erd/content.md'))->toBe($before)
        ->and(File::exists(groupTestDirectory().'/docs/erd/people.md'))->toBeFalse();
});

it('drops excepted models entirely rather than stubbing them', function (): void {
    Artisan::call('cartographer:erd', ['--except' => 'Document']);
    $diagram = File::get(groupTestDirectory().'/docs/erd.md');

    expect($diagram)->not->toContain('documents')
        ->and($diagram)->toContain('    users {');
});

it('composes --except with the configured exclude_models', function (): void {
    config()->set('cartographer.exclude_models', [Document::class]);

    Artisan::call('cartographer:erd', ['--except' => 'Category']);
    $diagram = File::get(groupTestDirectory().'/docs/erd.md');

    expect($diagram)->not->toContain('documents', 'categories')
        ->and($diagram)->toContain('    posts {');
});

it('fails a scope naming a model that does not exist', function (): void {
    $exitCode = Artisan::call('cartographer:erd', ['--only' => 'Nope']);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('Scoped model [Nope] was not found');
});

it('checks every group file and names each stale one', function (): void {
    Artisan::call('cartographer:erd');

    expect(Artisan::call('cartographer:check'))->toBe(Command::SUCCESS)
        ->and(Artisan::output())->toContain('3 diagram(s) up to date.');

    File::put(groupTestDirectory().'/docs/erd/content.md', "drifted\n");
    File::delete(groupTestDirectory().'/docs/erd/people.md');

    expect(Artisan::call('cartographer:check'))->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain(
            'Stale',
            'docs/erd/content.md',
            'Missing',
            'docs/erd/people.md',
            '2 of 3 diagram(s) out of date',
        );
});

it('checks a single group when one is named', function (): void {
    Artisan::call('cartographer:erd');
    File::put(groupTestDirectory().'/docs/erd/people.md', "drifted\n");

    expect(Artisan::call('cartographer:check', ['--group' => 'content']))->toBe(Command::SUCCESS)
        ->and(Artisan::call('cartographer:check', ['--group' => 'people']))->toBe(Command::FAILURE);
});

it('renders groups in config order', function (): void {
    Artisan::call('cartographer:erd');
    $lines = array_values(array_filter(
        explode("\n", Artisan::output()),
        fn (string $line): bool => str_contains($line, 'Written to ['),
    ));

    expect($lines)->toHaveCount(3)
        ->and($lines[0])->toContain('docs/erd.md')
        ->and($lines[1])->toContain('content.md')
        ->and($lines[2])->toContain('people.md');
});
