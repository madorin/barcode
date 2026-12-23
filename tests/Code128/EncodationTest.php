<?php

declare(strict_types=1);

namespace Test\Code128;

use Madorin\Barcode\Code128\Encodation;
use PHPUnit\Framework\TestCase;

final class EncodationTest extends TestCase
{

    /** Of each kind that the sets tell apart, at the edge: a digit, the last of A and B, the last only of A, the first only of B. */
    private const array CHARACTERS = ['0', '_', "\x1F", '`'];

    public function testNoWayIsShorter(): void
    {
        $texts = [''];
        for ($length = 1; $length <= 6; $length++) {
            $longer = [];
            foreach ($texts as $text) {
                foreach (self::CHARACTERS as $character) {
                    $longer[] = $text . $character;
                }
            }
            foreach ($texts = $longer as $text) {
                $values = Encodation::values($text, false);
                $this->assertSame($text, self::read($values), bin2hex($text));
                $this->assertCount(1 + self::shortest($text), $values, bin2hex($text));
            }
        }
    }

    public function testFourDigitsBeginInSetC(): void
    {
        $this->assertSame([105, 12, 34], Encodation::values('1234', false));
        $this->assertSame([105, 12, 34, 100, 33], Encodation::values('1234A', false));
    }

    public function testTheSeparatorOfGs1DoesNotLeaveSetC(): void
    {
        $this->assertSame([105, 102, 10, 12, 102, 21, 34], Encodation::values("1012\x1D2134", true));
        $this->assertSame([103, 93], Encodation::values("\x1D", false));
    }

    /** What the values say, as a reader takes them: a start, latches, shifts, characters. */
    static private function read(array $values): string
    {
        $set = [103 => 'A', 104 => 'B', 105 => 'C'][array_shift($values)];
        $text = '';
        $shifted = false;
        foreach ($values as $value) {
            $latch = match ([$set, $value]) {
                ['A', 100], ['C', 100] => 'B',
                ['B', 101], ['C', 101] => 'A',
                ['A', 99], ['B', 99]   => 'C',
                default                => null,
            };
            if ($latch !== null) {
                $set = $latch;
            } elseif ($set === 'C') {
                $text .= sprintf('%02d', $value);
            } elseif ($value === 98) {
                $shifted = true;
            } else {
                $text .= chr($value + (($set === 'A') !== $shifted && $value >= 64 ? -64 : 32));
                $shifted = false;
            }
        }

        return $text;
    }

    /** The symbol characters after the start, by trying every way, one more at a time. */
    static private function shortest(string $text): int
    {
        $reached = ['0A' => [0, 'A'], '0B' => [0, 'B'], '0C' => [0, 'C']];
        for ($count = 0; ; $count++) {
            $next = [];
            foreach ($reached as [$at, $set]) {
                if ($at === strlen($text)) {
                    return $count;
                }
                $moves = [[$at, 'A'], [$at, 'B'], [$at, 'C']];
                if ($set === 'C') {
                    if (preg_match('/\G[0-9]{2}/', $text, $found, 0, $at) === 1) {
                        $moves[] = [$at + 2, 'C'];
                    }
                } elseif ($set === 'S' || $set === 'T') {
                    // After a shift: the other set takes the character, then the one before is back.
                    if (preg_match($set === 'S' ? '/[\x20-\x7F]/' : '/[\x00-\x5F]/', $text[$at]) === 1) {
                        $moves = [[$at + 1, $set === 'S' ? 'A' : 'B']];
                    } else {
                        $moves = [];
                    }
                } else {
                    $moves[] = [$at, $set === 'A' ? 'S' : 'T'];
                    if (preg_match($set === 'A' ? '/[\x00-\x5F]/' : '/[\x20-\x7F]/', $text[$at]) === 1) {
                        $moves[] = [$at + 1, $set];
                    }
                }
                foreach ($moves as [$to, $in]) {
                    $next["$to$in"] = [$to, $in];
                }
            }
            $reached = $next;
        }
    }
}
