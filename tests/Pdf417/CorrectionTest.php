<?php

declare(strict_types=1);

namespace Test\Pdf417;

use Madorin\Barcode\Pdf417\Correction;
use PHPUnit\Framework\TestCase;

final class CorrectionTest extends TestCase
{

    public function testTheExampleOfAnnexQ(): void
    {
        $this->assertSame([452, 327, 657, 619], Correction::codewords([5, 453, 178, 121, 239], 1));
    }

    public function testDataAndCorrectionAreAMultipleOfTheGeneratorAtEveryLevel(): void
    {
        for ($level = 0; $level <= 8; $level++) {
            $count = 2 << $level;
            $data = array_fill(0, 928 - $count, 928);
            $codewords = [...$data, ...Correction::codewords($data, $level)];
            $this->assertCount(928, $codewords);

            $root = 1;
            for ($i = 1; $i <= $count; $i++) {
                $root = $root * 3 % 929;
                $value = array_reduce($codewords, fn (int $sum, int $c) => ($sum * $root + $c) % 929, 0);
                $this->assertSame(0, $value, "level $level, root $i");
            }
        }
    }
}
