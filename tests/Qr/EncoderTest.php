<?php

declare(strict_types=1);

namespace Test\Qr;

use Madorin\Barcode\Qr\{Code, Encoder, Level};
use PHPUnit\Framework\TestCase;

final class EncoderTest extends TestCase
{

    public function testEveryOptionReachesTheCode(): void
    {
        $options = ['level' => Level::H, 'eci' => true, 'minVersion' => 3, 'maxVersion' => 9, 'mask' => 5];

        $this->assertEquals(Code::encode('Șase', ...$options), new Encoder(...$options)->encode('Șase'));
        $this->assertEquals(Code::encode('Șase'), new Encoder()->encode('Șase'));
    }

    public function testAWrongOptionIsRefusedWhenTheEncoderIsMade(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Encoder(mask: 9);
    }
}
