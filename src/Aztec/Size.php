<?php

declare(strict_types=1);

namespace Madorin\Barcode\Aztec;

/** @internal One of the 36 sizes; all its numbers follow from the format and the layers. */
final readonly class Size
{

    /** Modules between two lines of the reference grid, neither counted. */
    private const int GRID = 15;

    /** What the mode message of a compact symbol can count. */
    private const int MOST_COMPACT = 64;

    /** in modules */
    public int $side;

    /** of a codeword */
    public int $bits;

    /** in the layers, those that make no whole codeword included */
    public int $room;

    /** codewords, error correction included */
    public int $total;

    /** @param int $layers 1–4 when compact, 1–32 when full */
    public function __construct(public bool $compact, public int $layers)
    {
        $half = 7 + 2 * $layers;
        $this->side = $compact ? 11 + 4 * $layers : 2 * $half + 1 + 2 * intdiv($half - 1, self::GRID);
        $this->bits = match (true) {
            $layers <= 2  => 6,
            $layers <= 8  => 8,
            $layers <= 22 => 10,
            default       => 12,
        };
        $this->room = (($compact ? 88 : 112) + 16 * $layers) * $layers;
        $this->total = intdiv($this->room, $this->bits);
    }

    /** The most codewords of data that leave $level percent of the symbol, and three more, to error correction. */
    public function data(int $level): int
    {
        $most = max(0, $this->total - 3 - intdiv($this->total * $level + 99, 100));

        return $this->compact ? min(self::MOST_COMPACT, $most) : $most;
    }
}
