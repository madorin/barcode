<?php

declare(strict_types=1);

namespace Test\DataMatrix;

use Madorin\Barcode\DataMatrix\{Shape, Size, Spec};
use PHPUnit\Framework\TestCase;

final class SpecTest extends TestCase
{

    public function testTheCodewordsOfEverySizeFillItsRegions(): void
    {
        $this->assertCount(24, Spec::SIZES['square']);
        $this->assertCount(6, Spec::SIZES['rectangle']);
        foreach (Spec::SIZES as $sizes) {
            $before = 0;
            foreach ($sizes as [$rows, $columns, $data, $correction, $blocks, $down, $across]) {
                $modules = ($rows - 2 * $down) * ($columns - 2 * $across);

                $this->assertSame(0, $rows % $down + $columns % $across, "$rows × $columns");
                $this->assertSame(intdiv($modules, 8), $data + $correction, "$rows × $columns");
                $this->assertSame(0, $correction % $blocks, "$rows × $columns");
                $this->assertGreaterThan($before, $data, "$rows × $columns");
                $before = $data;
            }
        }
    }

    public function testTheSizeAskedDecidesTheShape(): void
    {
        $this->assertEquals([new Size(16, 48, 49, 28, 1, 1, 2)], Spec::sizes(Shape::Square, 16, 48));
        $this->assertCount(6, Spec::sizes(Shape::Rectangle, null, null));
    }
}
