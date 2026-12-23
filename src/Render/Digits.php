<?php

declare(strict_types=1);

namespace Madorin\Barcode\Render;

use Madorin\Barcode\{Label, Symbol};

/** @internal The labels of a symbol, with digits of our own drawn by a round pen: as an SVG path or as runs of pixels. */
final class Digits
{

    /** The cell of a digit and the thickness of the pen, in eighths of a module at the usual 7 × 8 modules. */
    private const int WIDTH = 56;

    private const int HEIGHT = 64;

    private const int PEN = 8;

    /** In pixels, right and down of the centre: an edge exactly on centres would else add a pixel to the thickness. */
    private const float NUDGE = 1e-6;

    /** Polylines, x and y in turn. */
    private const array STROKES = [
        [[28, 4, 18, 7, 12, 16, 10, 32, 12, 48, 18, 57, 28, 60, 38, 57, 44, 48, 46, 32, 44, 16, 38, 7, 28, 4]],
        [[16, 16, 30, 4, 30, 60]],
        [[11, 16, 15, 8, 23, 4, 32, 4, 40, 8, 44, 16, 43, 25, 38, 33, 11, 60, 45, 60]],
        [
            [12, 8, 20, 4, 31, 4, 39, 8, 42, 16, 39, 25, 31, 29, 22, 29],
            [31, 29, 40, 33, 45, 43, 42, 53, 34, 59, 23, 60, 11, 56],
        ],
        [[35, 60, 35, 4, 10, 43, 47, 43]],
        [[42, 4, 16, 4, 14, 28, 24, 25, 34, 26, 42, 32, 45, 42, 42, 52, 34, 59, 23, 60, 11, 56]],
        [[40, 5, 29, 8, 19, 17, 12, 30, 11, 42, 14, 53, 22, 59, 32, 60, 41, 55, 45, 46, 44, 36, 37, 28, 27, 27, 17, 31, 11, 42]],
        [[11, 4, 45, 4, 30, 30, 24, 60]],
        [[
            28, 29, 18, 25, 13, 16, 18, 7, 28, 4, 38, 7, 43, 16, 38, 25, 28, 29,
            16, 34, 11, 44, 16, 55, 28, 60, 40, 55, 45, 44, 40, 34, 28, 29,
        ]],
        [[16, 59, 27, 56, 37, 47, 44, 34, 45, 22, 42, 11, 34, 5, 24, 4, 15, 9, 11, 18, 12, 28, 19, 36, 29, 37, 39, 33, 45, 22]],
    ];

    /** @throws \InvalidArgumentException for a label that is not digits or not within the height, or that the margin would cut */
    static public function check(Symbol $symbol, int $margin): void
    {
        $needed = 0;
        foreach ($symbol->labels as $label) {
            if (preg_match('/^[0-9]+$/D', $label->text) !== 1) {
                throw new \InvalidArgumentException("a label has only digits and at least one, got '$label->text'");
            }
            if ($label->y < 0 || $label->y + $label->height > $symbol->height) {
                throw new \InvalidArgumentException("the label '$label->text' is not within the height of the symbol, $symbol->height modules");
            }
            $needed = max($needed, -$label->x, $label->x + $label->width - $symbol->width);
        }
        if ($margin < $needed) {
            throw new \InvalidArgumentException("a margin of $margin cuts the text of the symbol, it needs at least $needed");
        }
    }

    /**
     * @param list<Label> $labels
     * @return array<int|string, string> by the thickness of the pen, in modules: the data of a path to stroke
     */
    static public function paths(array $labels, int $margin): array
    {
        $paths = [];
        foreach (self::cells($labels) as [$digit, $left, $top, $unit]) {
            $d = '';
            foreach (self::STROKES[$digit] as $stroke) {
                foreach ($stroke as $i => $at) {
                    $d .= ($i === 0 ? 'M' : ' ') . round($margin + ($i % 2 === 0 ? $left : $top) + $at * $unit, 3);
                }
            }
            $pen = (string) round(self::PEN * $unit, 3);
            $paths[$pen] = ($paths[$pen] ?? '') . $d;
        }

        return $paths;
    }

