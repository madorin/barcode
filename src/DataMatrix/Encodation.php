<?php

declare(strict_types=1);

namespace Madorin\Barcode\DataMatrix;

/** @internal Data as codewords, with the pads, in the smallest size that holds them; without the error correction. */
final class Encodation
{

    /** The longest the standard gives a length to; the capacity of 1555 bytes comes from it. */
    private const int LONGEST_RUN = 1555;

    private const int FNC1 = 232;

    /** The ECI codeword and the assignment of UTF-8, 26. */
    private const array UTF8 = [241, 27];

    private const int PAD = 129;

    /**
     * The states between two characters. C40, Text and X12 have three each, by the values in the triple begun; EDIFACT
     * four, by the characters in the group begun. A codeword is paid for when a group first needs it.
     */
    private const int ASCII = 0;

    /** ASCII after a digit that may take another in its codeword. */
    private const int DIGIT = 1;

    private const int C40 = 2;

    private const int TEXT = 5;

    private const int X12 = 8;

    private const int EDIFACT = 11;

    private const int BASE256 = 15;

    /** Back in ASCII from any of the others, for the price in LEAVE; where every new scheme begins. */
    private const int LEFT = 16;

    private const array SCHEMES = [
        Scheme::Ascii, Scheme::Ascii,
        Scheme::C40, Scheme::C40, Scheme::C40,
        Scheme::Text, Scheme::Text, Scheme::Text,
        Scheme::X12, Scheme::X12, Scheme::X12,
        Scheme::Edifact, Scheme::Edifact, Scheme::Edifact, Scheme::Edifact,
        Scheme::Base256,
    ];

    /** State => codewords of the unlatch; a triple begun cannot be left. */
    private const array LEAVE = [
        self::ASCII => 0, self::DIGIT => 0, self::C40 => 1, self::TEXT => 1, self::X12 => 1,
        self::EDIFACT => 1, self::EDIFACT + 1 => 1, self::EDIFACT + 2 => 1, self::EDIFACT + 3 => 0, self::BASE256 => 0,
    ];

    /** Characters that may follow the last scheme in ASCII: two codewords hold at most four, all digits. */
    private const int MOST_AFTER = 4;

    private const int UNREACHABLE = PHP_INT_MAX >> 1;

    /** @var array<int, list<array{int, int, int}>> */
    static private array $steps = [];

    /**
     * @param bool $gs1 put FNC1 first
     * @param bool $eci put a UTF-8 ECI before data that has bytes above 127
     * @param non-empty-list<Size> $sizes those allowed, the smallest first
     * @return array{Size, list<int>} the size and its data codewords
     * @throws \LengthException when the data does not fit the last of the sizes
     */
    static public function fit(string $data, bool $gs1, bool $eci, array $sizes): array
    {
        $largest = $sizes[count($sizes) - 1];
        $most = $largest->data;
        $holds = "a symbol of $largest->rows × $largest->columns holds";
        // Digits, the densest data, take half a codeword each.
        if (strlen($data) > 2 * $most) {
            throw new \LengthException(
                'data too long: ' . strlen($data) . " bytes, $holds " . 2 * $most . ' digits at most',
            );
        }

        $header = match (true) {
            $gs1                                       => [self::FNC1],
            $eci && preg_match('/[\x80-\xFF]/', $data) => self::UTF8,
            default                                    => [],
        };
        [$costs, $path, $began] = self::path($data);
        $ends = self::ends($data, $costs, $began);
        foreach ($sizes as $size) {
            $room = $size->data - count($header);
            foreach ($ends as [$cost, $exact, $state, $length]) {
                if ($exact ? $cost === $room : $cost <= $room) {
                    // With one or two codewords left after a whole group, a reader has left EDIFACT by itself.
                    $unlatch = !$exact && ($state !== self::EDIFACT || $room - $costs[$length][$state] > 2);
                    $codewords = self::write($data, self::runs($path, $state, $length), $header, $unlatch);

                    return [$size, self::pad($codewords, $size->data)];
                }
            }
        }

        $needed = min(array_column(array_filter($ends, fn (array $end) => !$end[1]), 0)) + count($header);
        throw new \LengthException("data too long: $needed codewords, $holds $most");
    }

    /**
     * The cheapest way to each state after each character, by dynamic programming; it does not depend on the size.
     * @return array{array<int, array<int, int>>, list<array<int, int>>, int} for each number of characters, the last
     *         ones only, the codewords by state; for each character, the state before it by the state after it; where
     *         the last run of bytes began
     */
    static private function path(string $data): array
    {
        $costs = array_fill(0, 17, self::UNREACHABLE);
        $costs[self::ASCII] = $costs[self::LEFT] = 0;
        $left = self::ASCII;
        $began = 0;
        $allCosts = [$costs];
        $path = [];
        foreach (unpack('C*', $data) as $end => $byte) {
            $next = array_fill(0, 17, self::UNREACHABLE);
            $taken = [];
            foreach (self::$steps[$byte] ??= self::steps($byte) as [$from, $to, $price]) {
                $cost = $costs[$from] + $price;
                if ($cost < $next[$to]) {
                    $next[$to] = $cost;
                    $taken[$to] = $from === self::LEFT ? $left : $from;
                }
            }

            // A run of bytes keeps where it began, for its length; the cheapest run only, which may cost a codeword.
            $cost = $costs[self::BASE256] + ($end - $began === Scheme::LONG_RUN ? 2 : 1);
            if ($cost < $next[self::BASE256]) {
                $next[self::BASE256] = $cost;
                $taken[self::BASE256] = self::BASE256;
            } else {
                $began = $end - 1;
            }

            foreach (self::LEAVE as $state => $price) {
                $cost = $next[$state] + $price;
                if ($cost < $next[self::LEFT]) {
                    $next[self::LEFT] = $cost;
                    $left = $state;
                }
            }
            $taken[self::LEFT] = $left;
            $allCosts[$end] = $costs = $next;
            unset($allCosts[$end - self::MOST_AFTER - 1]);
            $path[] = $taken;
        }

        return [$allCosts, $path, $began];
    }

