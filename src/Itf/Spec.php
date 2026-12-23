<?php

declare(strict_types=1);

namespace Madorin\Barcode\Itf;

use Madorin\Barcode\CheckDigit;

/**
 * @internal The rules and the table of the standard. A module is half a narrow bar: the ratio of wide to narrow that GS1
 * targets, 2.5, is then 5 modules to 2.
 */
final class Spec
{

    /** Ten narrow bars. */
    public const int QUIET_ZONE = 10 * self::NARROW;

    /** 31.75 mm in narrow bars of 0.495 mm, rounded up. */
    public const int BAR_HEIGHT = 65 * self::NARROW;

    /** The least that GS1 allows, two narrow bars. */
    public const int BEARER_HEIGHT = 2 * self::NARROW;

    private const int NARROW = 2;

    private const int WIDE = 5;

    private const int MIN_BAR_HEIGHT = 20;

    private const int MAX_BAR_HEIGHT = 400;

    private const int DIGITS = 14;

    /** By the digit, 1 a wide element. */
    private const array PATTERNS = ['00110', '10001', '01001', '11000', '00101', '10100', '01100', '00011', '10010', '01010'];

    private const string START = '0000';

    private const string STOP = '100';

    /** @throws \InvalidArgumentException for an option out of range */
    static public function check(?int $barHeight): void
    {
        if ($barHeight !== null && ($barHeight < self::MIN_BAR_HEIGHT || $barHeight > self::MAX_BAR_HEIGHT)) {
            throw new \InvalidArgumentException(
                'barHeight must be ' . self::MIN_BAR_HEIGHT . '–' . self::MAX_BAR_HEIGHT . " or null, got $barHeight",
            );
        }
    }

    /**
     * @return string the 14 digits of the symbol
     * @throws \InvalidArgumentException when the data is not a whole number, or one without its check digit if it is to be added
     */
    static public function digits(string $data, bool $addCheckDigit): string
    {
        if (preg_match('/^[0-9]+$/D', $data) !== 1) {
            throw new \InvalidArgumentException('an ITF-14 has only digits, without spaces' . ($data === '' ? ', got no data' : ''));
        }
        $count = strlen($data);
        if ($addCheckDigit) {
            if ($count !== self::DIGITS - 1) {
                throw new \InvalidArgumentException("addCheckDigit takes the 13 digits before the check digit, got $count");
            }

            return $data . CheckDigit::of($data);
        }
        if ($count !== self::DIGITS) {
            throw new \InvalidArgumentException("an ITF-14 has 14 digits, got $count" . match ($count) {
                13      => ': put a 0 in front of an EAN-13, or ask for addCheckDigit if the last digit is missing',
                12, 8   => ': put zeros in front of a shorter GTIN',
                default => '',
            });
        }
        $expected = CheckDigit::of(substr($data, 0, -1));
        if ($data[-1] !== $expected) {
            throw new \InvalidArgumentException(
                "wrong check digit in $data: $data[-1], expected $expected; another digit may be the wrong one",
            );
        }

        return $data;
    }

    /**
     * @param string $digits an even count
     * @return string a row of modules, '1' a dark one
     */
    static public function bars(string $digits): string
    {
        // A bar, then a space: the first digit of a pair is in the bars, the second in the spaces.
        $elements = self::START;
        foreach (str_split($digits, 2) as $pair) {
            for ($i = 0; $i < 5; $i++) {
                $elements .= self::PATTERNS[$pair[0]][$i] . self::PATTERNS[$pair[1]][$i];
            }
        }
        $bars = '';
        foreach (str_split($elements . self::STOP) as $i => $wide) {
            $bars .= str_repeat($i % 2 === 0 ? '1' : '0', $wide === '1' ? self::WIDE : self::NARROW);
        }

        return $bars;
    }
}
