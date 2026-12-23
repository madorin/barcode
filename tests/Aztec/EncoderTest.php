<?php

declare(strict_types=1);

namespace Test\Aztec;

use Madorin\Barcode\Aztec\{Code, Encoder};
use Madorin\Barcode\Barcode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EncoderTest extends TestCase
{

    /** @return iterable<string, array{array<string, mixed>}> */
    static public function options(): iterable
    {
        yield 'none'          => [[]];
        yield 'level and eci' => [['level' => 50, 'eci' => true]];
        yield 'the size'      => [['compact' => false, 'layers' => 3]];
    }

    /** @param array<string, mixed> $options */
    #[DataProvider('options')]
    public function testEveryOptionReachesTheCode(array $options): void
    {
        $this->assertEquals(Code::encode('Șase', ...$options), new Encoder(...$options)->encode('Șase'));
        $this->assertEquals(new Encoder(...$options), Barcode::symbology('aztec', ...$options));
    }

    public function testAWrongOptionIsRefusedWhenTheEncoderIsMade(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('level must be 5–95, got 0');
        new Encoder(level: 0);
    }
}
