<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use InvalidArgumentException;

/**
 * The limits hosted Mermaid renderers enforce. Cartographer never changes the
 * diagram to fit them: the source is valid Mermaid at any size. Crossing one
 * only means GitHub, GitLab and friends will refuse to draw it, so the command
 * says so before the file is committed.
 */
final readonly class RendererLimits
{
    public const int DEFAULT_MAX_TEXT_SIZE = 50000;

    public const int DEFAULT_MAX_EDGES = 500;

    public function __construct(
        public ?int $maxTextSize = self::DEFAULT_MAX_TEXT_SIZE,
        public ?int $maxEdges = self::DEFAULT_MAX_EDGES,
    ) {
        if ($maxTextSize !== null && $maxTextSize < 1) {
            throw new InvalidArgumentException('The maximum text size must be null or a positive integer.');
        }

        if ($maxEdges !== null && $maxEdges < 1) {
            throw new InvalidArgumentException('The maximum edge count must be null or a positive integer.');
        }
    }

    /**
     * Warnings for a rendered diagram, in the order the limits are declared.
     * An empty list means every measurement is within its limit.
     *
     * @param  string  $diagram  the raw Mermaid source, without any Markdown wrapper
     * @return list<string>
     */
    public function warnings(string $diagram, int $edgeCount): array
    {
        $warnings = [];
        // Mermaid measures maxTextSize in characters, not bytes.
        $characters = mb_strlen($diagram);

        if ($this->maxTextSize !== null && $characters > $this->maxTextSize) {
            $warnings[] = sprintf(
                'The diagram is %s characters, over the %s character limit hosted Mermaid renderers enforce (maxTextSize). '
                .'GitHub and GitLab report "Maximum text size in diagram exceeded" instead of drawing it. '
                .'The file itself is valid Mermaid and was written unchanged. '
                .'Shrink it with --columns=keys or --columns=none, split it into groups under '
                .'[cartographer.groups], render it yourself with --format=svg, or raise '
                .'[cartographer.limits.max_text_size] if your renderer is configured for more.',
                number_format($characters),
                number_format($this->maxTextSize),
            );
        }

        if ($this->maxEdges !== null && $edgeCount > $this->maxEdges) {
            $warnings[] = sprintf(
                'The diagram has %s relationship edges, over the %s edge limit hosted Mermaid renderers enforce (maxEdges). '
                .'Renderers stop before drawing a diagram this dense. '
                .'The file itself is valid Mermaid and was written unchanged. '
                .'Split it into groups under [cartographer.groups], render it yourself with --format=svg, '
                .'shrink it with --models and --depth or --exclude-relations, or raise '
                .'[cartographer.limits.max_edges] if your renderer is configured for more.',
                number_format($edgeCount),
                number_format($this->maxEdges),
            );
        }

        return $warnings;
    }
}
