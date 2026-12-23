<?php

declare(strict_types=1);

namespace Test\DataMatrix;

use Madorin\Barcode\DataMatrix\{Encodation, Shape, Size, Spec};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EncodationTest extends TestCase
{

    /** @return iterable<string, array{string, int, list<int>}> the data, the codewords the symbol holds, those written */
    static public function examples(): iterable
    {
        $edifact = [240, 142, 73, 102, 142, 73, 102];
        yield 'digits in pairs'                => ['123456', 3, [142, 164, 186]];
        yield 'an odd digit'                   => ['12345', 3, [142, 164, 54]];
        yield 'a byte above 127 in ASCII'      => ["\x80", 3, [235, 1, 129]];
        yield 'C40, Table 4, full'             => ['AIMAIM', 5, [230, 91, 11, 91, 11]];
        yield 'a byte above 127 in Text'       => ["aimaimaim\xE9", 9, [239, 91, 11, 91, 11, 91, 11, 11, 7]];
        yield 'Text, room for the unlatch'     => ['aimaimaim', 8, [239, 91, 11, 91, 11, 91, 11, 254]];
        yield 'Text, a character left, full'   => ['aimaimaimA', 8, [239, 91, 11, 91, 11, 91, 11, 66]];
        yield 'the same, with a codeword more' => ['aimaimaimA', 9, [239, 91, 11, 91, 11, 91, 11, 254, 66]];
        yield 'a last byte of two codewords'   => ["aimaimaim\x80", 10, [239, 91, 11, 91, 11, 91, 11, 254, 235, 1]];
        yield 'X12, full'                      => ["\r*>\r*>", 5, [238, 0, 43, 0, 43]];
        yield 'EDIFACT, full'                  => ['#$%&#$%&', 7, $edifact];
        yield 'EDIFACT, one codeword left'     => ['#$%&#$%&', 8, [...$edifact, 129]];
        yield 'EDIFACT, two left'              => ['#$%&#$%&', 9, [...$edifact, 129, 206]];
        yield 'EDIFACT, three left'            => ['#$%&#$%&', 10, [...$edifact, 124, 129, 101]];
        yield 'EDIFACT, two characters after'  => ['#$%&#$%&#$', 9, [...$edifact, 36, 37]];
        yield 'EDIFACT, four digits after'     => ['#$%&#$%&1234', 9, [...$edifact, 142, 164]];
        yield 'the same, three left'           => ['#$%&#$%&#$', 10, [...$edifact, 124, 36, 37]];
        yield 'C40, Text, X12'                 => [
            "AIMAIMAIMaimaimaim\r*>\r*>",
            21,
            [230, 91, 11, 91, 11, 91, 11, 254, 239, 91, 11, 91, 11, 91, 11, 254, 238, 0, 43, 0, 43],
        ];
    }

    /** @param list<int> $codewords */
    #[DataProvider('examples')]
    public function testCodewords(string $data, int $capacity, array $codewords): void
    {
        $this->assertSame($codewords, self::codewords($data, $capacity));
    }

    /** @return iterable<string, array{int, int, list<int>}> the bytes, the codewords the symbol holds, the length written */
    static public function lengths(): iterable
    {
        yield 'one codeword'                   => [249, 251, [249]];
        yield 'two'                            => [251, 254, [250, 1]];
        yield 'the most'                       => [1555, 1558, [255, 55]];
        yield 'none, to the end of the symbol' => [250, 252, [0]];
    }

    /** @param list<int> $length */
    #[DataProvider('lengths')]
    public function testTheLengthOfARunOfBytes(int $count, int $capacity, array $length): void
    {
        $data = str_repeat("\xE9", $count);
        $codewords = self::codewords($data, $capacity);
        $this->assertSame(231, array_shift($codewords));

        $plain = [];
        foreach ($codewords as $i => $codeword) {
            $plain[] = ($codeword - 149 * ($i + 2) % 255 - 1 + 256) % 256;
        }
        $this->assertSame([...$length, ...unpack('C*', $data)], $plain);
    }

    public function testWhatComesBeforeTheData(): void
    {
        $sizes = Spec::sizes(Shape::Square, null, null);

        $this->assertSame([232, 142, 164], Encodation::fit('1234', true, false, $sizes)[1]);
        $this->assertSame([241, 27, 235, 74, 129], Encodation::fit("\xC9", false, true, $sizes)[1]);
        $this->assertSame([142, 164, 129], Encodation::fit('1234', false, true, $sizes)[1]);
    }

    public function testTheSmallestSizeThatHoldsTheDataIsUsed(): void
    {
        $sizes = Spec::sizes(Shape::Square, null, null);

        $this->assertSame(10, Encodation::fit('123456', false, false, $sizes)[0]->rows);
        $this->assertSame(12, Encodation::fit('1234567', false, false, $sizes)[0]->rows);
        $this->assertSame(12, Encodation::fit('123456', true, false, $sizes)[0]->rows);
    }

    /** @return list<int> */
    static private function codewords(string $data, int $capacity): array
    {
        return Encodation::fit($data, false, false, [new Size(10, 10, $capacity, 5, 1, 1, 1)])[1];
    }
}
