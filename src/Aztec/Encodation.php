<?php

declare(strict_types=1);

namespace Madorin\Barcode\Aztec;

/** @internal Data as the fewest bits, and those as codewords in the smallest size that holds them; without the error correction. */
final class Encodation
{

    private const int UPPER = 0;

    private const int LOWER = 1;

    private const int MIXED = 2;

    private const int PUNCT = 3;

    private const int DIGIT = 4;

    /** The characters of each mode, the first of value 1; the CRs after the first stand for the pairs. */
    private const array CHARACTERS = [
        self::UPPER => ' ABCDEFGHIJKLMNOPQRSTUVWXYZ',
        self::LOWER => ' abcdefghijklmnopqrstuvwxyz',
        self::MIXED => " \x01\x02\x03\x04\x05\x06\x07\x08\x09\x0A\x0B\x0C\x0D\x1B\x1C\x1D\x1E\x1F@\\^_`|~\x7F",
        self::PUNCT => "\r\r\r\r\r!\"#$%&'()*+,-./:;<=>?[]{}",
        self::DIGIT => ' 0123456789,.',
    ];

    /** Two characters of one value, all in Punct. */
    private const array PAIRS = ["\r\n" => 2, '. ' => 3, ', ' => 4, ': ' => 5];

    /** The bits that go from a mode to another for good. */
    private const array LATCHES = [
        self::UPPER => ['', '11100', '11101', '1110111110', '11110'],
        self::LOWER => ['111101110', '', '11101', '1110111110', '11110'],
        self::MIXED => ['11101', '11100', '', '11110', '1110111110'],
        self::PUNCT => ['11111', '1111111100', '1111111101', '', '1111111110'],
        self::DIGIT => ['1110', '111011100', '111011101', '11101110111110', ''],
    ];

    /** The bits that go from a mode to another for one character. */
    private const array SHIFTS = [
        self::UPPER => [self::PUNCT => '00000'],
        self::LOWER => [self::PUNCT => '00000', self::UPPER => '11100'],
        self::MIXED => [self::PUNCT => '00000'],
        self::PUNCT => [],
        self::DIGIT => [self::PUNCT => '0000', self::UPPER => '1111'],
    ];

    /** The modes a run of bytes can begin from; it ends in the same one. */
    private const array BEFORE_BYTES = [self::UPPER, self::LOWER, self::MIXED];

    private const string BYTES = '11111';

    /** The most bytes in a run => the bits before them. */
    private const array RUNS = [self::SHORT_RUN => 10, self::LONG_RUN => 21];

    private const int SHORT_RUN = 31;

    private const int LONG_RUN = 2078;

    /** From Upper: a shift to Punct, FLG, 2 digits, and 26 as in Digit. */
    private const string UTF8 = '000000000001001001000';

    private const int UNREACHABLE = PHP_INT_MAX >> 1;

    /** How the last characters were written, when not as a run of bytes, whose length is above 0. */
    private const int CHARACTER = 0;

    private const int PAIR = -1;

    /** @var array<string, array{list<?string>, list<int>}> */
    static private array $writings = [];

    /**
     * @param bool $eci put a UTF-8 ECI before data that has bytes above 127
     * @param int $level the least error correction, in percent
     * @param non-empty-list<Size> $sizes those allowed, the smallest first
     * @return array{Size, list<int>} the size and its codewords of data
     * @throws \LengthException when the data does not fit the last of the sizes
     */
    static public function fit(string $data, bool $eci, int $level, array $sizes): array
    {
        $largest = $sizes[count($sizes) - 1];
        $most = $largest->data($level);
        $holds = 'a ' . ($largest->compact ? 'compact' : 'full')
            . " symbol of $largest->side × $largest->side at level $level holds";
        // The pairs of Punct, denser than digits, take five bits for two bytes.
        $longest = intdiv(2 * $most * $largest->bits, 5);
        if (strlen($data) > $longest) {
            throw new \LengthException('data too long: ' . strlen($data) . " bytes, $holds $longest at most, fewer of most kinds of data");
        }

        $bits = ($eci && preg_match('/[\x80-\xFF]/', $data) ? self::UTF8 : '') . self::bits($data);
        $codewords = [];
        foreach ($sizes as $size) {
            $capacity = $size->data($level);
            if (strlen($bits) <= $capacity * $size->bits) {
                $codewords[$size->bits] ??= self::codewords($bits, $size->bits);
                if (count($codewords[$size->bits]) <= $capacity) {
                    return [$size, $codewords[$size->bits]];
                }
            }
        }

        $needed = count(self::codewords($bits, $largest->bits));
        throw new \LengthException("data too long: $needed codewords, $holds $most");
    }

