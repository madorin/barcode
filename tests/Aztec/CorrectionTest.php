<?php

declare(strict_types=1);

namespace Test\Aztec;

use Madorin\Barcode\Aztec\Correction;
use PHPUnit\Framework\TestCase;

final class CorrectionTest extends TestCase
{

    /** Bits of a codeword => the polynomial of the field. */
    private const array FIELDS = [4 => 0x13, 6 => 0x43, 8 => 0x12D, 10 => 0x409, 12 => 0x1069];

    public function testDataAndCorrectionAreAMultipleOfTheGeneratorInEveryField(): void
    {
        foreach ([[4, 2, 5], [4, 4, 6], [6, 40, 6], [6, 17, 31], [8, 100, 140], [10, 600, 383], [12, 600, 383], [12, 20, 300]] as [$bits, $length, $count]) {
            $data = array_map(fn (int $i) => ($i * 1237 + 11) % (1 << $bits), range(0, $length - 1));
            $codewords = Correction::codewords($data, $count, $bits);
            $this->assertCount($count, $codewords);

            $root = 1;
            for ($i = 1; $i <= $count; $i++) {
                $root = self::multiply($root, 2, $bits);
                $value = array_reduce([...$data, ...$codewords], fn (int $sum, int $c) => self::multiply($sum, $root, $bits) ^ $c, 0);
                $this->assertSame(0, $value, "$bits bits, $count codewords, root $i");
            }
        }
    }

    /** By shifts and additions, unlike the tables of the library. */
    static private function multiply(int $x, int $y, int $bits): int
    {
        $product = 0;
        for (; $y > 0; $y >>= 1) {
            $product ^= $y & 1 ? $x : 0;
            $x <<= 1;
            $x ^= $x >> $bits ? self::FIELDS[$bits] : 0;
        }

        return $product;
    }
}
