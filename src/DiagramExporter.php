<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

/**
 * Turns Mermaid source into a rendered artifact. The only implementation today
 * shells out to a locally installed mermaid-cli; the seam exists so a driver
 * that renders elsewhere can be added without the pipeline noticing.
 */
interface DiagramExporter
{
    /**
     * The raw bytes of the rendered artifact. Nothing is written to disk here:
     * the caller owns the output path and writes it atomically.
     */
    public function export(string $mermaid, ExportRequest $request): string;
}
