<?php

declare(strict_types=1);

namespace Madorin\Barcode\Pdf417;

use Madorin\Barcode\Symbol;

/** A PDF417 symbol: the grid of dark and light modules, without the quiet zone, each row repeated $rowHeight times. */
final readonly class Code implements Symbol
{

    private const int PAD = 900;

    /** modules: 17 × columns + 69 */
    public int $width;

    /** modules: rowCount × rowHeight */
    public int $height;

    public int $quietZone;

    /** none: the text of a 2D code is not shown */
    public array $labels;

    /**
     * @param list<string> $rows a string a row of modules, $width characters, '1' a dark module
     */
    private function __construct(
        /** 0–8, the one applied */
        public int $level,
        /** 1–30, of data; the start, the stop and the row indicators are not counted */
        public int $columns,
        /** 3–90, the rows of the symbol, not those of modules */
        public int $rowCount,
        /** in modules */
        public int $rowHeight,
        public array $rows,
    ) {
        $this->width = Spec::width($columns);
        $this->height = $rowCount * $rowHeight;
        $this->quietZone = Spec::QUIET_ZONE;
        $this->labels = [];
    }

    /**
     * @param ?int $level 0–8, 2^(level+1) codewords of error correction; null is the level the standard recommends
     *                    for the amount of data
     * @param bool $eci put a UTF-8 ECI before data that has bytes above 127
     * @param ?int $columns 1–30; null picks the shape: about twice as wide as high, or, with $rows, the narrowest
     * @param ?int $rows 3–90, exactly that many; null takes what is needed
     * @param int $rowHeight 3–10, in modules
     * @throws \LengthException when the data does not fit
     * @throws \InvalidArgumentException for no data or an option out of range
     */
    static public function encode(string $data, ?int $level = null, bool $eci = false,
                                  ?int $columns = null, ?int $rows = null, int $rowHeight = 3): self
    {
        Spec::check($level, $columns, $rows, $rowHeight);
        if ($data === '') {
            throw new \InvalidArgumentException('no data: readers do not report an empty symbol');
        }
        if (strlen($data) > Spec::MAX_LENGTH) {
            throw new \LengthException(
                'data too long: ' . strlen($data) . ' bytes, no symbol holds more than ' . Spec::MAX_LENGTH,
            );
        }

        $codewords = Compaction::codewords($data, $eci);
        $count = count($codewords);
        $level ??= Spec::recommendedLevel($count);
        [$columns, $rows] = Spec::shape($count, $level, $columns, $rows, $rowHeight);

        $length = $columns * $rows - Spec::correctionCodewords($level);
        $codewords = array_pad([$length, ...$codewords], $length, self::PAD);
        array_push($codewords, ...Correction::codewords($codewords, $level));

        return new self($level, $columns, $rows, $rowHeight, self::draw($codewords, $level, $columns, $rows, $rowHeight));
    }

    public function dark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->width && $y < $this->height && $this->rows[$y][$x] === '1';
    }

    /**
     * @param list<int> $codewords
     * @return list<string>
     */
    static private function draw(array $codewords, int $level, int $columns, int $rows, int $rowHeight): array
    {
        // What the indicators tell of the symbol, a third in each cluster; the right one is a cluster behind the left.
        $facts = [intdiv($rows - 1, 3), 3 * $level + ($rows - 1) % 3, $columns - 1];
        $out = [];
        foreach (array_chunk($codewords, $columns) as $y => $row) {
            $cluster = $y % 3;
            $patterns = Patterns::CLUSTERS[$cluster];
            $group = 30 * intdiv($y, 3);
            $line = Patterns::START . decbin($patterns[$group + $facts[$cluster]]);
            foreach ($row as $codeword) {
                $line .= decbin($patterns[$codeword]);
            }
            $line .= decbin($patterns[$group + $facts[($cluster + 2) % 3]]) . Patterns::STOP;
            for ($i = 0; $i < $rowHeight; $i++) {
                $out[] = $line;
            }
        }

        return $out;
    }
}
