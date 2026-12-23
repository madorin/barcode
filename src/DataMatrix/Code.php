<?php

declare(strict_types=1);

namespace Madorin\Barcode\DataMatrix;

use Madorin\Barcode\Symbol;

/** A Data Matrix symbol, ECC 200: the matrix of dark and light modules, without the quiet zone. */
final readonly class Code implements Symbol
{

    public int $quietZone;

    /** none: the text of a 2D code is not shown */
    public array $labels;

    /**
     * @param list<string> $rows a string a row, $width characters, '1' a dark module
     */
    private function __construct(
        /** modules: 10–144 */
        public int $width,
        /** modules: 8–144 */
        public int $height,
        public array $rows,
    ) {
        $this->quietZone = Spec::QUIET_ZONE;
        $this->labels = [];
    }

    /**
     * @param Shape $shape the smallest size of it that holds the data is used
     * @param ?int $rows with $columns, exactly that size, of either shape, filled with pads; null picks it
     * @param bool $gs1 make it a GS1 DataMatrix: FNC1 first; the data is the element string without parentheses, with
     *                  "\x1D" after a field of variable length that is not the last, and is not checked
     * @param bool $eci put a UTF-8 ECI before data that has bytes above 127
     * @throws \LengthException when the data does not fit
     * @throws \InvalidArgumentException for no data, a size the standard does not have or both $gs1 and $eci
     */
    static public function encode(string $data, Shape $shape = Shape::Square, ?int $rows = null, ?int $columns = null,
                                  bool $gs1 = false, bool $eci = false): self
    {
        Spec::check($rows, $columns, $gs1, $eci);
        if ($data === '') {
            throw new \InvalidArgumentException('no data: readers do not report an empty symbol');
        }

        [$size, $codewords] = Encodation::fit($data, $gs1, $eci, Spec::sizes($shape, $rows, $columns));
        array_push($codewords, ...Correction::codewords($codewords, $size->correction, $size->blocks));

        return new self($size->columns, $size->rows, self::draw($codewords, $size));
    }

    public function dark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->width && $y < $this->height && $this->rows[$y][$x] === '1';
    }

    /**
     * @param list<int> $codewords
     * @return list<string>
     */
    static private function draw(array $codewords, Size $size): array
    {
        // The last two are the dark and the light module of the corner.
        $bits = vsprintf(str_repeat('%08b', count($codewords)), $codewords) . '10';
        $regionRows = intdiv($size->rows, $size->down) - 2;
        $regionColumns = intdiv($size->columns, $size->across) - 2;
        $top = str_repeat('10', intdiv($size->columns, 2));
        $bottom = str_repeat('1', $size->columns);

        $map = Placement::map($size->down * $regionRows, $size->across * $regionColumns);

        $out = [];
        foreach (array_chunk($map, $regionRows) as $region) {
            $out[] = $top;
            foreach ($region as $y => $row) {
                $line = '';
                foreach ($row as $bit) {
                    $line .= $bits[$bit];
                }
                $right = $y % 2 === 0 ? '1' : '0';
                $out[] = '1' . implode($right . '1', str_split($line, $regionColumns)) . $right;
            }
            $out[] = $bottom;
        }

        return $out;
    }
}
