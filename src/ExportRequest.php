<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

/**
 * What an export needs beyond the diagram itself. A driver that renders
 * somewhere other than a local binary ignores the discovery fields.
 */
final readonly class ExportRequest
{
    /** @param array<string, mixed> $mermaidConfig */
    public function __construct(
        public string $format,
        public string $basePath,
        public ?string $binary = null,
        public array $mermaidConfig = [],
        public ?string $backgroundColor = null,
    ) {}
}
