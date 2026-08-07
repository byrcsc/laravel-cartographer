<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

/**
 * One rendered diagram: the Mermaid source, the file body that carries it, the
 * counts the command reports, and any renderer limit it crossed. An exported
 * image also carries the path of the source file written beside it, which is
 * what cartographer:check compares. Contents are null when the artifact was
 * not rendered, which is how check avoids invoking mermaid-cli at all;
 * comparison always carries the text that decides staleness.
 */
final readonly class GeneratedDiagram
{
    /** @param list<string> $warnings */
    public function __construct(
        public string $path,
        public string $mermaid,
        public ?string $contents,
        public string $comparison,
        public int $entityCount,
        public int $edgeCount,
        public array $warnings = [],
        public ?string $group = null,
        public ?string $sourcePath = null,
    ) {}

    /** The rendered artifact, for a run that asked for one. */
    public function artifact(): string
    {
        if ($this->contents === null) {
            throw new GenerationException("No artifact was rendered for [{$this->path}].");
        }

        return $this->contents;
    }

    /** The file cartographer:check reads to decide whether this is stale. */
    public function comparedPath(): string
    {
        return $this->sourcePath ?? $this->path;
    }
}
