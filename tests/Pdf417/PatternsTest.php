<?php

declare(strict_types=1);

namespace Test\Pdf417;

use Madorin\Barcode\Pdf417\Patterns;
use PHPUnit\Framework\TestCase;

final class PatternsTest extends TestCase
{

    public function testEveryPatternIsACharacterOfItsCluster(): void
    {
        $this->assertCount(3, Patterns::CLUSTERS);
        foreach (Patterns::CLUSTERS as $i => $patterns) {
            $this->assertCount(929, $patterns);
            $this->assertCount(929, array_unique($patterns));
            foreach ($patterns as $codeword => $pattern) {
                $bits = decbin($pattern);
                preg_match_all('/1+|0+/', $bits, $elements);
                $widths = array_map(strlen(...), $elements[0]);

                $this->assertSame(17, strlen($bits), "codeword $codeword");
                $this->assertCount(8, $widths, "codeword $codeword");
                $this->assertLessThanOrEqual(6, max($widths), "codeword $codeword");
                $this->assertSame($i * 3, ($widths[0] - $widths[2] + $widths[4] - $widths[6] + 9) % 9, "codeword $codeword");
            }
        }
    }
}
