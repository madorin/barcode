<?php

declare(strict_types=1);

namespace Madorin\Barcode\Aztec;

/** @internal The codewords drawn: the finder, the mode message around it, the reference grid and the layers. */
final class Grid
{

    /** Modules from a line of the reference grid to the next; one passes through the centre. */
    private const int REFERENCE = 16;

    /**
     * @param list<int> $codewords the error correction included
     * @param int $data how many of them are data
     * @return list<string> a string a row, '1' a dark module
     */
    static public function rows(array $codewords, int $data, Size $size): array
    {
        $rows = self::background($size);
        self::finder($rows, $size);
        self::mode($rows, $data, $size);
        self::layers($rows, $codewords, $size);

        return $rows;
    }

    /** @return list<string> light, with the reference grid of a full symbol */
    static private function background(Size $size): array
    {
        if ($size->compact) {
            return array_fill(0, $size->side, str_repeat('0', $size->side));
        }

        $centre = intdiv($size->side, 2);
        $line = substr(str_repeat('10', $centre + 1), $centre % 2, $size->side);
        $between = str_repeat('0', $size->side);
        for ($x = $centre % self::REFERENCE; $x < $size->side; $x += self::REFERENCE) {
            $between[$x] = '1';
        }
        $odd = str_repeat('0', $size->side);
        $rows = [];
        for ($y = -$centre; $y <= $centre; $y++) {
            $rows[] = match (true) {
                $y % self::REFERENCE === 0 => $line,
                $y % 2 === 0               => $between,
                default                    => $odd,
            };
        }

        return $rows;
    }

    /** @param list<string> $rows */
    static private function finder(array &$rows, Size $size): void
    {
        $centre = intdiv($size->side, 2);
        $radius = self::radius($size);
        for ($y = -$radius; $y <= $radius; $y++) {
            for ($x = -$radius; $x <= $radius; $x++) {
                $ring = max(abs($x), abs($y));
                $rows[$centre + $y][$centre + $x] = $ring < $radius && $ring % 2 === 0 ? '1' : '0';
            }
        }
        // At the corners of the ring, three, two, one and none, by which a reader turns the symbol.
        $r = $radius;
        foreach ([[-$r, -$r], [1 - $r, -$r], [-$r, 1 - $r], [$r, -$r], [$r, 1 - $r], [$r, $r - 1]] as [$x, $y]) {
            $rows[$centre + $y][$centre + $x] = '1';
        }
    }

    /**
     * The layers and the codewords of data, on the ring around the finder, clockwise from the top left.
     * @param list<string> $rows
     */
    static private function mode(array &$rows, int $data, Size $size): void
    {
        $message = $size->compact
            ? sprintf('%02b%06b', $size->layers - 1, $data - 1)
            : sprintf('%05b%011b', $size->layers - 1, $data - 1);
        $words = array_map(bindec(...), str_split($message, 4));
        array_push($words, ...Correction::codewords($words, $size->compact ? 5 : 6, 4));
        $bits = vsprintf(str_repeat('%04b', count($words)), $words);

        // A full symbol leaves out the middle of each side, where the reference grid passes.
        $along = $size->compact ? range(-3, 3) : [...range(-5, -1), ...range(1, 5)];
        $centre = intdiv($size->side, 2);
        $radius = self::radius($size);
        foreach (str_split($bits, count($along)) as $side => $part) {
            foreach ($along as $i => $at) {
                [$x, $y] = match ($side) {
                    0 => [$at, -$radius],
                    1 => [$radius, $at],
                    2 => [-$at, $radius],
                    3 => [-$radius, -$at],
                };
                $rows[$centre + $y][$centre + $x] = $part[$i];
            }
        }
    }

    /**
     * From the outside in, each two modules thick: down the left side, along the bottom, up the right side and back
     * along the top, a pair of bits at a time, the outer module first.
     * @param list<string> $rows
     * @param list<int> $codewords
     */
    static private function layers(array &$rows, array $codewords, Size $size): void
    {
        $bits = str_repeat('0', $size->room % $size->bits)
            . vsprintf(str_repeat("%0{$size->bits}b", count($codewords)), $codewords);

        // The lines of modules that the layers use, those of the reference grid left out.
        $centre = intdiv($size->side, 2);
        $lines = [];
        for ($i = 0; $i < $size->side; $i++) {
            if ($size->compact || ($i - $centre) % self::REFERENCE !== 0) {
                $lines[] = $i;
            }
        }

        $at = 0;
        $last = count($lines) - 1;
        for ($outer = 0; $outer < 2 * $size->layers; $outer += 2) {
            // Each side stops two modules before the corner, where the next one begins.
            $end = $last - $outer - 2;
            for ($side = 0; $side < 4; $side++) {
                for ($along = $outer; $along <= $end; $along++) {
                    for ($across = $outer; $across < $outer + 2; $across++) {
                        if ($bits[$at++] === '1') {
                            [$x, $y] = match ($side) {
                                0 => [$across, $along],
                                1 => [$along, $last - $across],
                                2 => [$last - $across, $last - $along],
                                3 => [$last - $along, $across],
                            };
                            $rows[$lines[$y]][$lines[$x]] = '1';
                        }
                    }
                }
            }
        }
    }

    /** From the centre to the ring of the mode message. */
    static private function radius(Size $size): int
    {
        return $size->compact ? 5 : 7;
    }
}
