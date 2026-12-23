<?php

declare(strict_types=1);

namespace Test\Aztec;

use Madorin\Barcode\Aztec\{Encodation, Size, Spec};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EncodationTest extends TestCase
{

    /** The characters of Upper, Lower, Mixed, Punct and Digit. */
    private const array CHARACTERS = [
        '/[ A-Z]/',
        '/[ a-z]/',
        '/[ \x01-\x0D\x1B-\x1F@\\\\^_`|~\x7F]/',
        '/[\r!-\/:-?\[\]{}]/',
        '/[ 0-9,.]/',
    ];

    /** The modes one latch away. */
    private const array LATCHES = [[1, 2, 4], [2, 4], [0, 1, 3], [0], [0]];

    /** The modes one shift away. */
    private const array SHIFTS = [[3], [3, 0], [3], [], [3, 0]];

    /** @return iterable<string, array{string, string}> the data and its bits, apart by what they stand for */
    static public function examples(): iterable
    {
        yield 'capitals'                   => ['AZ', '00010 11011'];
        yield 'a shift from Lower'         => ['abAb!a', '11100 00010 00011 11100 00010 00011 00000 00110 00010'];
        yield 'digits'                     => ['0129', '11110 0010 0011 0100 1011'];
        yield 'back from digits'           => ['0123AB', '11110 0010 0011 0100 0101 1110 00010 00011'];
        yield 'a capital between digits'   => ['012A345', '11110 0010 0011 0100 1111 00010 0101 0110 0111'];
        yield 'pairs, in Punct'            => ["\r\n. , : ", '11101 11110 00010 00011 00100 00101'];
        yield 'a pair, by a shift'         => ['AB, CD', '00010 00011 00000 00100 00100 00101'];
        yield 'Mixed'                      => ["\x01\x1B@\x7F", '11101 00010 01111 10100 11011'];
        yield 'a byte, back in Lower'      => ["ab\xE9ab", '11100 00010 00011 11111 00001 11101001 00010 00011'];
    }

    #[DataProvider('examples')]
    public function testBits(string $data, string $bits): void
    {
        $this->assertSame(str_replace(' ', '', $bits), Encodation::bits($data));
    }

    public function testNoShorterWayExists(): void
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(24778));
        $sets = ['0123456789', 'ABC ', 'abc ', '. , : ', "\r\n", '!?(', "@_\x1B", "\xE9\x00"];
        for ($i = 0; $i < 530; $i++) {
            // The last ones are long enough for the best start of a run of bytes to fall out of reach.
            $most = $i < 500 ? 5 : 40;
            $data = '';
            for ($n = $random->getInt(1, $most); $n > 0; $n--) {
                $data .= $random->getBytesFromString($sets[$random->getInt(0, 7)], $random->getInt(1, $most));
            }
            $this->assertSame(self::shortest($data), strlen(Encodation::bits($data)), bin2hex($data));
        }
    }

    /** @return iterable<string, array{int, int}> the bytes, the bits besides theirs */
    static public function runs(): iterable
    {
        yield 'one byte'               => [1, 10];
        yield 'the longest short run'  => [31, 10];
        yield 'two short runs'         => [32, 20];
        yield 'the longest two'        => [62, 20];
        yield 'a long run'             => [63, 21];
        yield 'the longest'            => [2078, 21];
        yield 'a long and a short one' => [2079, 31];
    }

    #[DataProvider('runs')]
    public function testTheLimitsOfARunOfBytes(int $count, int $extra): void
    {
        $this->assertSame(8 * $count + $extra, strlen(Encodation::bits(str_repeat("\xE9", $count))));
    }

    /** @return iterable<string, array{string, list<int>}> bits, codewords of six bits */
    static public function stuffing(): iterable
    {
        yield 'nothing to change'                   => ['000010 111101', [2, 61]];
        yield 'all zeros'                           => ['000000 000001', [1, 1, 31]];
        yield 'all ones'                            => ['111111 111110', [62, 62, 47]];
        yield 'the same but the last'               => ['000001 000010', [1, 33, 31]];
        yield 'a padded end'                        => ['000010 01', [2, 31]];
        yield 'a padded end that would be all ones' => ['000010 11', [2, 62]];
        yield 'a padded end of zeros'               => ['000010 00000', [2, 1]];
    }

    /** @param list<int> $codewords */
    #[DataProvider('stuffing')]
    public function testCodewordsAreNeverAllZerosOrAllOnes(string $bits, array $codewords): void
    {
        $this->assertSame($codewords, Encodation::codewords(str_replace(' ', '', $bits), 6));
    }

    public function testTheEciComesOnlyBeforeBytesAbove127(): void
    {
        $sizes = [new Size(true, 4)];
        $eci = '000000000001001001000';

        $this->assertSame(
            Encodation::codewords($eci . Encodation::bits("\xC9"), 8),
            Encodation::fit("\xC9", true, 23, $sizes)[1],
        );
        $this->assertSame(Encodation::fit('1234', false, 23, $sizes), Encodation::fit('1234', true, 23, $sizes));
    }

    public function testTheSmallestSizeThatLeavesTheLevelIsUsed(): void
    {
        $sizes = Spec::sizes(null, null);

        // The smallest has 10 codewords of 6 bits for data: a latch and 13 digits.
        $this->assertSame(15, Encodation::fit('1234567890123', false, 23, $sizes)[0]->side);
        $this->assertSame(19, Encodation::fit('12345678901234', false, 23, $sizes)[0]->side);
        $this->assertSame(19, Encodation::fit('1234567890123', false, 33, $sizes)[0]->side);
    }

    /** Bits, by trying every latch, shift, pair and run at every place. */
    static private function shortest(string $data): int
    {
        $length = strlen($data);
        $costs = array_fill(0, $length + 1, array_fill(0, 5, 1_000_000));
        $costs[0][0] = 0;
        $reach = function (int $at, int $mode, int $cost) use (&$costs): void {
            $costs[$at][$mode] = min($costs[$at][$mode], $cost);
        };
        for ($at = 0; $at <= $length; $at++) {
            // No way between two modes has more than four latches.
            for ($i = 0; $i < 4; $i++) {
                foreach (self::LATCHES as $mode => $latches) {
                    foreach ($latches as $to) {
                        $reach($at, $to, $costs[$at][$mode] + ($mode === 4 ? 4 : 5));
                    }
                }
            }
            foreach ($at < $length ? $costs[$at] : [] as $mode => $cost) {
                $width = $mode === 4 ? 4 : 5;
                if (preg_match(self::CHARACTERS[$mode], $data[$at])) {
                    $reach($at + 1, $mode, $cost + $width);
                }
                foreach (self::SHIFTS[$mode] as $set) {
                    if (preg_match(self::CHARACTERS[$set], $data[$at])) {
                        $reach($at + 1, $mode, $cost + $width + 5);
                    }
                }
                if (in_array(substr($data, $at, 2), ["\r\n", '. ', ', ', ': '], true)) {
                    $reach($at + 2, $mode, $cost + ($mode === 3 ? 0 : $width) + 5);
                }
                for ($end = $at + 1; $mode < 3 && $end <= $length; $end++) {
                    $reach($end, $mode, $cost + ($end - $at <= 31 ? 10 : 21) + 8 * ($end - $at));
                }
            }
        }

        return min($costs[$length]);
    }
}
