<?php

declare(strict_types=1);

namespace Madorin\Barcode\DataMatrix;

/** @internal Which bit of the codewords each module shows, as Annex F lays them; without the finders. */
final class Placement
{

    /** The bits of a codeword, the most significant first, as rows and columns from the module of the last one. */
    private const array CHARACTER = [[-2, -2], [-2, -1], [-1, -2], [-1, -1], [-1, 0], [0, -2], [0, -1], [0, 0]];

    /** The codewords split between corners; a negative row or column counts from the end. */
    private const array CORNERS = [
        1 => [[-1, 0], [-1, 1], [-1, 2], [0, -2], [0, -1], [1, -1], [2, -1], [3, -1]],
        2 => [[-3, 0], [-2, 0], [-1, 0], [0, -4], [0, -3], [0, -2], [0, -1], [1, -1]],
        3 => [[-3, 0], [-2, 0], [-1, 0], [0, -2], [0, -1], [1, -1], [2, -1], [3, -1]],
        4 => [[-1, 0], [-1, -1], [0, -3], [0, -2], [0, -1], [1, -3], [1, -2], [1, -1]],
    ];

    /** @var array<string, list<list<int>>> */
    static private array $maps = [];

    /**
     * @param int $rows of modules, those of the finders left out
     * @return list<list<int>> a list a row, for each module the index of its bit; the two indexes after the last bit
     *                         stand for a dark and a light module, which fill the corner the codewords do not reach
     */
    static public function map(int $rows, int $columns): array
    {
        return self::$maps["$rows $columns"] ??= self::walk($rows, $columns);
    }

    /** @return list<list<int>> */
    static private function walk(int $rows, int $columns): array
    {
        $map = array_fill(0, $rows, array_fill(0, $columns, null));
        $bit = 0;
        $row = 4;
        $column = 0;
        $step = -2;   // up and to the right, then down and to the left
        while ($row < $rows || $column < $columns) {
            $corner = $step < 0 ? self::corner($row, $column, $rows, $columns) : null;
            foreach ($corner === null ? [] : self::CORNERS[$corner] as [$r, $c]) {
                $map[$r < 0 ? $r + $rows : $r][$c < 0 ? $c + $columns : $c] = $bit++;
            }
            do {
                if ($row >= 0 && $row < $rows && $column >= 0 && $column < $columns && $map[$row][$column] === null) {
                    foreach (self::CHARACTER as [$dr, $dc]) {
                        [$r, $c] = self::wrap($row + $dr, $column + $dc, $rows, $columns);
                        $map[$r][$c] = $bit++;
                    }
                }
                $row += $step;
                $column -= $step;
            } while ($step < 0 ? $row >= 0 && $column < $columns : $row < $rows && $column >= 0);
            $row += $step < 0 ? 1 : 3;
            $column += $step < 0 ? 3 : 1;
            $step = -$step;
        }

        if ($map[$rows - 1][$columns - 1] === null) {
            $map[$rows - 1][$columns - 1] = $map[$rows - 2][$columns - 2] = $bit;
            $map[$rows - 1][$columns - 2] = $map[$rows - 2][$columns - 1] = $bit + 1;
        }

        return $map;
    }

    /** The corner codeword that comes before the diagonal starting there. */
    static private function corner(int $row, int $column, int $rows, int $columns): ?int
    {
        return match (true) {
            $row === $rows && $column === 0                                => 1,
            $row === $rows - 2 && $column === 0 && $columns % 4 !== 0      => 2,
            $row === $rows - 2 && $column === 0 && $columns % 8 === 4      => 3,
            $row === $rows + 4 && $column === 2 && $columns % 8 === 0      => 4,
            default                                                        => null,
        };
    }

    /**
     * What passes the top comes back at the bottom, and what passes the left at the right, a little shifted.
     * @return array{int, int}
     */
    static private function wrap(int $row, int $column, int $rows, int $columns): array
    {
        if ($row < 0) {
            $row += $rows;
            $column += 4 - ($rows + 4) % 8;
        }
        if ($column < 0) {
            $column += $columns;
            $row += 4 - ($columns + 4) % 8;
        }

        return [$row, $column];
    }
}
