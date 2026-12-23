<?php

declare(strict_types=1);

namespace Madorin\Barcode\Itf;

use Madorin\Barcode\{Label, Symbol};

/** An ITF-14 symbol: the bars between two bearer bars and, as a label, their digits. A module is half a narrow bar. */
final readonly class Code implements Symbol
{

    /** In modules; the gap is the 1.02 mm of GS1 in narrow bars of 0.495 mm, rounded up. */
    private const int TEXT_GAP = 5;

    private const int TEXT_HEIGHT = 16;

    /** modules, always 241 */
    public int $width;

    /** modules: the bearer bars, the bars and the digits */
    public int $height;

    public int $quietZone;

    /**
     * @param list<string> $rows a string a row, $width characters, '1' a dark module
     * @param list<Label> $labels the digits; empty without text
     */
    private function __construct(
        /** 14, the check digit included */
        public string $digits,
        /** modules, without the bearer bars and the digits */
        public int $barHeight,
        public array $rows,
        public array $labels,
    ) {
        $this->width = strlen($rows[0]);
        $this->height = count($rows);
        $this->quietZone = Spec::QUIET_ZONE;
    }

    /**
     * @param string $data 14 digits, the last one the check digit, which is verified
     * @param bool $addCheckDigit the data comes without the check digit, 13 digits, and it is computed; never for a complete
     *                            EAN-13, which has 13 too and would become another number: that takes a 0 in front
     * @param ?int $barHeight 20–400, in modules, two to a narrow bar, without the bearer bars and the digits; null is 130
     * @param bool $bearerBars false leaves out the bars above and below, which GS1 requires, for a carton that has them printed
     * @param bool $text false leaves the digits out
     * @throws \InvalidArgumentException for data that is not such a number or an option out of range
     */
    static public function encode(string $data, bool $addCheckDigit = false, ?int $barHeight = null, bool $bearerBars = true,
                                  bool $text = true): self
    {
        Spec::check($barHeight);
        $digits = Spec::digits($data, $addCheckDigit);
        $barHeight ??= Spec::BAR_HEIGHT;

        $bars = Spec::bars($digits);
        $width = strlen($bars);
        $bearer = $bearerBars ? array_fill(0, Spec::BEARER_HEIGHT, str_repeat('1', $width)) : [];
        $rows = [...$bearer, ...array_fill(0, $barHeight, $bars), ...$bearer];
        if (!$text) {
            return new self($digits, $barHeight, $rows, []);
        }

        $top = count($rows) + self::TEXT_GAP;
        $rows = array_pad($rows, $top + self::TEXT_HEIGHT, str_repeat('0', $width));

        return new self($digits, $barHeight, $rows, [new Label($digits, 0, $top, $width, self::TEXT_HEIGHT)]);
    }

    public function dark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->width && $y < $this->height && $this->rows[$y][$x] === '1';
    }
}
