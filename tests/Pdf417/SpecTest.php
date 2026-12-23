<?php

declare(strict_types=1);

namespace Test\Pdf417;

use Madorin\Barcode\Pdf417\Spec;
use PHPUnit\Framework\TestCase;

final class SpecTest extends TestCase
{

    public function testTheLevelIsTheOneTheStandardRecommends(): void
    {
        $levels = [1 => 2, 40 => 2, 41 => 3, 160 => 3, 161 => 4, 320 => 4, 321 => 5, 863 => 5];
        foreach ($levels as $count => $level) {
            $this->assertSame($level, Spec::recommendedLevel($count), "$count codewords");
        }

        $this->expectException(\LengthException::class);
        $this->expectExceptionMessage('a lower level can be asked for');
        Spec::recommendedLevel(864);
    }

    public function testEveryAmountOfDataHasAShapeWithinTheLimits(): void
    {
        for ($count = 1; $count <= 925; $count++) {
            [$columns, $rows] = Spec::shape($count, 0, null, null, 3);
            $this->assertGreaterThanOrEqual($count + 3, $columns * $rows);
            $this->assertLessThanOrEqual(928, $columns * $rows);
            $this->assertGreaterThanOrEqual(3, $rows);
            $this->assertLessThanOrEqual(90, $rows);
        }
    }

    public function testThePickedShapeIsAboutTwiceAsWideAsHigh(): void
    {
        foreach ([[100, 3], [400, 3], [100, 6]] as [$count, $rowHeight]) {
            [$columns, $rows] = Spec::shape($count, 4, null, null, $rowHeight);
            $this->assertEqualsWithDelta(0.5, ($rows * $rowHeight + 4) / (17 * $columns + 73), 0.06);
        }
    }

    public function testWhatIsAskedIsKept(): void
    {
        $this->assertSame([9, 4], Spec::shape(20, 2, 9, null, 3));
        $this->assertSame([9, 3], Spec::shape(1, 2, 9, null, 3));
        $this->assertSame([3, 10], Spec::shape(20, 2, null, 10, 3));
        $this->assertSame([9, 10], Spec::shape(20, 2, 9, 10, 3));
    }

    public function testDataThatDoesNotFitWhatIsAskedIsTooLong(): void
    {
        $this->assertSame([1, 90], Spec::shape(81, 2, 1, null, 3));

        $this->expectException(\LengthException::class);
        $this->expectExceptionMessage('82 codewords, a symbol of 1 columns at level 2 holds 81');
        Spec::shape(82, 2, 1, null, 3);
    }
}
