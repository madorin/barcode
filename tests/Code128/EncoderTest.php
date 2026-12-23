<?php

declare(strict_types=1);

namespace Test\Code128;

use Madorin\Barcode\Barcode;
use Madorin\Barcode\Code128\{Code, Encoder};
use PHPUnit\Framework\TestCase;

final class EncoderTest extends TestCase
{

    public function testEveryOptionReachesTheCode(): void
    {
        $options = ['gs1' => true, 'barHeight' => 200, 'text' => false];

        $this->assertEquals(Code::encode('10AB', ...$options), new Encoder(...$options)->encode('10AB'));
        $this->assertEquals(Code::encode('INV-0001'), new Encoder()->encode('INV-0001'));
        $this->assertEquals(new Encoder(...$options), Barcode::symbology('code128', ...$options));
    }

    public function testAWrongOptionIsRefusedWhenTheEncoderIsMade(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('barHeight must be 10–200 or null, got 9');
        new Encoder(barHeight: 9);
    }
}
