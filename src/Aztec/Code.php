<?php

declare(strict_types=1);

namespace Madorin\Barcode\Aztec;

use Madorin\Barcode\Symbol;

/** An Aztec Code symbol: the matrix of dark and light modules; it needs no quiet zone. */
final readonly class Code implements Symbol
{

    public int $quietZone;

    /** none: the text of a 2D code is not shown */
    public array $labels;

    /**
     * @param list<string> $rows a string a row, $width characters, '1' a dark module
     */
    private function __construct(
        /** modules: 15–151 */
        public int $width,
        /** modules, the same as $width */
        public int $height,
        /** 5–95, the one asked; what the data leaves free is error correction too, so the real one is usually higher */
        public int $level,
        public bool $compact,
        /** 1–4 when compact, else 1–32 */
        public int $layers,
        public array $rows,
    ) {
        $this->quietZone = Spec::QUIET_ZONE;
        $this->labels = [];
    }

    /**
     * @param int $level 5–95, the least error correction, in percent of the symbol
     * @param bool $eci put a UTF-8 ECI before data that has bytes above 127
     * @param ?bool $compact the format, compact or full; null takes the smaller one
     * @param ?int $layers 1–32, 1–4 when compact, exactly that many; null takes what is needed
     * @throws \LengthException when the data does not fit
     * @throws \InvalidArgumentException for no data or an option out of range
     */
    static public function encode(string $data, int $level = 23, bool $eci = false,
                                  ?bool $compact = null, ?int $layers = null): self
    {
        Spec::check($level, $compact, $layers);
        if ($data === '') {
            throw new \InvalidArgumentException('no data: readers do not report an empty symbol');
        }

        [$size, $codewords] = Encodation::fit($data, $eci, $level, Spec::sizes($compact, $layers));
        $count = count($codewords);
        array_push($codewords, ...Correction::codewords($codewords, $size->total - $count, $size->bits));

        return new self($size->side, $size->side, $level, $size->compact, $size->layers, Grid::rows($codewords, $count, $size));
    }

    public function dark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->width && $y < $this->height && $this->rows[$y][$x] === '1';
    }
}
