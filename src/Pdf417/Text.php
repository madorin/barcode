<?php

declare(strict_types=1);

namespace Madorin\Barcode\Pdf417;

/** @internal Text Compaction: characters as values 0–29 of four sub-modes, two values a codeword. */
final class Text
{

    public const int ALPHA = 0;

    private const int LOWER = 1;

    private const int MIXED = 2;

    private const int PUNCTUATION = 3;

    /** The characters of each sub-mode, by value; "\0" stands for a latch. */
    private const array CHARACTERS = [
        self::ALPHA       => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ ',
        self::LOWER       => 'abcdefghijklmnopqrstuvwxyz ',
        self::MIXED       => "0123456789&\r\t,:#-.\$/+%*=^\0 ",
        self::PUNCTUATION => ";<>@[\\]_`~!\r\t,:\n-.\$/\"|*()?{}'",
    ];

    /** The values that go from a sub-mode to another for good. */
    private const array LATCHES = [
        self::ALPHA       => ['', "\x1B", "\x1C", "\x1C\x19"],
        self::LOWER       => ["\x1C\x1C", '', "\x1C", "\x1C\x19"],
        self::MIXED       => ["\x1C", "\x1B", '', "\x19"],
        self::PUNCTUATION => ["\x1D", "\x1D\x1B", "\x1D\x1C", ''],
    ];

    /** The values that go from a sub-mode to another for one character. */
    private const array SHIFTS = [
        self::ALPHA       => [self::PUNCTUATION => "\x1D"],
        self::LOWER       => [self::ALPHA => "\x1B", self::PUNCTUATION => "\x1D"],
        self::MIXED       => [self::PUNCTUATION => "\x1D"],
        self::PUNCTUATION => [],
    ];

    private const int PAD = 29;

    /** @var array<string, list<array{int, int, string, int}>> */
    static private array $steps = [];

    /**
     * The shortest way through the sub-modes, by dynamic programming over the one each character leaves in effect.
     * @param string $text only tab, line feed, carriage return and 32–126
     * @param int $submode the one in effect before
     * @return array{list<int>, int} the codewords and the sub-mode in effect after
     */
    static public function codewords(string $text, int $submode): array
    {
        $unreachable = PHP_INT_MAX >> 1;
        $costs = array_fill(0, 4, $unreachable);
        $costs[$submode] = 0;
        $path = [];
        foreach (str_split($text) as $character) {
            $next = array_fill(0, 4, $unreachable);
            $taken = [];
            foreach (self::$steps[$character] ??= self::steps($character) as $step) {
                $cost = $costs[$step[0]] + $step[3];
                if ($cost < $next[$step[1]]) {
                    $next[$step[1]] = $cost;
                    $taken[$step[1]] = $step;
                }
            }
            $costs = $next;
            $path[] = $taken;
        }

        $submode = $at = array_search(min($costs), $costs, true);
        $written = [];
        for ($i = count($path) - 1; $i >= 0; $i--) {
            [$at, , $written[]] = $path[$i][$at];
        }
        $values = unpack('C*', implode(array_reverse($written)));
        if (count($values) % 2 === 1) {
            $values[] = self::PAD;
            // There the pad is a latch, which a byte shift after it does not cancel.
            if ($submode === self::PUNCTUATION) {
                $submode = self::ALPHA;
            }
        }

        return [array_map(fn (array $pair) => 30 * $pair[0] + $pair[1], array_chunk($values, 2)), $submode];
    }

    /** @return list<array{int, int, string, int}> the ways to write it: the sub-mode before, the one after, the values, their number */
    static private function steps(string $character): array
    {
        $steps = [];
        foreach (self::LATCHES as $from => $latches) {
            foreach ($latches as $to => $latch) {
                foreach ([$to => ''] + self::SHIFTS[$to] as $set => $shift) {
                    $value = strpos(self::CHARACTERS[$set], $character);
                    if ($value !== false) {
                        $values = $latch . $shift . chr($value);
                        $steps[] = [$from, $to, $values, strlen($values)];
                        break;
                    }
                }
            }
        }

        return $steps;
    }
}
