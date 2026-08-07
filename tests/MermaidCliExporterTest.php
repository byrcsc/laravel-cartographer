<?php

declare(strict_types=1);

use Byrcsc\Cartographer\ExportRequest;
use Byrcsc\Cartographer\GenerationException;
use Byrcsc\Cartographer\MermaidCliExporter;
use Byrcsc\Cartographer\MermaidCliLocator;
use Illuminate\Support\Facades\File;

/**
 * The exporter is exercised against a stub standing in for mermaid-cli, so the
 * contract with the binary is asserted without needing one installed. A real
 * render is covered by the workbench test, which skips when mmdc is absent.
 */
function stubMermaidCli(string $directory, string $script): string
{
    File::ensureDirectoryExists($directory);
    $path = $directory.'/mmdc';
    File::put($path, "#!/bin/sh\n".$script);
    chmod($path, 0755);

    return $path;
}

/**
 * Echoes back what mermaid-cli was handed, so the test can assert on the
 * arguments and the generated renderer configuration.
 */
function recordingMermaidCli(string $directory): string
{
    return stubMermaidCli($directory, <<<'SH'
        while [ $# -gt 0 ]; do
            case "$1" in
                --input) input="$2"; shift 2 ;;
                --output) output="$2"; shift 2 ;;
                --configFile) config="$2"; shift 2 ;;
                *) shift ;;
            esac
        done
        {
            echo "INPUT"
            cat "$input"
            echo "CONFIG"
            cat "$config"
        } > "$output"
        SH);
}

function exportWorkspace(): string
{
    $directory = config('cartographer.testing_export_workspace');

    if (! is_string($directory)) {
        throw new RuntimeException('The exporter test workspace was not configured.');
    }

    return $directory;
}

beforeEach(function (): void {
    $directory = sys_get_temp_dir().'/cartographer-export-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($directory);
    config()->set('cartographer.testing_export_workspace', $directory);
});

afterEach(function (): void {
    File::deleteDirectory(exportWorkspace());
});

it('hands mermaid-cli the source and returns the rendered bytes', function (): void {
    $binary = recordingMermaidCli(exportWorkspace());
    $exporter = new MermaidCliExporter(new MermaidCliLocator);

    $rendered = $exporter->export("erDiagram\n    users\n", new ExportRequest(
        format: 'svg',
        basePath: exportWorkspace(),
        binary: $binary,
    ));

    expect($rendered)->toContain("INPUT\nerDiagram\n    users\n")
        ->and($rendered)->toContain('"maxTextSize": 100000000', '"maxEdges": 1000000');
});

it('passes the renderer configuration through', function (): void {
    $binary = recordingMermaidCli(exportWorkspace());

    $rendered = (new MermaidCliExporter(new MermaidCliLocator))->export('erDiagram', new ExportRequest(
        format: 'png',
        basePath: exportWorkspace(),
        binary: $binary,
        mermaidConfig: ['theme' => 'base', 'themeVariables' => ['background' => '#282a36']],
    ));

    expect($rendered)->toContain('"theme": "base"', '"background": "#282a36"');
});

it('never lets a configured limit lower the export limits', function (): void {
    $binary = recordingMermaidCli(exportWorkspace());

    $rendered = (new MermaidCliExporter(new MermaidCliLocator))->export('erDiagram', new ExportRequest(
        format: 'svg',
        basePath: exportWorkspace(),
        binary: $binary,
        mermaidConfig: ['maxTextSize' => 10, 'maxEdges' => 1],
    ));

    expect($rendered)->toContain('"maxTextSize": 100000000', '"maxEdges": 1000000')
        ->and($rendered)->not->toContain('"maxTextSize": 10,');
});

it('surfaces stderr and the exit code when the render fails', function (): void {
    $binary = stubMermaidCli(exportWorkspace(), "echo 'Parse error on line 3' >&2\nexit 4\n");

    expect(fn () => (new MermaidCliExporter(new MermaidCliLocator))->export('erDiagram', new ExportRequest(
        format: 'svg',
        basePath: exportWorkspace(),
        binary: $binary,
    )))->toThrow(GenerationException::class, 'Parse error on line 3');
});

it('fails when the binary reports success but writes nothing', function (): void {
    $binary = stubMermaidCli(exportWorkspace(), "exit 0\n");

    expect(fn () => (new MermaidCliExporter(new MermaidCliLocator))->export('erDiagram', new ExportRequest(
        format: 'svg',
        basePath: exportWorkspace(),
        binary: $binary,
    )))->toThrow(GenerationException::class, 'wrote no output');
});

it('leaves no temporary files behind', function (): void {
    $binary = recordingMermaidCli(exportWorkspace());
    $before = glob(sys_get_temp_dir().'/cartographer-export-*') ?: [];

    (new MermaidCliExporter(new MermaidCliLocator))->export('erDiagram', new ExportRequest(
        format: 'svg',
        basePath: exportWorkspace(),
        binary: $binary,
    ));

    expect(glob(sys_get_temp_dir().'/cartographer-export-*') ?: [])->toBe($before);
});
