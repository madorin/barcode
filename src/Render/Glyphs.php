<?php

declare(strict_types=1);

namespace Madorin\Barcode\Render;

use Madorin\Barcode\{Label, Symbol};

/** @internal The labels of a symbol, with characters of our own drawn by a round pen: as an SVG path or as runs of pixels. */
final class Glyphs
{

    /** The cell of a character and the thickness of the pen, in eighths of a module at the usual 7 × 8 modules. */
    private const int WIDTH = 56;

    private const int HEIGHT = 64;

    private const int PEN = 8;

    /** In pixels, right and down of the centre: an edge exactly on centres would else add a pixel to the thickness. */
    private const float NUDGE = 1e-6;

    /** The characters that go below the cell, by at most a quarter of its height. */
    private const string TAILED = '/[gjpqy(),;[\]_{|}]/';

    /** By the character, all of visible ASCII: polylines, x and y in turn. */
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
        '!' => [[28, 4, 28, 42], [28, 58, 28, 60]],
        '"' => [[20, 4, 20, 18], [36, 4, 36, 18]],
        '#' => [[22, 8, 16, 56], [40, 8, 34, 56], [10, 23, 47, 23], [9, 41, 46, 41]],
        '$' => [
            [43, 17, 36, 11, 28, 10, 18, 12, 13, 19, 15, 26, 22, 30, 35, 34, 42, 39, 43, 46, 37, 52, 28, 54, 18, 52, 12, 46],
            [28, 4, 28, 60],
        ],
        '%' => [
            [45, 6, 11, 58],
            [16, 6, 11, 11, 11, 18, 16, 23, 21, 18, 21, 11, 16, 6],
            [40, 41, 35, 46, 35, 53, 40, 58, 45, 53, 45, 46, 40, 41],
        ],
        '&' => [[46, 60, 17, 22, 16, 12, 22, 5, 30, 5, 35, 12, 33, 21, 14, 37, 11, 47, 15, 57, 25, 60, 35, 56, 45, 38]],
        '\'' => [[28, 4, 28, 18]],
        '(' => [[36, 4, 27, 17, 23, 34, 27, 53, 36, 66]],
        ')' => [[20, 4, 29, 17, 33, 34, 29, 53, 20, 66]],
        '*' => [[28, 12, 28, 44], [14, 20, 42, 36], [42, 20, 14, 36]],
        '+' => [[28, 16, 28, 52], [10, 34, 46, 34]],
        ',' => [[30, 56, 29, 62, 23, 72]],
        '-' => [[14, 34, 42, 34]],
        '.' => [[28, 58, 28, 60]],
        '/' => [[44, 4, 12, 60]],
        ':' => [[28, 28, 28, 30], [28, 56, 28, 58]],
        ';' => [[29, 28, 29, 30], [30, 54, 29, 61, 23, 71]],
        '<' => [[43, 14, 13, 34, 43, 54]],
        '=' => [[11, 26, 45, 26], [11, 42, 45, 42]],
        '>' => [[13, 14, 43, 34, 13, 54]],
        '?' => [[13, 13, 18, 6, 28, 4, 38, 7, 43, 16, 40, 25, 30, 33, 28, 42], [28, 58, 28, 60]],
        '@' => [
            [
                45, 54, 36, 60, 25, 60, 15, 54, 10, 43, 10, 22, 15, 10, 26, 4, 36, 6, 44, 14, 46, 26, 46, 42, 40, 45, 36, 40,
                36, 22,
            ],
            [36, 28, 30, 22, 23, 26, 21, 34, 24, 42, 30, 43, 36, 38],
        ],
        'A' => [[9, 60, 28, 4, 47, 60], [16, 41, 40, 41]],
        'B' => [[11, 60, 11, 4, 31, 4, 40, 9, 42, 17, 39, 26, 30, 30, 11, 30], [30, 30, 41, 35, 45, 45, 41, 55, 31, 60, 11, 60]],
        'C' => [[45, 14, 38, 6, 29, 4, 19, 7, 12, 17, 10, 32, 12, 47, 19, 57, 29, 60, 38, 58, 45, 50]],
        'D' => [[11, 4, 11, 60, 28, 60, 39, 54, 45, 42, 45, 22, 39, 10, 28, 4, 11, 4]],
        'E' => [[44, 4, 12, 4, 12, 60, 44, 60], [12, 31, 38, 31]],
        'F' => [[44, 4, 12, 4, 12, 60], [12, 31, 38, 31]],
        'G' => [[45, 14, 38, 6, 29, 4, 19, 7, 12, 17, 10, 32, 12, 47, 19, 57, 29, 60, 38, 58, 45, 52, 45, 35, 31, 35]],
        'H' => [[11, 4, 11, 60], [45, 4, 45, 60], [11, 31, 45, 31]],
        'I' => [[16, 4, 40, 4], [28, 4, 28, 60], [16, 60, 40, 60]],
        'J' => [[24, 4, 42, 4, 42, 46, 38, 56, 28, 60, 18, 57, 12, 48]],
        'K' => [[11, 4, 11, 60], [44, 4, 11, 38], [22, 27, 45, 60]],
        'L' => [[12, 4, 12, 60, 45, 60]],
        'M' => [[9, 60, 9, 4, 28, 36, 47, 4, 47, 60]],
        'N' => [[11, 60, 11, 4, 45, 60, 45, 4]],
        'O' => [[20, 4, 36, 4, 45, 12, 45, 52, 36, 60, 20, 60, 11, 52, 11, 12, 20, 4]],
        'P' => [[11, 60, 11, 4, 31, 4, 41, 9, 45, 19, 41, 30, 31, 35, 11, 35]],
        'Q' => [[20, 4, 36, 4, 45, 12, 45, 52, 36, 60, 20, 60, 11, 52, 11, 12, 20, 4], [31, 45, 47, 60]],
        'R' => [[11, 60, 11, 4, 31, 4, 41, 9, 45, 19, 41, 30, 31, 35, 11, 35], [30, 35, 45, 60]],
        'S' => [[44, 12, 37, 6, 28, 4, 18, 6, 12, 13, 13, 22, 20, 28, 36, 34, 43, 41, 44, 50, 38, 57, 28, 60, 18, 58, 11, 51]],
        'T' => [[9, 4, 47, 4], [28, 4, 28, 60]],
        'U' => [[11, 4, 11, 44, 15, 55, 28, 60, 41, 55, 45, 44, 45, 4]],
        'V' => [[9, 4, 28, 60, 47, 4]],
        'W' => [[7, 4, 16, 60, 28, 24, 40, 60, 49, 4]],
        'X' => [[10, 4, 46, 60], [46, 4, 10, 60]],
        'Y' => [[9, 4, 28, 32, 47, 4], [28, 32, 28, 60]],
        'Z' => [[11, 4, 45, 4, 11, 60, 45, 60]],
        '[' => [[37, 4, 23, 4, 23, 66, 37, 66]],
        '\\' => [[12, 4, 44, 60]],
        ']' => [[19, 4, 33, 4, 33, 66, 19, 66]],
        '^' => [[14, 22, 28, 6, 42, 22]],
        '_' => [[8, 66, 48, 66]],
        '`' => [[22, 4, 32, 14]],
        'a' => [
            [14, 27, 22, 22, 32, 22, 40, 26, 42, 33, 42, 60],
            [42, 39, 24, 41, 14, 45, 12, 52, 17, 59, 27, 60, 36, 57, 42, 51],
        ],
        'b' => [[12, 4, 12, 60], [12, 32, 20, 24, 30, 22, 39, 26, 44, 35, 44, 47, 39, 56, 30, 60, 20, 58, 12, 50]],
        'c' => [[43, 29, 36, 23, 28, 22, 18, 25, 12, 35, 12, 47, 18, 57, 28, 60, 36, 59, 43, 53]],
        'd' => [[44, 4, 44, 60], [44, 32, 36, 24, 26, 22, 17, 26, 12, 35, 12, 47, 17, 56, 26, 60, 36, 58, 44, 50]],
        'e' => [[12, 41, 44, 41, 43, 31, 37, 24, 28, 22, 18, 25, 12, 35, 12, 47, 18, 57, 28, 60, 37, 59, 43, 54]],
        'f' => [[42, 7, 35, 4, 27, 7, 24, 15, 24, 60], [12, 24, 38, 24]],
        'g' => [
            [44, 22, 44, 64, 39, 72, 28, 74, 15, 71],
            [44, 32, 36, 24, 26, 22, 17, 26, 12, 35, 12, 45, 17, 54, 26, 58, 36, 56, 44, 48],
        ],
        'h' => [[12, 4, 12, 60], [12, 33, 21, 24, 31, 22, 40, 26, 43, 34, 43, 60]],
        'i' => [[16, 22, 29, 22, 29, 60], [16, 60, 42, 60], [28, 6, 28, 8]],
        'j' => [[20, 22, 34, 22, 34, 64, 30, 72, 21, 74, 13, 71], [34, 6, 34, 8]],
        'k' => [[13, 4, 13, 60], [42, 22, 13, 45], [24, 37, 43, 60]],
        'l' => [[17, 4, 28, 4, 28, 52, 32, 59, 42, 60]],
        'm' => [
            [8, 60, 8, 22],
            [8, 30, 14, 23, 20, 22, 26, 25, 28, 32, 28, 60],
            [28, 32, 34, 23, 40, 22, 46, 25, 48, 32, 48, 60],
        ],
        'n' => [[12, 22, 12, 60], [12, 33, 21, 24, 31, 22, 40, 26, 43, 34, 43, 60]],
        'o' => [[28, 22, 18, 25, 12, 35, 12, 47, 18, 57, 28, 60, 38, 57, 44, 47, 44, 35, 38, 25, 28, 22]],
        'p' => [[12, 22, 12, 74], [12, 32, 20, 24, 30, 22, 39, 26, 44, 35, 44, 47, 39, 56, 30, 60, 20, 58, 12, 50]],
        'q' => [[44, 22, 44, 74], [44, 32, 36, 24, 26, 22, 17, 26, 12, 35, 12, 47, 17, 56, 26, 60, 36, 58, 44, 50]],
        'r' => [[15, 22, 15, 60], [15, 35, 23, 25, 33, 22, 43, 25]],
        's' => [[42, 28, 35, 23, 27, 22, 18, 23, 13, 29, 15, 36, 25, 40, 36, 43, 43, 48, 41, 56, 33, 60, 23, 60, 12, 54]],
        't' => [[24, 8, 24, 50, 28, 58, 35, 60, 43, 57], [12, 22, 41, 22]],
        'u' => [[13, 22, 13, 47, 16, 56, 25, 60, 35, 58, 43, 49], [43, 22, 43, 60]],
        'v' => [[11, 22, 28, 60, 45, 22]],
        'w' => [[8, 22, 17, 60, 28, 32, 39, 60, 48, 22]],
        'x' => [[12, 22, 44, 60], [44, 22, 12, 60]],
        'y' => [[11, 22, 28, 58], [45, 22, 28, 58, 22, 70, 12, 74]],
        'z' => [[13, 22, 43, 22, 13, 60, 43, 60]],
        '{' => [[38, 4, 30, 6, 27, 12, 27, 28, 19, 35, 27, 42, 27, 58, 30, 64, 38, 66]],
        '|' => [[28, 4, 28, 70]],
        '}' => [[18, 4, 26, 6, 29, 12, 29, 28, 37, 35, 29, 42, 29, 58, 26, 64, 18, 66]],
        '~' => [[10, 37, 17, 30, 25, 31, 32, 37, 40, 38, 46, 31]],
    ];

    /** @throws \InvalidArgumentException for a label that is not visible ASCII or not within the height, or that the margin would cut */
    static public function check(Symbol $symbol, int $margin): void
    {
        $needed = 0;
        foreach ($symbol->labels as $label) {
            if (preg_match('/^[ -~]+$/D', $label->text) !== 1) {
                throw new \InvalidArgumentException("a label has only visible ASCII characters and at least one, got '$label->text'");
            }
            $tail = preg_match(self::TAILED, $label->text) === 1 ? $label->height / 4 : 0;
            if ($label->y < 0 || $label->y + $label->height + $tail > $symbol->height) {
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
        foreach (self::cells($labels) as [$character, $left, $top, $unit]) {
            $d = '';
            foreach (self::STROKES[$character] as $stroke) {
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
        foreach (self::cells($labels) as [$character, $left, $top, $unit]) {
            $x = (int) round($left * $scale);
            $y = (int) round($top * $scale);
            $unit *= $scale;
            foreach ($known["$character $unit"] ??= self::runs($character, $unit) as [$row, $from, $length]) {
                $rows[intdiv($y + $row, $scale)][($y + $row) % $scale][] = [$x + $from, $length];
            }
        }

        return $rows;
    }

    /**
     * @param list<Label> $labels
     * @return iterable<array{string, float, float, float}> a character, the left and the top of its cell and an eighth, in modules
     */
    static private function cells(array $labels): iterable
    {
        foreach ($labels as $label) {
            $share = $label->width / strlen($label->text);
            $unit = min($share / self::WIDTH, $label->height / self::HEIGHT);
            $left = $label->x + ($share - self::WIDTH * $unit) / 2;
            $top = $label->y + $label->height - self::HEIGHT * $unit;
            foreach (str_split($label->text) as $i => $character) {
                if ($character !== ' ') {
                    yield [$character, $left + $i * $share, $top, $unit];
                }
            }
        }
    }

    /**
     * A pixel is dark when its centre is under the pen. A segment drawn by a round pen is convex, so it covers a single
     * run of a row, which is much faster to find than the distance from every pixel.
     * @param float $unit the pixels of an eighth
     * @return list<array{int, int, int}> the row, the first pixel and the length
     */
    static private function runs(string $character, float $unit): array
    {
        $runs = [];
        // Thinner than a pixel, it would miss most centres.
        $radius = max(1, self::PEN * $unit) / 2;
        foreach (self::STROKES[$character] as $stroke) {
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
