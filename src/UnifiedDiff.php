<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use InvalidArgumentException;

/**
 * A short unified diff between a committed file and its regenerated
 * replacement, enough to see what drifted without printing a whole diagram.
 *
 * Both sides are machine-generated from the same renderer, so their differences
 * cluster: trimming the shared head and tail and showing what is left is both
 * cheaper and more readable than a full longest-common-subsequence diff over a
 * file that can run to thousands of lines.
 */
final readonly class UnifiedDiff
{
    public function __construct(
        private string $fromLabel = 'committed',
        private string $toLabel = 'generated',
        private int $maxLinesPerSide = 8,
    ) {
        if ($maxLinesPerSide < 1) {
            throw new InvalidArgumentException('The diff must show at least one line per side.');
        }
    }

    public function render(string $from, string $to): string
    {
        if ($from === $to) {
            return '';
        }

        $fromLines = explode("\n", $from);
        $toLines = explode("\n", $to);
        $prefix = $this->commonPrefix($fromLines, $toLines);
        $suffix = $this->commonSuffix($fromLines, $toLines, $prefix);
        $removed = array_slice($fromLines, $prefix, count($fromLines) - $prefix - $suffix);
        $added = array_slice($toLines, $prefix, count($toLines) - $prefix - $suffix);

        $lines = [
            '--- '.$this->fromLabel,
            '+++ '.$this->toLabel,
            sprintf(
                '@@ -%d,%d +%d,%d @@',
                self::start($prefix, count($removed)),
                count($removed),
                self::start($prefix, count($added)),
                count($added),
            ),
        ];

        return implode("\n", array_merge(
            $lines,
            $this->section($removed, '-'),
            $this->section($added, '+'),
        ));
    }

    /**
     * A side with no lines of its own is numbered from the line before the
     * change, the way diff -u reports a pure insertion or deletion.
     */
    private static function start(int $prefix, int $count): int
    {
        return $count === 0 ? $prefix : $prefix + 1;
    }

    /**
     * The omission marker carries no sign, so it never reads as a line that was
     * itself removed or added.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function section(array $lines, string $sign): array
    {
        $shown = array_map(
            fn (string $line): string => $sign.$line,
            array_slice($lines, 0, $this->maxLinesPerSide),
        );

        if (count($lines) > $this->maxLinesPerSide) {
            $shown[] = sprintf('... %d more %s line(s)', count($lines) - $this->maxLinesPerSide, $sign === '-' ? 'removed' : 'added');
        }

        return $shown;
    }

    /**
     * @param  list<string>  $from
     * @param  list<string>  $to
     */
    private function commonPrefix(array $from, array $to): int
    {
        $length = min(count($from), count($to));

        for ($index = 0; $index < $length; $index++) {
            if ($from[$index] !== $to[$index]) {
                return $index;
            }
        }

        return $length;
    }

    /**
     * @param  list<string>  $from
     * @param  list<string>  $to
     */
    private function commonSuffix(array $from, array $to, int $prefix): int
    {
        $length = min(count($from), count($to)) - $prefix;

        for ($index = 0; $index < $length; $index++) {
            if ($from[count($from) - 1 - $index] !== $to[count($to) - 1 - $index]) {
                return $index;
            }
        }

        return max($length, 0);
    }
}
