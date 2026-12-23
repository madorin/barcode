<?php

declare(strict_types=1);

namespace Test\Pdf417;

use Madorin\Barcode\Barcode;
use Madorin\Barcode\Pdf417\{Code, Encoder};
use PHPUnit\Framework\TestCase;

final class EncoderTest extends TestCase
{

    public function testEveryOptionReachesTheCode(): void
    {
        $options = ['level' => 4, 'eci' => true, 'columns' => 5, 'rows' => 12, 'rowHeight' => 4];

        $this->assertEquals(Code::encode('Șase', ...$options), new Encoder(...$options)->encode('Șase'));
        $this->assertEquals(Code::encode('Șase'), new Encoder()->encode('Șase'));
        $this->assertEquals(new Encoder(...$options), Barcode::symbology('pdf417', ...$options));
    }

    public function testAWrongOptionIsRefusedWhenTheEncoderIsMade(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Encoder(level: 9);
    }
}
