<?php

declare(strict_types=1);

namespace Test\Ean;

use Madorin\Barcode\Barcode;
use Madorin\Barcode\Ean\{Code, Encoder};
use PHPUnit\Framework\TestCase;

final class EncoderTest extends TestCase
{

    public function testEveryOptionReachesTheCode(): void
    {
        $options = ['addCheckDigit' => true, 'barHeight' => 30, 'text' => false];

        $this->assertEquals(Code::encode('400638133393', ...$options), new Encoder(...$options)->encode('400638133393'));
        $this->assertEquals(Code::encode('4006381333931'), new Encoder()->encode('4006381333931'));
        $this->assertEquals(new Encoder(...$options), Barcode::symbology('ean', ...$options));
    }

    public function testAWrongOptionIsRefusedWhenTheEncoderIsMade(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('barHeight must be 10–200 or null, got 9');
        new Encoder(barHeight: 9);
    }
}
