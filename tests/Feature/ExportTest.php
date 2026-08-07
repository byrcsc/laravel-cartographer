<?php

declare(strict_types=1);

use Byrcsc\Cartographer\ExportRequest;
use Byrcsc\Cartographer\MermaidCliExporter;
use Byrcsc\Cartographer\MermaidCliLocator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Command\Command;
use Workbench\App\Models\Post;

function exportTestDirectory(): string
{
    $directory = config('cartographer.testing_output_directory');

    if (! is_string($directory)) {
        throw new RuntimeException('The export test output directory was not configured.');
    }

    return $directory;
}

/**
 * Stands in for mermaid-cli so the pipeline around the export is tested
 * everywhere, not only on machines that happen to have node installed. The
 * real binary is exercised by the test at the bottom of this file.
 */
function installStubMermaidCli(string $directory, ?string $script = null): string
{
    File::ensureDirectoryExists($directory);
    $path = $directory.'/mmdc';
    File::put($path, "#!/bin/sh\n".($script ?? <<<'SH'
        while [ $# -gt 0 ]; do
            case "$1" in
                --input) input="$2"; shift 2 ;;
                --output) output="$2"; shift 2 ;;
                *) shift ;;
            esac
        done
        printf '<svg data-source="%s"/>' "$(cat "$input" | head -1)" > "$output"
        SH));
    chmod($path, 0755);

    return $path;
}

function realMermaidCli(): ?string
{
    $binary = trim((string) shell_exec('command -v mmdc 2>/dev/null'));

    return $binary === '' ? null : $binary;
}

beforeEach(function (): void {
    $directory = sys_get_temp_dir().'/cartographer-export-feature-'.bin2hex(random_bytes(6));

    config()->set('cartographer.paths', [__DIR__.'/../../workbench/app/Models']);
    config()->set('cartographer.output', $directory.'/docs/erd.md');
    config()->set('cartographer.testing_output_directory', $directory);
    config()->set('cartographer.export.mermaid_cli', installStubMermaidCli($directory.'/bin'));
});

afterEach(function (): void {
    File::deleteDirectory(exportTestDirectory());
});

it('writes the image at the format extension with its source beside it', function (string $format): void {
    $exitCode = Artisan::call('cartographer:erd', ['--format' => $format]);
    $image = exportTestDirectory().'/docs/erd.'.$format;

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(File::exists($image))->toBeTrue()
        ->and(File::exists($image.'.mmd'))->toBeTrue()
        ->and(File::get($image.'.mmd'))->toStartWith("erDiagram\n")
        ->and(File::exists(exportTestDirectory().'/docs/erd.md'))->toBeFalse();
})->with(['svg', 'png']);

it('exports every group alongside the full diagram', function (): void {
    config()->set('cartographer.groups', ['content' => [Post::class]]);

    Artisan::call('cartographer:erd', ['--format' => 'svg']);

    expect(File::exists(exportTestDirectory().'/docs/erd.svg'))->toBeTrue()
        ->and(File::exists(exportTestDirectory().'/docs/erd/content.svg'))->toBeTrue()
        ->and(File::exists(exportTestDirectory().'/docs/erd/content.svg.mmd'))->toBeTrue();
});

it('never warns about hosted renderer limits on an export', function (): void {
    config()->set('cartographer.limits.max_text_size', 10);
    config()->set('cartographer.limits.max_edges', 1);

    $exitCode = Artisan::call('cartographer:erd', ['--format' => 'svg']);

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(Artisan::output())->not->toContain('maxTextSize', 'maxEdges')
        ->and(File::exists(exportTestDirectory().'/docs/erd.svg'))->toBeTrue();
});

it('exports the same source that format=mmd would emit', function (): void {
    Artisan::call('cartographer:erd', ['--format' => 'mmd', '--output' => exportTestDirectory().'/text.mmd']);
    Artisan::call('cartographer:erd', ['--format' => 'svg', '--output' => exportTestDirectory().'/image.svg']);

    expect(File::get(exportTestDirectory().'/image.svg.mmd'))
        ->toBe(File::get(exportTestDirectory().'/text.mmd'));
});

