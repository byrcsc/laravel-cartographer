<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

/**
 * One rendered diagram: the Mermaid source, the file body that carries it, the
 * counts the command reports, and any renderer limit it crossed.
 */
final readonly class GeneratedDiagram
{
    /** @param list<string> $warnings */
    public function __construct(
        public string $path,
        public string $mermaid,
        public string $contents,
        public int $entityCount,
        public int $edgeCount,
        public array $warnings = [],
        public ?string $group = null,
    ) {}
}
