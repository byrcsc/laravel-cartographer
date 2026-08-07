<?php

declare(strict_types=1);

use Byrcsc\Cartographer\RendererLimits;

it('stays silent within both limits', function (): void {
    $limits = new RendererLimits;

    expect($limits->warnings(str_repeat('a', 100), 10))->toBe([]);
});

it('defaults to the limits mermaid ships with', function (): void {
    $limits = new RendererLimits;

    expect($limits->maxTextSize)->toBe(50000)
        ->and($limits->maxEdges)->toBe(500);
});

it('warns with the measured size, the limit and a remediation', function (): void {
    $warnings = (new RendererLimits(maxTextSize: 1000))->warnings(str_repeat('a', 1200), 0);

    expect($warnings)->toHaveCount(1)
        ->and($warnings[0])->toContain(
            '1,200 characters',
            '1,000 character limit',
            'maxTextSize',
            '--columns=keys',
            '[cartographer.limits.max_text_size]',
        );
});

it('warns distinctly about the edge count', function (): void {
    $warnings = (new RendererLimits(maxEdges: 5))->warnings('erDiagram', 6);

    expect($warnings)->toHaveCount(1)
        ->and($warnings[0])->toContain(
            '6 relationship edges',
            '5 edge limit',
            'maxEdges',
            '[cartographer.limits.max_edges]',
        )
        ->and($warnings[0])->not->toContain('maxTextSize');
});

it('reports both limits when both are crossed', function (): void {
    $warnings = (new RendererLimits(1, 1))->warnings('erDiagram', 2);

    expect($warnings)->toHaveCount(2)
        ->and($warnings[0])->toContain('maxTextSize')
        ->and($warnings[1])->toContain('maxEdges');
});

it('treats a value exactly on the limit as within it', function (): void {
    expect((new RendererLimits(9, 3))->warnings('erDiagram', 3))->toBe([]);
});

it('measures characters rather than bytes', function (): void {
    // Ten multibyte characters: a byte count would put this over the limit.
    expect((new RendererLimits(maxTextSize: 10))->warnings(str_repeat('é', 10), 0))->toBe([]);
});

it('disables a check when its limit is null', function (): void {
    expect((new RendererLimits(null, null))->warnings(str_repeat('a', 100000), 100000))->toBe([])
        ->and((new RendererLimits(null, 5))->warnings(str_repeat('a', 100000), 6))->toHaveCount(1);
});

it('rejects limits below one', function (int $textSize, int $edges, string $message): void {
    expect(fn () => new RendererLimits($textSize, $edges))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'text size' => [0, 500, 'The maximum text size must be null or a positive integer.'],
    'edges' => [50000, -1, 'The maximum edge count must be null or a positive integer.'],
]);
