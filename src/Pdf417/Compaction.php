<?php

declare(strict_types=1);

namespace Madorin\Barcode\Pdf417;

/** @internal Data as codewords, without the length, the pads and the error correction. */
final class Compaction
{

    private const int TEXT_LATCH = 900;

    private const int BYTE_LATCH = 901;

    private const int NUMERIC_LATCH = 902;

    private const int BYTE_SHIFT = 913;

    /** Instead of BYTE_LATCH for a multiple of six bytes. */
    private const int BYTE_LATCH_SIXES = 924;

    /** The ECI codeword and the assignment of UTF-8. */
    private const array UTF8 = [927, 26];

    /** What a numeric group holds, 15 codewords. */
    private const int DIGITS = 44;

    /**
     * @param bool $eci put a UTF-8 ECI before data that has bytes above 127
     * @return list<int>
     */
    static public function codewords(string $data, bool $eci): array
    {
        $codewords = self::mixed($data);
        // In random bytes there are short runs of text by chance, which cost more in latches than they save.
        $length = strlen($data);
        if (1 + intdiv($length, 6) * 5 + $length % 6 < count($codewords)) {
            $codewords = self::bytes($data);
        }

        return $eci && preg_match('/[\x80-\xFF]/', $data) ? [...self::UTF8, ...$codewords] : $codewords;
    }

    /**
     * The modes as Annex N picks them: 13 digits or more, 5 characters of text or more, the rest bytes; but fewer
     * characters with no byte next to them are text too, which is never longer.
     * @return list<int>
     */
    static private function mixed(string $data): array
    {
        $out = [];
        $inText = true;
        $submode = Text::ALPHA;
        $flags = PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY;
        foreach (preg_split('/([0-9]{13,})/', $data, -1, $flags) as $part) {
            if (preg_match('/^[0-9]{13}/', $part)) {
                array_push($out, self::NUMERIC_LATCH, ...self::digits($part));
                $inText = false;
                continue;
            }
            foreach (preg_split('/([\t\n\r -~]{5,})/', $part, -1, $flags) as $run) {
                if (preg_match('/^[\t\n\r -~]+$/D', $run)) {
                    if (!$inText) {
                        $out[] = self::TEXT_LATCH;
                        $inText = true;
                        $submode = Text::ALPHA;
                    }
                    [$codewords, $submode] = Text::codewords($run, $submode);
                    array_push($out, ...$codewords);
                } elseif ($inText && strlen($run) === 1) {
                    array_push($out, self::BYTE_SHIFT, ord($run));
                } else {
                    array_push($out, ...self::bytes($run));
                    $inText = false;
                }
            }
        }

        return $out;
    }

    /** @return list<int> the latch and the bytes, five codewords for six bytes, the last ones as they are */
    static private function bytes(string $data): array
    {
        $out = [strlen($data) % 6 === 0 ? self::BYTE_LATCH_SIXES : self::BYTE_LATCH];
        foreach (str_split($data, 6) as $group) {
            array_push($out, ...(strlen($group) === 6
                ? array_pad(self::base900(array_values(unpack('n3', $group)), 1 << 16), -5, 0)
                : unpack('C*', $group)));
        }

        return $out;
    }

    /** @return list<int> */
    static private function digits(string $digits): array
    {
        $out = [];
        foreach (str_split($digits, self::DIGITS) as $group) {
            // The 1 in front keeps the leading zeros.
            $number = "1$group";
            $number = str_repeat('0', (6 - strlen($number) % 6) % 6) . $number;
            array_push($out, ...self::base900(array_map(intval(...), str_split($number, 6)), 1_000_000));
        }

        return $out;
    }

    /**
     * Long division; no value exceeds 900 × $base, so it needs no big integers.
     * @param list<int> $limbs the number in $base, the most significant limb first
     * @return list<int> the number in base 900, without leading zeros
     */
    static private function base900(array $limbs, int $base): array
    {
        $out = [];
        while ($limbs !== []) {
            $quotient = [];
            $rest = 0;
            foreach ($limbs as $limb) {
                $value = $rest * $base + $limb;
                $rest = $value % 900;
                $value = intdiv($value, 900);
                if ($value > 0 || $quotient !== []) {
                    $quotient[] = $value;
                }
            }
            $out[] = $rest;
            $limbs = $quotient;
        }

        return array_reverse($out);
    }
}
