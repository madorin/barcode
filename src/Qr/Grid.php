<?php

declare(strict_types=1);

namespace Madorin\Barcode\Qr;

/**
 * @internal The matrix while it is built; it lives as long as one Code::of() call.
 * The modules are kept twice, as row strings and as column strings of '0' and '1', so a mask is a XOR of whole strings
 * and the penalty reads columns without transposing.
 */
final class Grid
{

    private const int FORMAT_GENERATOR = 0x537;

    /** XORed over the format information so it is never all light. */
    private const int FORMAT_MASK = 0x5412;

    private const int VERSION_GENERATOR = 0x1F25;

    /** Every mask repeats every 12 modules, across and down. */
    private const int PERIOD = 12;

    private int $size;

    /** @var list<string> */
    private array $rows;

    /** @var list<string> */
    private array $columns;

    /** @var list<string> "\1" where data and masks may write, "\0" on a function module; a string a row */
    private array $freeRows;

    /** @var list<string> the same, a string a column */
    private array $freeColumns;

    /** Draws the function patterns and reserves the format and version areas. */
    public function __construct(private int $version, private Level $level)
    {
        $size = $this->size = Spec::size($version);
        $this->rows = $this->columns = array_fill(0, $size, str_repeat('0', $size));
        $this->freeRows = $this->freeColumns = array_fill(0, $size, str_repeat("\1", $size));

        for ($i = 0; $i < $size; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }

        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;
                    if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) {
                        $d = max(abs($dx), abs($dy));
                        $this->set($x, $y, $d !== 2 && $d !== 4);
                    }
                }
            }
        }

        $centres = Spec::alignment($version);
        $last = count($centres) - 1;
        foreach ($centres as $i => $cx) {
            foreach ($centres as $j => $cy) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }

        $this->drawFormat(0);
        $this->drawVersion();
    }

    /**
     * Lays the codewords in the zigzag, from the bottom right.
     * @param list<int> $codewords
     */
    public function place(array $codewords): void
    {
        $bits = vsprintf(str_repeat('%08b', count($codewords)), $codewords);
        $count = strlen($bits);
        $size = $this->size;
        $free = $this->freeRows;
        $rows = $this->rows;
        $columns = $this->columns;

        $i = 0;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            $upward = (($right + 1) & 2) === 0;
            for ($vert = 0; $vert < $size; $vert++) {
                $y = $upward ? $size - 1 - $vert : $vert;
                for ($x = $right; $x > $right - 2; $x--) {
                    if ($free[$y][$x] === "\1" && $i < $count) {
                        $rows[$y][$x] = $columns[$x][$y] = $bits[$i++];
                    }
                }
            }
        }

        $this->rows = $rows;
        $this->columns = $columns;
    }

    /**
     * Applies the mask asked, or the one with the lowest penalty, and writes the format information.
     * @return int the mask
     */
    public function mask(?int $mask): int
    {
        $patterns = $this->patterns();
        if ($mask === null) {
            $lowest = PHP_INT_MAX;
            for ($m = 0; $m < 8; $m++) {
                $this->apply($patterns[$m]);
                $this->drawFormat($m);
                $penalty = $this->penalty();
                $this->apply($patterns[$m]);
                if ($penalty < $lowest) {
                    $lowest = $penalty;
                    $mask = $m;
                }
            }
        }
        $this->apply($patterns[$mask]);
        $this->drawFormat($mask);

        return $mask;
    }

    /** @return list<string> */
    public function rows(): array
    {
        return $this->rows;
    }

    private function set(int $x, int $y, bool $dark): void
    {
        $this->rows[$y][$x] = $this->columns[$x][$y] = $dark ? '1' : '0';
        $this->freeRows[$y][$x] = $this->freeColumns[$x][$y] = "\0";
    }

    private function drawFormat(int $mask): void
    {
        $data = $this->level->formatBits() << 3 | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * self::FORMAT_GENERATOR);
        }
        $bits = ($data << 10 | $rem) ^ self::FORMAT_MASK;
        $size = $this->size;

        for ($i = 0; $i <= 5; $i++) {
            $this->set(8, $i, ($bits >> $i & 1) === 1);
        }
        $this->set(8, 7, ($bits >> 6 & 1) === 1);
        $this->set(8, 8, ($bits >> 7 & 1) === 1);
        $this->set(7, 8, ($bits >> 8 & 1) === 1);
        for ($i = 9; $i < 15; $i++) {
            $this->set(14 - $i, 8, ($bits >> $i & 1) === 1);
        }

        for ($i = 0; $i < 8; $i++) {
            $this->set($size - 1 - $i, 8, ($bits >> $i & 1) === 1);
        }
        for ($i = 8; $i < 15; $i++) {
            $this->set(8, $size - 15 + $i, ($bits >> $i & 1) === 1);
        }
        $this->set(8, $size - 8, true);
    }

    private function drawVersion(): void
    {
        if ($this->version < 7) {
            return;
        }
        $rem = $this->version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * self::VERSION_GENERATOR);
        }
        $bits = $this->version << 12 | $rem;

        for ($i = 0; $i < 18; $i++) {
            $a = $this->size - 11 + $i % 3;
            $b = intdiv($i, 3);
            $dark = ($bits >> $i & 1) === 1;
            $this->set($a, $b, $dark);
            $this->set($b, $a, $dark);
        }
    }

    /**
     * The eight masks as "\1" where a module flips, a row and a column string for each residue modulo the period.
     * @return list<array{list<string>, list<string>}>
     */
    private function patterns(): array
    {
        $repeat = intdiv($this->size, self::PERIOD) + 1;
        $patterns = [];
        for ($mask = 0; $mask < 8; $mask++) {
            $tile = [];
            for ($y = 0; $y < self::PERIOD; $y++) {
                for ($x = 0; $x < self::PERIOD; $x++) {
                    $tile[$y][$x] = match ($mask) {
                        0 => ($x + $y) % 2 === 0,
                        1 => $y % 2 === 0,
                        2 => $x % 3 === 0,
                        3 => ($x + $y) % 3 === 0,
                        4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                        5 => $x * $y % 2 + $x * $y % 3 === 0,
                        6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
                        7 => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                    } ? "\1" : "\0";
                }
            }
            $rows = $columns = [];
            for ($i = 0; $i < self::PERIOD; $i++) {
                $rows[] = substr(str_repeat(implode($tile[$i]), $repeat), 0, $this->size);
                $columns[] = substr(str_repeat(implode(array_column($tile, $i)), $repeat), 0, $this->size);
            }
            $patterns[] = [$rows, $columns];
        }

        return $patterns;
    }

    /**
     * XOR, so applying a mask twice undoes it.
     * @param array{list<string>, list<string>} $pattern
     */
    private function apply(array $pattern): void
    {
        [$flipRows, $flipColumns] = $pattern;
        $free = $this->freeRows;
        $freeColumns = $this->freeColumns;
        $rows = $this->rows;
        $columns = $this->columns;
        for ($i = 0, $size = $this->size; $i < $size; $i++) {
            $rows[$i] ^= $flipRows[$i % self::PERIOD] & $free[$i];
            $columns[$i] ^= $flipColumns[$i % self::PERIOD] & $freeColumns[$i];
        }
        $this->rows = $rows;
        $this->columns = $columns;
    }

    /** The four rules as bacon/bacon-qr-code reads them, after ZXing, so the mask chosen is the same as there. */
    private function penalty(): int
    {
        $rows = $this->rows;
        $penalty = 0;
        foreach ([...$rows, ...$this->columns] as $line) {
            $runs = preg_match_all('/0{5,}|1{5,}/', $line, $found);
            $penalty += strlen(implode($found[0])) - 2 * $runs;
            $penalty += 40 * preg_match_all('/(?<=0000)(?=1011101)|(?=10111010000)/', $line);
        }

        for ($y = 1, $size = $this->size; $y < $size; $y++) {
            $dark = $rows[$y - 1] & $rows[$y];
            $light = $rows[$y - 1] | $rows[$y];
            $penalty += 3 * substr_count(substr($dark, 0, -1) & substr($dark, 1), '1');
            $penalty += 3 * substr_count(substr($light, 0, -1) | substr($light, 1), '0');
        }

        $dark = substr_count(implode($rows), '1');

        return $penalty + (int) floor(abs($dark / ($this->size * $this->size) - 0.5) * 20) * 10;
    }
}
