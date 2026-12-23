<?php

declare(strict_types=1);

namespace Test;

use Madorin\Barcode\CheckDigit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CheckDigitTest extends TestCase
{

    /** @return iterable<string, array{string, string}> */
    static public function numbers(): iterable
    {
        yield 'EAN-13'             => ['400638133393', '1'];
        yield 'EAN-13, an ISBN'    => ['978030640615', '7'];
        yield 'EAN-13, a sum of 0' => ['000000000000', '0'];
        yield 'UPC-A'              => ['03600029145', '2'];
        yield 'EAN-8'              => ['9638507', '4'];
        yield 'EAN-8, check 0'     => ['1234567', '0'];
        yield 'GTIN-14'            => ['1540014128876', '3'];
        yield 'SSCC'               => ['37610425002123456', '9'];
    }

    #[DataProvider('numbers')]
    public function testTheDigitThatFollows(string $digits, string $expected): void
    {
        $this->assertSame($expected, CheckDigit::of($digits));
    }
}