it('leaves no output behind when the render fails', function (): void {
    config()->set('cartographer.export.mermaid_cli', installStubMermaidCli(
        exportTestDirectory().'/broken',
        "echo 'Syntax error in graph' >&2\nexit 1\n",
    ));

    $exitCode = Artisan::call('cartographer:erd', ['--format' => 'svg']);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('mermaid-cli failed', 'Syntax error in graph')
        ->and(File::exists(exportTestDirectory().'/docs/erd.svg'))->toBeFalse()
        ->and(File::exists(exportTestDirectory().'/docs/erd.svg.mmd'))->toBeFalse();
});

it('fails with the install hint when no binary is available', function (): void {
    config()->set('cartographer.export.mermaid_cli', null);
    $path = getenv('PATH');
    putenv('PATH='.exportTestDirectory().'/empty');

    try {
        $exitCode = Artisan::call('cartographer:erd', ['--format' => 'svg']);

        expect($exitCode)->toBe(Command::FAILURE)
            ->and(Artisan::output())->toContain('npm i -D @mermaid-js/mermaid-cli');
    } finally {
        putenv('PATH='.(is_string($path) ? $path : ''));
    }
});

it('draws the export in the configured theme and font', function (): void {
    config()->set('cartographer.export.mermaid_cli', installStubMermaidCli(exportTestDirectory().'/recording', <<<'SH'
        while [ $# -gt 0 ]; do
            case "$1" in
                --output) output="$2"; shift 2 ;;
                --configFile) config="$2"; shift 2 ;;
                --backgroundColor) background="$2"; shift 2 ;;
                *) shift ;;
            esac
        done
        {
            cat "$config"
            echo "BACKGROUND $background"
        } > "$output"
        SH));

    Artisan::call('cartographer:erd', ['--format' => 'svg', '--theme' => 'dracula', '--font' => 'sans']);
    $rendered = File::get(exportTestDirectory().'/docs/erd.svg');

    expect($rendered)->toContain('"theme": "base"', '"background": "#282a36"', 'Inter')
        ->and($rendered)->toContain('BACKGROUND #282a36')
        ->and($rendered)->not->toContain('JetBrains Mono');
});

it('draws the export in a user defined preset', function (): void {
    config()->set('cartographer.themes', [
        'midnight' => ['themeVariables' => ['background' => '#11131a'], 'font' => 'sans'],
    ]);
    config()->set('cartographer.export.theme', 'midnight');
    config()->set('cartographer.export.mermaid_cli', installStubMermaidCli(exportTestDirectory().'/recording', <<<'SH'
        while [ $# -gt 0 ]; do
            case "$1" in
                --output) output="$2"; shift 2 ;;
                --configFile) config="$2"; shift 2 ;;
                *) shift ;;
            esac
        done
        cat "$config" > "$output"
        SH));

    Artisan::call('cartographer:erd', ['--format' => 'svg']);

    expect(File::get(exportTestDirectory().'/docs/erd.svg'))->toContain('#11131a', 'Inter');
});

it('fails an unknown theme or font listing the available names', function (string $option, string $value, string $message): void {
    $exitCode = Artisan::call('cartographer:erd', ['--format' => 'svg', $option => $value]);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain($message)
        ->and(File::exists(exportTestDirectory().'/docs/erd.svg'))->toBeFalse();
})->with([
    'theme' => ['--theme', 'solarized', 'Unknown theme [solarized]. Available themes: dracula, light.'],
    'font' => ['--font', 'comic', 'Unknown font [comic]. Available fonts: mono, sans, default.'],
]);

it('keeps text output theme neutral and says so', function (): void {
    $plain = exportTestDirectory().'/plain.md';
    $themed = exportTestDirectory().'/themed.md';
    Artisan::call('cartographer:erd', ['--output' => $plain]);

    $exitCode = Artisan::call('cartographer:erd', ['--output' => $themed, '--theme' => 'dracula', '--font' => 'sans']);
    $diagram = File::get($themed);

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(Artisan::output())->toContain('svg and png exports only')
        ->and($diagram)->toBe(File::get($plain))
        ->and($diagram)->not->toContain('%%{init', 'themeVariables', '#282a36');
});

