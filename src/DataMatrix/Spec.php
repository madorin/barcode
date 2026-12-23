<?php

declare(strict_types=1);

namespace Madorin\Barcode\DataMatrix;

/** @internal */
final class Spec
{

    /** What the standard asks, in modules. */
    public const int QUIET_ZONE = 1;

    /** By shape, in order of capacity: rows, columns, data codewords, EC codewords, blocks, regions down, regions across. */
    public const array SIZES = [
        'square' => [
            [10, 10, 3, 5, 1, 1, 1],
            [12, 12, 5, 7, 1, 1, 1],
            [14, 14, 8, 10, 1, 1, 1],
            [16, 16, 12, 12, 1, 1, 1],
            [18, 18, 18, 14, 1, 1, 1],
            [20, 20, 22, 18, 1, 1, 1],
            [22, 22, 30, 20, 1, 1, 1],
            [24, 24, 36, 24, 1, 1, 1],
            [26, 26, 44, 28, 1, 1, 1],
            [32, 32, 62, 36, 1, 2, 2],
            [36, 36, 86, 42, 1, 2, 2],
            [40, 40, 114, 48, 1, 2, 2],
            [44, 44, 144, 56, 1, 2, 2],
            [48, 48, 174, 68, 1, 2, 2],
            [52, 52, 204, 84, 2, 2, 2],
            [64, 64, 280, 112, 2, 4, 4],
            [72, 72, 368, 144, 4, 4, 4],
            [80, 80, 456, 192, 4, 4, 4],
            [88, 88, 576, 224, 4, 4, 4],
            [96, 96, 696, 272, 4, 4, 4],
            [104, 104, 816, 336, 6, 4, 4],
            [120, 120, 1050, 408, 6, 6, 6],
            [132, 132, 1304, 496, 8, 6, 6],
            [144, 144, 1558, 620, 10, 6, 6],
        ],
        'rectangle' => [
            [8, 18, 5, 7, 1, 1, 1],
            [8, 32, 10, 11, 1, 1, 2],
            [12, 26, 16, 14, 1, 1, 1],
            [12, 36, 22, 18, 1, 1, 2],
            [16, 36, 32, 24, 1, 1, 2],
            [16, 48, 49, 28, 1, 1, 2],
        ],
    ];

    /** @throws \InvalidArgumentException for a size the standard does not have, or options that exclude each other */
    static public function check(?int $rows, ?int $columns, bool $gs1, bool $eci): void
    {
        if (($rows === null) !== ($columns === null)) {
            throw new \InvalidArgumentException('rows and columns must be given together, got only '
                . ($rows === null ? "columns $columns" : "rows $rows"));
        }
        if ($rows !== null && self::find($rows, $columns) === null) {
            $known = array_map(fn (array $size) => "$size[0] × $size[1]", array_merge(...array_values(self::SIZES)));
            throw new \InvalidArgumentException(
                'rows × columns must be one of ' . implode(', ', $known) . ", got $rows × $columns",
            );
        }
        if ($gs1 && $eci) {
            throw new \InvalidArgumentException('gs1 and eci exclude each other: a GS1 symbol has no ECI');
        }
    }

    /**
     * The sizes allowed, the smallest first: the one asked, which must be in the table, or all of the shape.
     * @return non-empty-list<Size>
     */
    static public function sizes(Shape $shape, ?int $rows, ?int $columns): array
    {
        return array_map(
            fn (array $size) => new Size(...$size),
            $rows === null ? self::SIZES[$shape->value] : [self::find($rows, $columns)],
        );
    }

    /** @return ?array{int, int, int, int, int, int, int} */
    static private function find(int $rows, int $columns): ?array
    {
        return array_find(
            array_merge(...array_values(self::SIZES)),
            fn (array $size) => $size[0] === $rows && $size[1] === $columns,
        );
    }
}
