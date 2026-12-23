<?php

declare(strict_types=1);

namespace Madorin\Barcode\Code39;

use Madorin\Barcode\{Label, Symbol};

/** A Code 39 symbol: the bars and, as a label, the text under them, without the asterisks of the start and the stop. */
final readonly class Code implements Symbol
{

    /** In modules: the light row between the bars and the text, the text and a character of it. */
    private const int TEXT_GAP = 1;

    private const int TEXT_HEIGHT = 8;

    private const int TEXT_WIDTH = 7;

    /** modules: 16 a character, the start and the stop included, less the last gap */
    public int $width;

    /** modules: the bars and the text */
    public int $height;

    public int $quietZone;

    /**
     * @param list<string> $rows a string a row, $width characters, '1' a dark module
     * @param list<Label> $labels the text; empty without it
     */
    private function __construct(
        /** what the bars say, the check character included, there also when it is not drawn */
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
     * @param string $data 0–9, A–Z, the space and - . $ / + %, at most 80; a reader set up for Full ASCII, as ZXing is, takes
     *                     $ / + % and the letter after it for another character
     * @param bool $addCheckCharacter add the one of modulo 43, to the bars and to the text; a reader reports it as data unless
     *                                it is set up to check it. Data that has one already is not verified, as nothing tells it
     * @param ?int $barHeight 10–200, in modules, without the text; null is 50
     * @param bool $text false leaves the text out
     * @throws \LengthException when the data is too long
     * @throws \InvalidArgumentException for no data, another character or an option out of range
     */
    static public function encode(string $data, bool $addCheckCharacter = false, ?int $barHeight = null, bool $text = true): self
    {
        Spec::check($barHeight);
        if (preg_match('/^[0-9A-Z. $\/+%-]+$/D', $data) !== 1) {
            throw new \InvalidArgumentException('Code 39 has only 0–9, A–Z, the space and - . $ / + %' . match (true) {
                $data === ''                       => ', got no data',
                preg_match('/[a-z]/', $data) === 1 => ', no small letters: write them as capitals or take Code 128',
                default                            => '',
            });
        }
        if (strlen($data) > Spec::MAX_LENGTH) {
            throw new \LengthException('data too long: ' . strlen($data) . ' characters, a Code 39 holds ' . Spec::MAX_LENGTH);
        }
        $shown = $data . ($addCheckCharacter ? Spec::checkCharacter($data) : '');
        $barHeight ??= Spec::BAR_HEIGHT;

        $bars = Spec::bars($shown);
        $rows = array_fill(0, $barHeight, $bars);
        if (!$text) {
            return new self($shown, $barHeight, $rows, []);
        }

        $width = strlen($bars);
        $taken = self::TEXT_WIDTH * strlen($shown);
        $top = $barHeight + self::TEXT_GAP;
        $rows = array_pad($rows, $top + self::TEXT_HEIGHT, str_repeat('0', $width));

        return new self($shown, $barHeight, $rows, [new Label($shown, intdiv($width - $taken, 2), $top, $taken, self::TEXT_HEIGHT)]);
    }

    public function dark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->width && $y < $this->height && $this->rows[$y][$x] === '1';
    }
}