it('keeps the theme notice out of piped stdout', function (): void {
    $exitCode = Artisan::call('cartographer:erd', ['--stdout' => true, '--theme' => 'dracula']);
    $output = Artisan::output();

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and($output)->toStartWith('<!-- Generated by byrcsc/laravel-cartographer. -->')
        ->and($output)->toEndWith("```\n")
        ->and($output)->not->toContain('svg and png exports only');
});

it('ignores an unknown theme on a text format rather than failing', function (): void {
    $exitCode = Artisan::call('cartographer:erd', ['--theme' => 'solarized', '--font' => 'comic']);

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(Artisan::output())->toContain('svg and png exports only')
        ->and(File::exists(exportTestDirectory().'/docs/erd.md'))->toBeTrue();
});

it('renders a real dracula export', function (): void {
    config()->set('cartographer.export.mermaid_cli', realMermaidCli());

    $exitCode = Artisan::call('cartographer:erd', ['--format' => 'svg', '--theme' => 'dracula']);

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(File::get(exportTestDirectory().'/docs/erd.svg'))->toContain('#282a36');
})->skip(fn (): bool => realMermaidCli() === null, 'mermaid-cli is not installed');

it('checks an exported diagram through its source rather than the bytes', function (): void {
    config()->set('cartographer.format', 'svg');
    Artisan::call('cartographer:erd');
    $image = exportTestDirectory().'/docs/erd.svg';

    expect(Artisan::call('cartographer:check'))->toBe(Command::SUCCESS);

    // A renderer upgrade changes the bytes without changing the diagram.
    File::put($image, '<svg data-source="rendered by another version"/>');

    expect(Artisan::call('cartographer:check'))->toBe(Command::SUCCESS);

    File::put($image.'.mmd', "erDiagram\n    drifted\n");

    expect(Artisan::call('cartographer:check'))->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('Stale', '-    drifted');
});

it('reports a missing image as stale even when its source is current', function (): void {
    config()->set('cartographer.format', 'svg');
    Artisan::call('cartographer:erd');
    File::delete(exportTestDirectory().'/docs/erd.svg');

    expect(Artisan::call('cartographer:check'))->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('Missing', 'docs/erd.svg');
});

it('renders a real :format diagram through mermaid-cli', function (string $format, string $signature): void {
    config()->set('cartographer.export.mermaid_cli', realMermaidCli());

    $exitCode = Artisan::call('cartographer:erd', ['--format' => $format]);
    $image = exportTestDirectory().'/docs/erd.'.$format;

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(substr(File::get($image), 0, strlen($signature)))->toBe($signature);
})->with([
    'svg' => ['svg', '<svg'],
    'png' => ['png', "\x89PNG"],
])->skip(fn (): bool => realMermaidCli() === null, 'mermaid-cli is not installed');

it('exports source far past the size a hosted renderer will draw', function (): void {
    // Mermaid's own default maxTextSize is 50000 characters. The export config
    // raises it, so a diagram this size renders where GitHub would refuse.
    $entities = implode("\n", array_map(
        fn (int $index): string => sprintf("    table_%d {\n        bigint id PK\n        varchar name_%d\n    }", $index, $index),
        range(1, 900),
    ));
    $mermaid = "erDiagram\n".$entities."\n";

    expect(mb_strlen($mermaid))->toBeGreaterThan(50000);

    $rendered = (new MermaidCliExporter(new MermaidCliLocator))->export($mermaid, new ExportRequest(
        format: 'svg',
        basePath: exportTestDirectory(),
        binary: realMermaidCli(),
    ));

    expect($rendered)->toContain('<svg')
        ->and($rendered)->not->toContain('Maximum text size in diagram exceeded');
})->skip(fn (): bool => realMermaidCli() === null, 'mermaid-cli is not installed');
