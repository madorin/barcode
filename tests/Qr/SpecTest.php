<?php

declare(strict_types=1);

namespace Test\Qr;

use Madorin\Barcode\Qr\{Level, Spec};
use PHPUnit\Framework\TestCase;

final class SpecTest extends TestCase
{

    public function testDataCodewordsAtTheEndsOfTheRange(): void
    {
        $this->assertSame(19, Spec::dataCodewords(1, Level::L));
        $this->assertSame(9, Spec::dataCodewords(1, Level::H));
        $this->assertSame(2956, Spec::dataCodewords(40, Level::L));
        $this->assertSame(2334, Spec::dataCodewords(40, Level::M));
        $this->assertSame(1666, Spec::dataCodewords(40, Level::Q));
        $this->assertSame(1276, Spec::dataCodewords(40, Level::H));
    }

    public function testAlignmentCentres(): void
    {
        $this->assertSame([], Spec::alignment(1));
        $this->assertSame([6, 18], Spec::alignment(2));
        $this->assertSame([6, 22, 38], Spec::alignment(7));
        $this->assertSame([6, 34, 60, 86, 112, 138], Spec::alignment(32));
        $this->assertSame([6, 30, 58, 86, 114, 142, 170], Spec::alignment(40));
    }
}
