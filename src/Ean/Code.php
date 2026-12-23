<?php

declare(strict_types=1);

namespace Madorin\Barcode\Ean;

use Madorin\Barcode\{Label, Symbol};

/** An EAN-13, UPC-A or EAN-8 symbol: the bars, with the guards longer than the others, and their digits as labels. */
final readonly class Code implements Symbol
{

    /** In modules: the light row between the bars and the digits, and the digits. */
    private const int TEXT_GAP = 1;

    private const int TEXT_HEIGHT = 8;

    /** How far to the left of the bars the first digit of an EAN-13 begins. */
    private const int FIRST_DIGIT = 9;

    /** The first and the last digit of a UPC-A, and how far from the bars they are. */
    private const int SMALL_WIDTH = 4;

    private const int SMALL_HEIGHT = 5;

    private const int SMALL_GAP = 5;

    /** modules: 95 for an EAN-13 or a UPC-A, 67 for an EAN-8 */
    public int $width;

    /** modules: the bars, the drop of the guards and the digits */
    public int $height;

    public int $quietZone;

    /**
     * @param list<string> $rows a string a row, $width characters, '1' a dark module
     * @param list<Label> $labels the digits; empty without text
     */
    private function __construct(
        /** 13, 12 or 8, the check digit included */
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
     * @param string $data 13 digits for an EAN-13, 12 for a UPC-A or 8 for an EAN-8, the last one the check digit, which is verified
     * @param bool $addCheckDigit the data comes without the check digit, 12, 11 or 7 digits, and it is computed; never for a
     *                            complete UPC-A, whose 12 digits would become another number, an EAN-13; without it
     *                            the 12 of an EAN-13 pass for a UPC-A when the last one happens to fit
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
        $bars = Spec::SIDE_GUARD . Spec::left($first, $left) . Spec::CENTRE_GUARD . Spec::right($right) . Spec::SIDE_GUARD;
        // The digits at the ends of a UPC-A are beside the bars, and their own bars are as long as the guards.
        $beside = strlen($digits) === 12 ? 1 : 0;
        $edge = strlen(Spec::SIDE_GUARD) + $beside * Spec::DIGIT_WIDTH;
        $under = (strlen($left) - $beside) * Spec::DIGIT_WIDTH;
        $light = str_repeat('0', $under);
        $guards = substr($bars, 0, $edge) . $light . Spec::CENTRE_GUARD . $light . substr($bars, -$edge);
        $rows = [...array_fill(0, $barHeight, $bars), ...array_fill(0, Spec::GUARD_DROP, $guards)];
        if (!$text) {
            return new self($digits, $barHeight, $rows, []);
        }

        $height = $barHeight + self::TEXT_GAP + self::TEXT_HEIGHT;
        $rows = array_pad($rows, $height, str_repeat('0', strlen($bars)));

        return new self($digits, $barHeight, $rows, self::labels($first, $left, $right, $beside, strlen($bars), $height));
    }

    /**
     * @param int $beside how many digits of each half are beside the bars
     * @param int $bottom where the digits end
     * @return list<Label> from left to right
     */
    static private function labels(string $first, string $left, string $right, int $beside, int $width, int $bottom): array
    {
        $count = strlen($left) - $beside;
        $under = $count * Spec::DIGIT_WIDTH;
        $edge = strlen(Spec::SIDE_GUARD) + $beside * Spec::DIGIT_WIDTH;
        $full = fn (string $text, int $x, int $width) => new Label($text, $x, $bottom - self::TEXT_HEIGHT, $width, self::TEXT_HEIGHT);
        $small = fn (string $text, int $x) => new Label($text, $x, $bottom - self::SMALL_HEIGHT, self::SMALL_WIDTH, self::SMALL_HEIGHT);

        return [
            ...($first !== '' ? [$full($first, -self::FIRST_DIGIT, Spec::DIGIT_WIDTH)] : []),
            ...($beside === 1 ? [$small($left[0], -self::SMALL_GAP - self::SMALL_WIDTH)] : []),
            $full(substr($left, $beside), $edge, $under),
            $full(substr($right, 0, $count), $edge + $under + strlen(Spec::CENTRE_GUARD), $under),
            ...($beside === 1 ? [$small($right[-1], $width + self::SMALL_GAP)] : []),
        ];
    }

    public function dark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->width && $y < $this->height && $this->rows[$y][$x] === '1';
    }
}
