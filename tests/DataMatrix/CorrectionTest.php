<?php

declare(strict_types=1);

namespace Test\DataMatrix;

use Madorin\Barcode\DataMatrix\{Correction, Spec};
use PHPUnit\Framework\TestCase;

final class CorrectionTest extends TestCase
{

    public function testThePublishedExample(): void
    {
        $this->assertSame([114, 25, 5, 88, 102], Correction::codewords([142, 164, 186], 5, 1));
    }

    public function testEveryBlockOfEverySizeIsAMultipleOfTheGenerator(): void
    {
        foreach (array_merge(...array_values(Spec::SIZES)) as [$rows, $columns, $count, $correction, $blocks]) {
            $data = array_map(fn (int $i) => ($i * 37 + 11) % 256, range(0, $count - 1));
            $codewords = Correction::codewords($data, $correction, $blocks);
            $this->assertTrue(array_is_list($codewords));
            $this->assertCount($correction, $codewords);

            for ($block = 0; $block < $blocks; $block++) {
                $inBlock = fn (int $i) => $i % $blocks === $block;
                $part = [
                    ...array_filter($data, $inBlock, ARRAY_FILTER_USE_KEY),
                    ...array_filter($codewords, $inBlock, ARRAY_FILTER_USE_KEY),
                ];
                $root = 1;
                for ($i = 1; $i <= intdiv($correction, $blocks); $i++) {
                    $root = self::multiply($root, 2);
                    $value = array_reduce($part, fn (int $sum, int $c) => self::multiply($sum, $root) ^ $c, 0);
                    $this->assertSame(0, $value, "$rows × $columns, block $block, root $i");
                }
            }
        }
    }

    /** By shifts and additions, unlike the tables of the library. */
    static private function multiply(int $x, int $y): int
    {
        $product = 0;
        for (; $y > 0; $y >>= 1) {
            $product ^= $y & 1 ? $x : 0;
            $x = $x << 1 ^ ($x & 0x80 ? 0x12D : 0);
        }

        return $product;
    }
}
