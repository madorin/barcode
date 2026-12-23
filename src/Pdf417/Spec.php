<?php

declare(strict_types=1);

namespace Madorin\Barcode\Pdf417;

/** @internal */
final class Spec
{

    /** What the standard asks, in modules. */
    public const int QUIET_ZONE = 2;

    /** In bytes: digits, the densest data, at level 0. */
    public const int MAX_LENGTH = 2710;

    /** Error correction included; the length codeword cannot count more. */
    private const int MAX_CODEWORDS = 928;

    private const int MIN_ROWS = 3;

    private const int MAX_ROWS = 90;

    private const int MAX_COLUMNS = 30;

    /** Data codewords => the lowest level recommended for that many at most, Table E.1. */
    private const array RECOMMENDED = [40 => 2, 160 => 3, 320 => 4, 863 => 5];

    /** Height to width, quiet zone included, of the shape looked for. */
    private const float RATIO = 0.5;

    /** @throws \InvalidArgumentException for an option the standard does not have */
    static public function check(?int $level, ?int $columns, ?int $rows, int $rowHeight): void
    {
        if ($level !== null && ($level < 0 || $level > 8)) {
            throw new \InvalidArgumentException("level must be 0–8 or null, got $level");
        }
        if ($columns !== null && ($columns < 1 || $columns > self::MAX_COLUMNS)) {
            throw new \InvalidArgumentException('columns must be 1–' . self::MAX_COLUMNS . " or null, got $columns");
        }
        if ($rows !== null && ($rows < self::MIN_ROWS || $rows > self::MAX_ROWS)) {
            throw new \InvalidArgumentException(
                'rows must be ' . self::MIN_ROWS . '–' . self::MAX_ROWS . " or null, got $rows",
            );
        }
        if ($columns !== null && $rows !== null && $columns * $rows > self::MAX_CODEWORDS) {
            throw new \InvalidArgumentException(
                'columns × rows must be at most ' . self::MAX_CODEWORDS . ", got $columns × $rows",
            );
        }
        if ($rowHeight < 3 || $rowHeight > 10) {
            throw new \InvalidArgumentException("rowHeight must be 3–10, got $rowHeight");
        }
    }

    static public function width(int $columns): int
    {
        return 17 * $columns + 69;
    }

    static public function correctionCodewords(int $level): int
    {
        return 2 << $level;
    }

    /**
     * @param int $count the codewords of the data, without the length and the pads
     * @throws \LengthException when they are more than a symbol at the level recommended holds
     */
    static public function recommendedLevel(int $count): int
    {
        foreach (self::RECOMMENDED as $most => $level) {
            if ($count <= $most) {
                return $level;
            }
        }

        $largest = self::MAX_CODEWORDS - 1 - self::correctionCodewords(0);
        throw new \LengthException("data too long: $count codewords, " . ($count > $largest
            ? "the largest symbol holds $largest, at level 0"
            : "the recommended level $level holds $most; a lower level can be asked for"));
    }

    /**
     * The columns and rows asked; what is null is picked: the shape nearest to RATIO, or, for a number of rows,
     * the fewest columns.
     * @param int $count the codewords of the data, without the length and the pads
     * @return array{int, int} columns and rows
     * @throws \LengthException when the data does not fit
     */
    static public function shape(int $count, int $level, ?int $columns, ?int $rows, int $rowHeight): array
    {
        $extra = 1 + self::correctionCodewords($level);
        $total = $count + $extra;
        $best = null;
        $nearest = INF;
        $holds = 0;
        for ($c = $columns ?? 1, $last = $columns ?? self::MAX_COLUMNS; $c <= $last; $c++) {
            $most = $rows ?? min(self::MAX_ROWS, intdiv(self::MAX_CODEWORDS, $c));
            if ($c * $most > self::MAX_CODEWORDS) {
                break;
            }
            $holds = max($holds, $c * $most);
            if ($c * $most < $total) {
                continue;
            }
            if ($rows !== null) {
                return [$c, $rows];
            }
            $r = max(self::MIN_ROWS, intdiv($total + $c - 1, $c));
            $height = $r * $rowHeight + 2 * self::QUIET_ZONE;
            $distance = abs($height / (self::width($c) + 2 * self::QUIET_ZONE) - self::RATIO);
            if ($distance < $nearest) {
                $nearest = $distance;
                $best = [$c, $r];
            }
        }

        return $best ?? throw new \LengthException(sprintf(
            'data too long: %d codewords, %s at level %d holds %d',
            $count,
            match (true) {
                $columns !== null && $rows !== null => "a symbol of $columns columns and $rows rows",
                $columns !== null                   => "a symbol of $columns columns",
                $rows !== null                      => "a symbol of $rows rows",
                default                             => 'the largest symbol',
            },
            $level,
            max(0, $holds - $extra),
        ));
    }
}