    /**
     * @param list<Label> $labels
     * @param int $scale the pixels of a module
     * @return array<int, array<int, list<array{int, int}>>> by the row of modules and that of pixels in it: the runs of
     *                                                       dark pixels, from the left of the symbol, and their lengths
     */
    static public function pixels(array $labels, int $scale): array
    {
        $rows = [];
        $known = [];
        foreach (self::cells($labels) as [$digit, $left, $top, $unit]) {
            $x = (int) round($left * $scale);
            $y = (int) round($top * $scale);
            $unit *= $scale;
            foreach ($known["$digit $unit"] ??= self::runs($digit, $unit) as [$row, $from, $length]) {
                $rows[intdiv($y + $row, $scale)][($y + $row) % $scale][] = [$x + $from, $length];
            }
        }

        return $rows;
    }

    /**
     * @param list<Label> $labels
     * @return iterable<array{int, float, float, float}> a digit, the left and the top of its cell and an eighth, in modules
     */
    static private function cells(array $labels): iterable
    {
        foreach ($labels as $label) {
            $share = $label->width / strlen($label->text);
            $unit = min($share / self::WIDTH, $label->height / self::HEIGHT);
            $left = $label->x + ($share - self::WIDTH * $unit) / 2;
            $top = $label->y + $label->height - self::HEIGHT * $unit;
            foreach (str_split($label->text) as $i => $digit) {
                yield [(int) $digit, $left + $i * $share, $top, $unit];
            }
        }
    }

    /**
     * A pixel is dark when its centre is under the pen. A segment drawn by a round pen is convex, so it covers a single
     * run of a row, which is much faster to find than the distance from every pixel.
     * @param float $unit the pixels of an eighth
     * @return list<array{int, int, int}> the row, the first pixel and the length
     */
    static private function runs(int $digit, float $unit): array
    {
        $runs = [];
        // Thinner than a pixel, it would miss most centres.
        $radius = max(1, self::PEN * $unit) / 2;
        foreach (self::STROKES[$digit] as $stroke) {
            $points = array_chunk(array_map(fn (int $at) => $at * $unit, $stroke), 2);
            for ($i = 1, $count = count($points); $i < $count; $i++) {
                [[$ax, $ay], [$bx, $by]] = [$points[$i - 1], $points[$i]];
                $last = self::before(max($ay, $by) + $radius);
                for ($row = self::from(min($ay, $by) - $radius); $row <= $last; $row++) {
                    $run = self::run($ax, $ay, $bx, $by, $radius, $row + 0.5 + self::NUDGE);
                    if ($run !== null) {
                        $runs[] = [$row, ...$run];
                    }
                }
            }
        }

        return $runs;
    }

    /** @return ?array{int, int} the first pixel and the length of what a segment covers of the line at $y */
    static private function run(float $ax, float $ay, float $bx, float $by, float $radius, float $y): ?array
    {
        // Where the line cuts the round ends, then the two sides: the farthest two are the ends of the run.
        $cuts = [];
        foreach ([[$ax, $ay], [$bx, $by]] as [$cx, $cy]) {
            $square = $radius ** 2 - ($y - $cy) ** 2;
            if ($square >= 0) {
                array_push($cuts, $cx - sqrt($square), $cx + sqrt($square));
            }
        }
        if ($ay !== $by) {
            $length = hypot($bx - $ax, $by - $ay);
            foreach ([$radius / $length, -$radius / $length] as $side) {
                $t = ($y - $ay - $side * ($bx - $ax)) / ($by - $ay);
                if ($t >= 0 && $t <= 1) {
                    $cuts[] = $ax + $t * ($bx - $ax) - $side * ($by - $ay);
                }
            }
        }
        if ($cuts === []) {
            return null;
        }
        $from = self::from(min($cuts));
        $length = self::before(max($cuts)) - $from + 1;

        return $length > 0 ? [$from, $length] : null;
    }

    /** The first pixel with its centre at $edge or after. */
    static private function from(float $edge): int
    {
        return (int) ceil($edge - 0.5 - self::NUDGE);
    }

    /** The last pixel with its centre before $edge. */
    static private function before(float $edge): int
    {
        return (int) floor($edge - 0.5 - self::NUDGE);
    }
}
