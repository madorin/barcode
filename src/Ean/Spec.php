<?php

declare(strict_types=1);

namespace Madorin\Barcode\Ean;

/** @internal The rules and the tables of the standard; it covers EAN-13, UPC-A and EAN-8. */
final class Spec
{

    /** By the count of digits: modules, on the wider side; EAN-13 asks 11 on the left and 7 on the right. */
    public const array QUIET_ZONES = [13 => 11, 12 => 9, 8 => 7];

    /** By the count of digits: 22.85, 22.85 and 18.23 mm in modules of 0.33 mm, rounded up. */
    public const array BAR_HEIGHTS = [13 => 70, 12 => 70, 8 => 56];

    /** The modules that the guard bars go below the others. */
    public const int GUARD_DROP = 5;

    public const string SIDE_GUARD = '101';

    public const string CENTRE_GUARD = '01010';

    /** The modules of a digit. */
    public const int DIGIT_WIDTH = 7;

    /** Number set A; the other two follow from it. */
    private const array PATTERNS = [
        '0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011',
    ];

    /** The number sets of the six digits on the left of an EAN-13, by the digit in front of them. */
    private const array PARITIES = [
        'AAAAAA', 'AABABB', 'AABBAB', 'AABBBA', 'ABAABB', 'ABBAAB', 'ABBBAA', 'ABABAB', 'ABABBA', 'ABBABA',
    ];

    private const int MIN_BAR_HEIGHT = 10;

    private const int MAX_BAR_HEIGHT = 200;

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
     * @return string the 13, 12 or 8 digits of the symbol
     * @throws \InvalidArgumentException when the data is not a whole number, or one without its check digit if it is to be added
     */
    static public function digits(string $data, bool $addCheckDigit): string
    {
        if (preg_match('/^[0-9]+$/D', $data) !== 1) {
            throw new \InvalidArgumentException('an EAN has only digits, without spaces or hyphens' . ($data === '' ? ', got no data' : ''));
        }
        $count = strlen($data);
        if ($addCheckDigit) {
            if (!isset(self::BAR_HEIGHTS[$count + 1])) {
                throw new \InvalidArgumentException(
                    "addCheckDigit takes the 12 digits of an EAN-13, the 11 of a UPC-A or the 7 of an EAN-8, got $count",
                );
            }

            return $data . self::checkDigit($data);
        }
        if (!isset(self::BAR_HEIGHTS[$count])) {
            throw new \InvalidArgumentException("an EAN has 13 or 8 digits and a UPC-A 12, got $count" . match ($count) {
                11 => ': ask for addCheckDigit if the last one is missing, or put back a leading 0 that was lost',
                7 => ': ask for addCheckDigit if the last one is missing',
                default => '',
            });
        }
        $expected = self::checkDigit(substr($data, 0, -1));
        if ($data[-1] !== $expected) {
            throw new \InvalidArgumentException(
                "wrong check digit in $data: $data[-1], expected $expected; another digit may be the wrong one"
                . ($count === 12 ? '; if it is an EAN-13 without its check digit, ask for addCheckDigit' : ''),
            );
        }

        return $data;
    }

    /** @param string $digits those before it */
    static public function checkDigit(string $digits): string
    {
        $sum = 0;
        foreach (str_split(strrev($digits)) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 3 : 1);
        }

        return (string) ((10 - $sum % 10) % 10);
    }

    /**
     * @param string $digits all 13, 12 or 8
     * @return array{string, string, string} the digit told by the parity, '' but for an EAN-13, and those in the bars: the left and the right half
     */
    static public function parts(string $digits): array
    {
        $half = intdiv(strlen($digits), 2);

        return [substr($digits, 0, -2 * $half), substr($digits, -2 * $half, $half), substr($digits, -$half)];
    }

    /** @param string $first the digit told by the parity, '' but for an EAN-13 */
    static public function left(string $first, string $half): string
    {
        // The parity of 0 is all A, as on a UPC-A and an EAN-8.
        $sets = self::PARITIES[(int) $first];
        $bars = '';
        foreach (str_split($half) as $i => $digit) {
            $bars .= $sets[$i] === 'A' ? self::PATTERNS[$digit] : strrev(self::right($digit));
        }

        return $bars;
    }

    /** Number set C: A with the light and the dark swapped. */
    static public function right(string $half): string
    {
        $bars = '';
        foreach (str_split($half) as $digit) {
            $bars .= strtr(self::PATTERNS[$digit], '01', '10');
        }

        return $bars;
    }
}
