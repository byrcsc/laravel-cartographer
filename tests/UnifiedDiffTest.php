<?php

declare(strict_types=1);

use Byrcsc\Cartographer\UnifiedDiff;

it('renders nothing for identical text', function (): void {
    expect((new UnifiedDiff)->render("a\nb\n", "a\nb\n"))->toBe('');
});

it('shows only the drifting region between shared context', function (): void {
    $diff = (new UnifiedDiff)->render(
        "erDiagram\n    posts {\n        int id PK\n    }\n",
        "erDiagram\n    posts {\n        bigint id PK\n    }\n",
    );

    expect($diff)->toBe(<<<'DIFF'
        --- committed
        +++ generated
        @@ -3,1 +3,1 @@
        -        int id PK
        +        bigint id PK
        DIFF);
});

it('reports an addition with no removed lines', function (): void {
    $diff = (new UnifiedDiff)->render("a\nb\n", "a\nnew\nb\n");

    expect($diff)->toContain('@@ -1,0 +2,1 @@', '+new')
        ->and($diff)->not->toContain("\n-");
});

it('truncates a long drift and says how much was left out', function (): void {
    $diff = (new UnifiedDiff)->render(
        implode("\n", array_map(fn (int $line): string => "old {$line}", range(1, 30))),
        implode("\n", array_map(fn (int $line): string => "new {$line}", range(1, 30))),
    );

    expect(preg_match_all('/^-old /m', $diff))->toBe(8)
        ->and(preg_match_all('/^\+new /m', $diff))->toBe(8)
        ->and($diff)->toContain('... 22 more removed line(s)', '... 22 more added line(s)')
        ->and($diff)->toContain('new 1', 'old 1');
});

it('labels the two sides as configured', function (): void {
    $diff = (new UnifiedDiff('on disk', 'regenerated'))->render('a', 'b');

    expect($diff)->toContain('--- on disk', '+++ regenerated');
});

it('rejects a truncation limit below one line', function (): void {
    expect(fn () => new UnifiedDiff(maxLinesPerSide: 0))
        ->toThrow(InvalidArgumentException::class, 'at least one line');
});
