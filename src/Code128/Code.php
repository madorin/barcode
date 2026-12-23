<?php

declare(strict_types=1);

namespace Madorin\Barcode\Code128;

use Madorin\Barcode\{Label, Symbol};

/** A Code 128 or GS1-128 symbol: the bars and, as a label, the text under them. */
final readonly class Code implements Symbol
{

    /** In modules: the light row between the bars and the text, the text, the room for its tails and the most a character takes. */
    private const int TEXT_GAP = 1;

    private const int TEXT_HEIGHT = 8;

    private const int TEXT_TAIL = 2;

    private const int TEXT_WIDTH = 7;

    /** modules: 11 a symbol character and 35 for the start, the check character and the stop, 11 more for a GS1-128 */
    public int $width;

    /** modules: the bars and the text */
    public int $height;

    public int $quietZone;

    /**
     * @param list<string> $rows a string a row, $width characters, '1' a dark module
     * @param list<Label> $labels the text; empty without it
     */
    private function __construct(
        /**
         * what is shown, there also when it is not drawn: the data, with a space for a control character, or the GS1 fields
         * with the identifiers in parentheses
         */
        public string $text,
        /** modules, without the text */
        public int $barHeight,
        public array $rows,
        public array $labels,
    ) {
        $this->width = strlen($rows[0]);
        $this->height = count($rows);
        $this->quietZone = Spec::QUIET_ZONE;
    }

    /**
     * @param string $data ASCII, control characters included, at most 80 characters, or 48 with $gs1
     * @param bool $gs1 make it a GS1-128: FNC1 first; the data is the element string without parentheses, with "\x1D" after a
     *                  field of variable length that is not the last; a separator that is missing cannot be found
     * @param ?int $barHeight 10–200, in modules, without the text; null is 50, or 65 with $gs1
     * @param bool $text false leaves the text out
     * @throws \LengthException when the data is too long
     * @throws \InvalidArgumentException for no data, a byte above 127, GS1 fields that cannot be told apart or an option out of range
     */
    static public function encode(string $data, bool $gs1 = false, ?int $barHeight = null, bool $text = true): self
    {
        Spec::check($barHeight);
        if ($data === '') {
            throw new \InvalidArgumentException('no data');
        }
        if (preg_match('/[\x80-\xFF]/', $data) === 1) {
            throw new \InvalidArgumentException('Code 128 is written only from ASCII; for other characters take a 2D code');
        }
        $most = $gs1 ? Spec::GS1_MAX_LENGTH : Spec::MAX_LENGTH;
        if (strlen($data) > $most) {
            $name = $gs1 ? 'GS1-128' : 'Code 128';
            throw new \LengthException('data too long: ' . strlen($data) . " characters, a $name holds $most");
        }
        $shown = $gs1 ? ElementString::text($data) : preg_replace('/[\x00-\x1F\x7F]/', ' ', $data);
        $barHeight ??= $gs1 ? Spec::GS1_BAR_HEIGHT : Spec::BAR_HEIGHT;

        $bars = Spec::bars(Encodation::values($data, $gs1));
        $rows = array_fill(0, $barHeight, $bars);
        if (!$text) {
            return new self($shown, $barHeight, $rows, []);
        }

        $width = strlen($bars);
        $taken = min($width, self::TEXT_WIDTH * strlen($shown));
        $top = $barHeight + self::TEXT_GAP;
        $rows = array_pad($rows, $top + self::TEXT_HEIGHT + self::TEXT_TAIL, str_repeat('0', $width));

        return new self($shown, $barHeight, $rows, [new Label($shown, intdiv($width - $taken, 2), $top, $taken, self::TEXT_HEIGHT)]);
    }

    public function dark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->width && $y < $this->height && $this->rows[$y][$x] === '1';
    }
}