    /** @return list<array{int, int, int}> the ways to write a byte: the state before, the one after, the codewords */
    static private function steps(int $byte): array
    {
        $steps = $byte >= 0x30 && $byte <= 0x39
            ? [[self::DIGIT, self::ASCII, 0], [self::LEFT, self::DIGIT, 1]]
            : [[self::LEFT, self::ASCII, $byte < 0x80 ? 1 : 2]];
        foreach ([self::C40, self::TEXT, self::X12] as $state) {
            $values = self::SCHEMES[$state]->values($byte);
            if ($values === null) {
                continue;
            }
            $count = count($values);
            $steps[] = [self::LEFT, $state + $count % 3, 1 + 2 * intdiv($count + 2, 3)];
            for ($begun = 0; $begun < 3; $begun++) {
                $groups = intdiv($begun + $count + 2, 3) - intdiv($begun + 2, 3);
                $steps[] = [$state + $begun, $state + ($begun + $count) % 3, 2 * $groups];
            }
        }
        if (Scheme::Edifact->values($byte) !== null) {
            $steps[] = [self::LEFT, self::EDIFACT + 1, 2];
            for ($begun = 0; $begun < 4; $begun++) {
                $steps[] = [self::EDIFACT + $begun, self::EDIFACT + ($begun + 1) % 4, $begun < 3 ? 1 : 0];
            }
        }
        $steps[] = [self::LEFT, self::BASE256, 3];

        return $steps;
    }

    /**
     * The ways the data can end, the cheapest first: the codewords; whether they must fill the symbol exactly, as a
     * reader leaves the scheme without an unlatch only there; the state and the characters before the last ones, which
     * are in ASCII.
     * @param array<int, array<int, int>> $costs
     * @param int $began where the run of bytes at the end, if any, began
     * @return list<array{int, bool, int, int}>
     */
    static private function ends(string $data, array $costs, int $began): array
    {
        $length = strlen($data);
        $last = $costs[$length];
        $ends = [[$last[self::LEFT], false, self::LEFT, $length]];
        foreach ([self::C40, self::TEXT, self::X12] as $state) {
            // Not with two values over and a Shift 1: the first characters in ASCII instead cost the same.
            $ends[] = [$last[$state], true, $state, $length];
            if (ord($data[-1]) < 0x80) {
                $ends[] = [$costs[$length - 1][$state] + 1, true, $state, $length - 1];
            }
        }
        // A run to the end of the symbol may give 0 for its length, in one codeword instead of two.
        if ($length - $began >= Scheme::LONG_RUN && $length - $began <= self::LONGEST_RUN) {
            $ends[] = [$last[self::BASE256] - 1, true, self::BASE256, $length];
        }
        for ($rest = 0; $rest <= min(self::MOST_AFTER, $length); $rest++) {
            $count = count(Scheme::Ascii->codewords(substr($data, $length - $rest), 1, false));
            if ($count <= 2) {
                $ends[] = [$costs[$length - $rest][self::EDIFACT] + $count, false, self::EDIFACT, $length - $rest];
            }
        }
        sort($ends);

        return $ends;
    }

    /**
     * @param list<array<int, int>> $path
     * @return list<array{Scheme, int}> the schemes of the first $length characters, each with the number it takes
     */
    static private function runs(array $path, int $state, int $length): array
    {
        $runs = [];
        if ($state === self::LEFT) {
            $state = $path[$length - 1][self::LEFT];
        }
        for ($i = $length - 1; $i >= 0; $i--) {
            $scheme = self::SCHEMES[$state];
            $last = array_key_last($runs);
            if ($last !== null && $runs[$last][0] === $scheme) {
                $runs[$last][1]++;
            } else {
                $runs[] = [$scheme, 1];
            }
            $state = $path[$i][$state];
        }

        return array_reverse($runs);
    }

    /**
     * @param list<array{Scheme, int}> $runs what they leave is written in ASCII
     * @param list<int> $codewords those before the data
     * @param bool $unlatch write the unlatch of the last run
     * @return list<int>
     */
    static private function write(string $data, array $runs, array $codewords, bool $unlatch): array
    {
        $at = 0;
        foreach ($runs as $i => [$scheme, $length]) {
            $run = substr($data, $at, $length);
            $close = $unlatch || $i < count($runs) - 1;
            array_push($codewords, ...$scheme->codewords($run, count($codewords) + 1, $close));
            $at += $length;
        }

        return [...$codewords, ...Scheme::Ascii->codewords(substr($data, $at), count($codewords) + 1, false)];
    }

    /**
     * @param list<int> $codewords
     * @return list<int>
     */
    static private function pad(array $codewords, int $capacity): array
    {
        $count = count($codewords);
        if ($count < $capacity) {
            $codewords[] = self::PAD;
        }
        // The pads after the first change with their position, so they draw no pattern.
        for ($position = $count + 2; $position <= $capacity; $position++) {
            $pad = self::PAD + 149 * $position % 253 + 1;
            $codewords[] = $pad > 254 ? $pad - 254 : $pad;
        }

        return $codewords;
    }
}
