<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Renders through a locally installed mermaid-cli. Because Cartographer owns
 * the renderer configuration here, the size limits hosted renderers enforce do
 * not apply: an export succeeds on diagrams GitHub refuses to draw.
 */
final class MermaidCliExporter implements DiagramExporter
{
    /**
     * Well above anything a schema produces. Mermaid still needs a number, and
     * an unbounded value is not accepted.
     */
    public const int EXPORT_MAX_TEXT_SIZE = 100_000_000;

    public const int EXPORT_MAX_EDGES = 1_000_000;

    /** Long enough for a large diagram, short enough that a hung run ends. */
    public const float TIMEOUT_SECONDS = 300.0;

    public function __construct(private readonly MermaidCliLocator $locator) {}

    public function export(string $mermaid, ExportRequest $request): string
    {
        $binary = $this->locator->locate($request->binary, $request->basePath);
        $workspace = $this->workspace();

        try {
            // mermaid-cli picks the input and output formats off the extension.
            $source = $this->write($workspace.DIRECTORY_SEPARATOR.'diagram.mmd', $mermaid);
            $config = $this->write($workspace.DIRECTORY_SEPARATOR.'config.json', $this->configuration($request));
            $target = $workspace.DIRECTORY_SEPARATOR.'diagram.'.$request->format;
            $arguments = [$binary, '--input', $source, '--output', $target, '--configFile', $config];

            if ($request->backgroundColor !== null) {
                // Without this the canvas behind a dark theme rasterizes white.
                $arguments[] = '--backgroundColor';
                $arguments[] = $request->backgroundColor;
            }

            $process = new Process($arguments);
            $process->setTimeout(self::TIMEOUT_SECONDS);

            try {
                $process->run();
            } catch (ProcessTimedOutException $exception) {
                throw new GenerationException(sprintf(
                    'mermaid-cli did not finish within %d seconds. Raise the limit by rendering fewer entities, '
                    .'or check that the binary at [%s] works.',
                    (int) self::TIMEOUT_SECONDS,
                    $binary,
                ), previous: $exception);
            }

            if (! $process->isSuccessful()) {
                throw new GenerationException(sprintf(
                    "mermaid-cli failed to render the %s diagram (exit code %s).\n%s",
                    $request->format,
                    $process->getExitCode() ?? 'unknown',
                    trim($process->getErrorOutput().$process->getOutput()) ?: 'It produced no output.',
                ));
            }

            $rendered = @file_get_contents($target);

            if ($rendered === false || $rendered === '') {
                throw new GenerationException('mermaid-cli reported success but wrote no output.');
            }

            return $rendered;
        } finally {
            $this->discard($workspace);
        }
    }

    /** The renderer configuration mmdc is handed, with the size limits raised. */
    private function configuration(ExportRequest $request): string
    {
        $configuration = json_encode(
            array_merge($request->mermaidConfig, [
                'maxTextSize' => self::EXPORT_MAX_TEXT_SIZE,
                'maxEdges' => self::EXPORT_MAX_EDGES,
            ]),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
        );

        if ($configuration === false) {
            throw new GenerationException('The mermaid-cli configuration could not be encoded.');
        }

        return $configuration;
    }

    /**
     * A private directory for this run's files, so nothing else can read or
     * replace the source between writing it and handing it to mermaid-cli.
     */
    private function workspace(): string
    {
        $path = @tempnam(sys_get_temp_dir(), 'cartographer-export-');

        if ($path === false || @unlink($path) === false || @mkdir($path, 0700) === false) {
            throw new GenerationException('A temporary directory for the export could not be created.');
        }

        return $path;
    }

    private function write(string $path, string $contents): string
    {
        if (@file_put_contents($path, $contents) === false) {
            throw new GenerationException('A temporary file for the export could not be written.');
        }

        return $path;
    }

    private function discard(string $workspace): void
    {
        foreach (glob($workspace.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($workspace);
    }
}
