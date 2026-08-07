<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

/**
 * One file a run produces: where it goes, and which models it is scoped to.
 * A null scope means the whole application.
 */
final readonly class DiagramTarget
{
    /** @param list<string>|null $scope */
    public function __construct(
        public string $output,
        public ?array $scope = null,
        public ?string $group = null,
    ) {}
}
