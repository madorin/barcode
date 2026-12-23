<?php

declare(strict_types=1);

namespace Madorin\Barcode\Ean;

use Madorin\Barcode\{Label, Symbol};

/** An EAN-13 or EAN-8 symbol: the bars, with the guards longer than the others, and the digits under them as labels. */
final readonly class Code implements Symbol
{

    /** In modules: the light row between the bars and the digits, and the digits. */
    private const int TEXT_GAP = 1;

    private const int TEXT_HEIGHT = 8;

    /** How far to the left of the bars the first digit of an EAN-13 begins. */
    private const int FIRST_DIGIT = 9;

    /** modules: 95 for an EAN-13, 67 for an EAN-8 */
    public int $width;

    /** modules: the bars, the drop of the guards and the digits */
    public int $height;

    public int $quietZone;

    /**
     * @param list<string> $rows a string a row, $width characters, '1' a dark module
     * @param list<Label> $labels the digits; empty without text
     */
    private function __construct(
        /** 13 or 8, the check digit included */
        public string $digits,
        /** modules, without the drop of the guards and the digits */
        public int $barHeight,
        public array $rows,
        public array $labels,
    ) {
        $this->width = strlen($rows[0]);
        $this->height = count($rows);
        $this->quietZone = Spec::QUIET_ZONES[strlen($digits)];
    }

    /**
     * @param string $data 13 digits for an EAN-13 or 8 for an EAN-8, the last one the check digit, which is verified
     * @param bool $addCheckDigit the data comes without the check digit, 12 or 7 digits, and it is computed; never for a
     *                            UPC-A, whose 12 digits have one: put a 0 in front of it instead
     * @param ?int $barHeight 10–200, in modules, without the drop of the guards and the digits; null is the nominal height
     * @param bool $text false leaves out the digits, which GS1 requires, for a caller that sets them itself
     * @throws \InvalidArgumentException for data that is not such a number or an option out of range
     */
    static public function encode(string $data, bool $addCheckDigit = false, ?int $barHeight = null, bool $text = true): self
    {
        Spec::check($barHeight);
        $digits = Spec::digits($data, $addCheckDigit);
        $barHeight ??= Spec::BAR_HEIGHTS[strlen($digits)];

        [$first, $left, $right] = Spec::parts($digits);
        $half = strlen($left) * Spec::DIGIT_WIDTH;
        $light = str_repeat('0', $half);
        $bars = Spec::SIDE_GUARD . Spec::left($first, $left) . Spec::CENTRE_GUARD . Spec::right($right) . Spec::SIDE_GUARD;
        $guards = Spec::SIDE_GUARD . $light . Spec::CENTRE_GUARD . $light . Spec::SIDE_GUARD;
        $rows = [...array_fill(0, $barHeight, $bars), ...array_fill(0, Spec::GUARD_DROP, $guards)];
        if (!$text) {
            return new self($digits, $barHeight, $rows, []);
        }

        $y = $barHeight + self::TEXT_GAP;
        $x = strlen(Spec::SIDE_GUARD);
        $labels = [
            new Label($left, $x, $y, $half, self::TEXT_HEIGHT),
            new Label($right, $x + $half + strlen(Spec::CENTRE_GUARD), $y, $half, self::TEXT_HEIGHT),
        ];
        if ($first !== '') {
            array_unshift($labels, new Label($first, -self::FIRST_DIGIT, $y, Spec::DIGIT_WIDTH, self::TEXT_HEIGHT));
        }

        return new self($digits, $barHeight, array_pad($rows, $y + self::TEXT_HEIGHT, str_repeat('0', strlen($bars))), $labels);
    }

    public function dark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->width && $y < $this->height && $this->rows[$y][$x] === '1';
    }
}
