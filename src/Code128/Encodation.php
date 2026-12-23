<?php

declare(strict_types=1);

namespace Madorin\Barcode\Code128;

/** @internal Data as the values of the symbol characters, in the code sets that take the fewest. */
final class Encodation
{

    /** The code sets, the one to take first when several cost the same. */
    private const int C = 0;

    private const int B = 1;

    private const int A = 2;

    private const array SETS = [self::C, self::B, self::A];

    private const array START = [self::C => 105, self::B => 104, self::A => 103];

    private const array LATCH = [self::C => 99, self::B => 100, self::A => 101];

    private const int SHIFT = 98;

    private const int FNC1 = 102;

    private const int UNREACHABLE = PHP_INT_MAX >> 1;

    /**
     * @param string $data bytes under 128
     * @param bool $gs1 put FNC1 first and in place of each "\x1D"
     * @return non-empty-list<int> the start and the characters, without the check character
     */
    static public function values(string $data, bool $gs1): array
    {
        $steps = self::steps($data, $gs1);
        $set = self::C;
        foreach (self::SETS as $other) {
            if ($steps[0][$other][0] < $steps[0][$set][0]) {
                $set = $other;
            }
        }
        $values = [self::START[$set], ...($gs1 ? [self::FNC1] : [])];
        for ($i = 0, $length = strlen($data); $i < $length; $i += $taken) {
            [, $next, $taken, $step] = $steps[$i][$set];
            if ($next !== $set) {
                $values[] = self::LATCH[$next];
                [, , $taken, $step] = $steps[$i][$next];
                $set = $next;
            }
            array_push($values, ...$step);
        }

        return $values;
    }

    /**
     * The cheapest way to the end from each character in each set, found from the end back.
     * @return array<int, array<int, array{int, int, int, list<int>}>> by the character and the set: the symbol characters
     *         to the end, the set to be in, the characters taken there and their values
     */
    static private function steps(string $data, bool $gs1): array
    {
        $length = strlen($data);
        $steps = [$length => array_fill(0, count(self::SETS), [0, 0, 0, []])];
        for ($i = $length - 1; $i >= 0; $i--) {
            $here = [];
            foreach (self::SETS as $set) {
                [$taken, $values] = self::step($data, $i, $set, $gs1);
                $here[$set] = $values === []
                    ? [self::UNREACHABLE, $set, 0, []]
                    : [count($values) + $steps[$i + $taken][$set][0], $set, $taken, $values];
            }
            $steps[$i] = $here;
            foreach (self::SETS as $set) {
                foreach (self::SETS as $next) {
                    if ($here[$next][0] + 1 < $steps[$i][$set][0]) {
                        $steps[$i][$set] = [$here[$next][0] + 1, $next, 0, []];
                    }
                }
            }
        }

        return $steps;
    }

    /** @return array{int, list<int>} the characters taken at $i without leaving the set and their values; none if it cannot */
    static private function step(string $data, int $i, int $set, bool $gs1): array
    {
        if ($gs1 && $data[$i] === "\x1D") {
            return [1, [self::FNC1]];
        }
        if ($set === self::C) {
            $pair = substr($data, $i, 2);

            return strspn($pair, '0123456789') === 2 ? [2, [(int) $pair]] : [0, []];
        }
        $byte = ord($data[$i]);
        $value = $byte < 32 ? $byte + 64 : $byte - 32;
        // Set A has 0–95, set B 32–127.
        $other = $set === self::A ? $byte > 95 : $byte < 32;

        return [1, $other ? [self::SHIFT, $value] : [$value]];
    }
}
