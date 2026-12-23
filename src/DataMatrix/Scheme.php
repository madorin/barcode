<?php

declare(strict_types=1);

namespace Madorin\Barcode\DataMatrix;

/** @internal The six ways to write characters as codewords; the others are entered from ASCII and left back to it. */
enum Scheme
{

    case Ascii;
    case C40;       // capitals, three values in two codewords
    case Text;      // the same with the case of the letters swapped
    case X12;
    case Edifact;   // four values in three codewords
    case Base256;

    /** Bytes of a Base 256 run from which its length takes two codewords. */
    public const int LONG_RUN = 250;

    /** The characters of one value in C40, by value, from 3 up; X12 has three more in front. */
    private const string C40_BASIC = ' 0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const string X12_ALL = "\r*>" . self::C40_BASIC;

    private const int UPPER_SHIFT = 235;

    /** Of C40, Text and X12. */
    private const int UNLATCH = 254;

    private const int EDIFACT_UNLATCH = 31;

    /** @return ?list<int> the values of a byte in C40, Text, X12 or EDIFACT; null when the scheme does not have it */
    public function values(int $byte): ?array
    {
        return match ($this) {
            self::C40     => self::c40($byte),
            // Bytes above 127 too, whose last seven bits are a character after an Upper Shift.
            self::Text    => self::c40(($byte & 0x5F) >= 0x41 && ($byte & 0x5F) <= 0x5A ? $byte ^ 0x20 : $byte),
            self::X12     => ($value = strpos(self::X12_ALL, chr($byte))) === false ? null : [$value],
            self::Edifact => $byte >= 0x20 && $byte <= 0x5E ? [$byte & 0x3F] : null,
        };
    }

    /**
     * @param string $run characters the scheme has; in C40, Text and X12, whole triples
     * @param int $position of the first codeword returned, in the symbol, from 1
     * @param bool $unlatch write the way back to ASCII, which for Base 256 is its length; false only when the symbol ends
     *                      where a reader goes back by itself
     * @return list<int> the latch, the characters, the unlatch
     */
    public function codewords(string $run, int $position, bool $unlatch): array
    {
        return match ($this) {
            self::Ascii   => self::ascii($run),
            self::C40     => [230, ...$this->triples($run, $unlatch)],
            self::Text    => [239, ...$this->triples($run, $unlatch)],
            self::X12     => [238, ...$this->triples($run, $unlatch)],
            self::Edifact => [240, ...$this->sixBits($run, $unlatch)],
            self::Base256 => [231, ...self::randomised($run, $position + 1, $unlatch)],
        };
    }

    /** @return list<int> */
    static private function c40(int $byte): array
    {
        $basic = strpos(self::C40_BASIC, chr($byte));

        return match (true) {
            $basic !== false => [$basic + 3],
            $byte < 0x20     => [0, $byte],
            $byte < 0x30     => [1, $byte - 0x21],
            $byte < 0x41     => [1, $byte - 0x3A + 15],
            $byte < 0x60     => [1, $byte - 0x5B + 22],
            $byte < 0x80     => [2, $byte - 0x60],
            default          => [1, 30, ...self::c40($byte - 0x80)],
        };
    }

    /** @return list<int> two digits a codeword, a byte above 127 in two */
    static private function ascii(string $run): array
    {
        $out = [];
        preg_match_all('/[0-9]{2}|./s', $run, $found);
        foreach ($found[0] as $part) {
            $byte = ord($part[0]);
            if (strlen($part) === 2) {
                $out[] = 130 + (int) $part;
            } elseif ($byte < 0x80) {
                $out[] = $byte + 1;
            } else {
                array_push($out, self::UPPER_SHIFT, $byte - 0x80 + 1);
            }
        }

        return $out;
    }

    /** @return list<int> */
    private function valuesOf(string $run): array
    {
        return array_merge(...array_map($this->values(...), array_values(unpack('C*', $run))));
    }

    /** @return list<int> */
    private function triples(string $run, bool $unlatch): array
    {
        $out = [];
        foreach (array_chunk($this->valuesOf($run), 3) as $triple) {
            $number = 1600 * $triple[0] + 40 * $triple[1] + $triple[2] + 1;
            array_push($out, $number >> 8, $number & 0xFF);
        }

        return $unlatch ? [...$out, self::UNLATCH] : $out;
    }

    /** @return list<int> */
    private function sixBits(string $run, bool $unlatch): array
    {
        $values = $this->valuesOf($run);
        if ($unlatch) {
            $values[] = self::EDIFACT_UNLATCH;
        }
        $bits = vsprintf(str_repeat('%06b', count($values)), $values);
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);

        return array_map(bindec(...), str_split($bits, 8));
    }

    /** @return list<int> the length and the bytes, each with a pseudo-random number added that depends on its position */
    static private function randomised(string $run, int $position, bool $counted): array
    {
        $length = strlen($run);
        $bytes = [
            ...match (true) {
                !$counted                => [0],
                $length < self::LONG_RUN => [$length],
                default                  => [intdiv($length, self::LONG_RUN) + 249, $length % self::LONG_RUN],
            },
            ...unpack('C*', $run),
        ];
        foreach ($bytes as &$byte) {
            $byte = ($byte + 149 * $position++ % 255 + 1) % 256;
        }

        return $bytes;
    }
}