    /** The shortest way to write the data, from Upper, by dynamic programming over the mode after each character. */
    static public function bits(string $data): string
    {
        $latches = array_map(fn (array $row) => array_map(strlen(...), $row), self::LATCHES);
        $costs = [$latches[self::UPPER]];
        $ways = [];
        $latched = [];
        // Where the best run of bytes to end here would begin, by its limit and mode: the lowest cost less 8 bits a byte.
        $starts = array_fill_keys(array_keys(self::RUNS), [0, 0, 0]);
        $length = strlen($data);
        for ($end = 1; $end <= $length; $end++) {
            $before = $costs[$end - 1];
            $character = $data[$end - 1];
            $next = [];
            foreach ((self::$writings[$character] ??= self::writings($character))[1] as $mode => $price) {
                $next[] = $before[$mode] + $price;
            }
            $way = [self::CHARACTER, self::CHARACTER, self::CHARACTER, self::CHARACTER, self::CHARACTER];

            if ($end > 1 && isset(self::PAIRS[$pair = $data[$end - 2] . $character])) {
                foreach ((self::$writings[$pair] ??= self::writings($pair))[1] as $mode => $price) {
                    $cost = $costs[$end - 2][$mode] + $price;
                    if ($cost < $next[$mode]) {
                        $next[$mode] = $cost;
                        $way[$mode] = self::PAIR;
                    }
                }
            }

            foreach (self::RUNS as $limit => $price) {
                foreach (self::BEFORE_BYTES as $mode) {
                    $start = $starts[$limit][$mode];
                    // The search is needed only when the best is out of reach; among equals the last lasts longest.
                    for ($at = $end - $start > $limit ? $start = $end - $limit : $end - 1; $at < $end; $at++) {
                        if ($costs[$at][$mode] - 8 * $at <= $costs[$start][$mode] - 8 * $start) {
                            $start = $at;
                        }
                    }
                    $starts[$limit][$mode] = $start;
                    $cost = $costs[$start][$mode] + $price + 8 * ($end - $start);
                    if ($cost < $next[$mode]) {
                        $next[$mode] = $cost;
                        $way[$mode] = $end - $start;
                    }
                }
            }

            $cost = $next;
            $from = [self::UPPER, self::LOWER, self::MIXED, self::PUNCT, self::DIGIT];
            foreach ($latches as $mode => $prices) {
                $base = $next[$mode];
                foreach ($prices as $to => $price) {
                    if ($base + $price < $cost[$to]) {
                        $cost[$to] = $base + $price;
                        $from[$to] = $mode;
                    }
                }
            }
            $costs[] = $cost;
            $ways[$end] = $way;
            $latched[$end] = $from;
        }

        $mode = array_search(min($costs[$length]), $costs[$length], true);
        $written = [];
        for ($end = $length; $end > 0; $end -= $count) {
            $from = $latched[$end][$mode];
            $written[] = self::LATCHES[$from][$mode];
            $mode = $from;
            $way = $ways[$end][$mode];
            $count = match ($way) {
                self::CHARACTER => 1,
                self::PAIR      => 2,
                default         => $way,
            };
            $text = substr($data, $end - $count, $count);
            $written[] = $way > 0 ? self::run($text) : self::$writings[$text][0][$mode];
        }
        $written[] = self::LATCHES[self::UPPER][$mode];

        return implode(array_reverse($written));
    }

    /**
     * No codeword is all zeros or all ones: where all bits but the last are the same, the last is the opposite, put
     * there and not taken from the data. The end is filled with ones.
     * @param int $width bits of a codeword
     * @return list<int>
     */
    static public function codewords(string $bits, int $width): array
    {
        $ones = (1 << $width) - 1;
        $length = strlen($bits);
        $bits .= str_repeat('1', $width);
        $codewords = [];
        for ($at = 0; $at < $length; $at += $width) {
            $codeword = bindec(substr($bits, $at, $width));
            $stuffed = match ($codeword >> 1) {
                0          => 1,
                $ones >> 1 => $ones - 1,
                default    => null,
            };
            if ($stuffed !== null) {
                $at--;
            }
            $codewords[] = $stuffed ?? $codeword;
        }

        return $codewords;
    }

    /** @return array{list<?string>, list<int>} the bits of a character or a pair from each mode, back in it after, and their number */
    static private function writings(string $text): array
    {
        $bits = $prices = [];
        foreach (self::SHIFTS as $mode => $shifts) {
            $written = null;
            foreach ([$mode => ''] + $shifts as $set => $shift) {
                $value = strlen($text) === 2
                    ? ($set === self::PUNCT ? self::PAIRS[$text] : null)
                    : (($at = strpos(self::CHARACTERS[$set], $text)) === false ? null : $at + 1);
                if ($value !== null) {
                    $written = $shift . sprintf($set === self::DIGIT ? '%04b' : '%05b', $value);
                    break;
                }
            }
            $bits[] = $written;
            $prices[] = $written === null ? self::UNREACHABLE : strlen($written);
        }

        return [$bits, $prices];
    }

    static private function run(string $bytes): string
    {
        $length = strlen($bytes);

        return self::BYTES
            . ($length <= self::SHORT_RUN ? sprintf('%05b', $length) : sprintf('%016b', $length - self::SHORT_RUN))
            . vsprintf(str_repeat('%08b', $length), unpack('C*', $bytes));
    }
}
