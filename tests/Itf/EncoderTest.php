<?php

declare(strict_types=1);

namespace Test\Itf;

use Madorin\Barcode\Barcode;
use Madorin\Barcode\Itf\{Code, Encoder};
use PHPUnit\Framework\TestCase;

final class EncoderTest extends TestCase
{

    public function testEveryOptionReachesTheCode(): void
    {
        $options = ['addCheckDigit' => true, 'barHeight' => 400, 'bearerBars' => false, 'text' => false];

        $this->assertEquals(Code::encode('1540014128876', ...$options), new Encoder(...$options)->encode('1540014128876'));
        $this->assertEquals(Code::encode('15400141288763'), new Encoder()->encode('15400141288763'));
        $this->assertEquals(new Encoder(...$options), Barcode::symbology('itf14', ...$options));
    }

    public function testAWrongOptionIsRefusedWhenTheEncoderIsMade(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('barHeight must be 20–400 or null, got 19');
        new Encoder(barHeight: 19);
    }
}
