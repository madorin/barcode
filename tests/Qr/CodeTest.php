<?php

declare(strict_types=1);

namespace Test\Qr;

use Madorin\Barcode\Qr\{Code, Level};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodeTest extends TestCase
{

    /** @return iterable<string, array{string, Level, int}> matrices written by another encoder */
    static public function fixtures(): iterable
    {
        yield 'numeric-1'      => ['01234567', Level::M, 1];
        yield 'alphanumeric-2' => ['HTTPS://EXAMPLE.COM/INV-1', Level::M, 2];
        yield 'byte-7'         => [str_repeat('Factură fiscală nr. 42 — Șase ', 3) . 'Total: 100', Level::M, 7];
        yield 'byte-40'        => [substr(str_repeat('https://example.com/invoice/0123456789?sum=1.00&', 70), 0, 2953), Level::L, 40];
    }

    #[DataProvider('fixtures')]
    public function testTheMatrixIsTheKnownOne(string $text, Level $level, int $version): void
    {
        $code = Code::encode($text, $level);
        $file = __DIR__ . '/../fixtures/' . $this->dataName() . '.txt';

        $this->assertSame($version, $code->version);
        $this->assertSame(17 + 4 * $version, $code->width);
        $this->assertSame($code->width, $code->height);
        $this->assertSame(file($file, FILE_IGNORE_NEW_LINES), $code->rows);
    }

    /** @return iterable<string, array{Level, int}> the two bits the standard gives each level */
    static public function levels(): iterable
    {
        yield 'L' => [Level::L, 1];
        yield 'M' => [Level::M, 0];
        yield 'Q' => [Level::Q, 3];
        yield 'H' => [Level::H, 2];
    }

    #[DataProvider('levels')]
    public function testTheFormatInformationNamesTheLevelAndTheMask(Level $level, int $levelBits): void
    {
        $cells = [[8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8], [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8]];
        for ($mask = 0; $mask < 8; $mask++) {
            $code = Code::encode('format', $level, mask: $mask);
            $bits = 0;
            foreach ($cells as $i => [$x, $y]) {
                $bits |= (int) $code->dark($x, $y) << $i;
            }

            $this->assertSame($levelBits << 3 | $mask, ($bits ^ 0x5412) >> 10);
        }
    }

    /** @return iterable<string, array{Level, int}> */
    static public function byteLimits(): iterable
    {
        yield 'L' => [Level::L, 2953];
        yield 'M' => [Level::M, 2331];
        yield 'Q' => [Level::Q, 1663];
        yield 'H' => [Level::H, 1273];
    }

    #[DataProvider('byteLimits')]
    public function testTheLargestByteTextFitsVersion40(Level $level, int $bytes): void
    {
        $this->assertSame(40, Code::encode(str_repeat('a', $bytes), $level)->version);
    }

    #[DataProvider('byteLimits')]
    public function testOneByteMoreIsTooLong(Level $level, int $bytes): void
    {
        $this->expectException(\LengthException::class);
        Code::encode(str_repeat('a', $bytes + 1), $level);
    }

    public function testDigitsThatFillTheSymbolExactlyFit(): void
    {
        $this->assertSame(40, Code::encode(str_repeat('7', 7089), Level::L)->version);

        $this->expectException(\LengthException::class);
        Code::encode(str_repeat('7', 7090), Level::L);
    }

    public function testTheSmallestVersionThatFitsIsUsed(): void
    {
        $this->assertSame(1, Code::encode('a')->version);
        $this->assertSame(5, Code::encode('a', minVersion: 5)->version);
        $this->assertSame(2, Code::encode(str_repeat('a', 15))->version);
    }

    public function testATooNarrowRangeIsTooLong(): void
    {
        $this->expectException(\LengthException::class);
        Code::encode(str_repeat('a', 15), maxVersion: 1);
    }

    public function testAForcedMaskIsApplied(): void
    {
        $chosen = Code::encode('forced');
        $other = ($chosen->mask + 1) % 8;
        $forced = Code::encode('forced', mask: $other);

        $this->assertSame($other, $forced->mask);
        $this->assertNotSame($chosen->rows, $forced->rows);
    }

    public function testDarkIsFalseOutsideTheSymbol(): void
    {
        $code = Code::encode('a');

        $this->assertTrue($code->dark(0, 0));
        $this->assertFalse($code->dark(-1, 0));
        $this->assertFalse($code->dark(0, $code->height));
    }

    /** @return iterable<string, array{callable(): Code}> */
    static public function refusals(): iterable
    {
        yield 'minVersion 0'              => [fn () => Code::encode('a', minVersion: 0)];
        yield 'maxVersion 41'             => [fn () => Code::encode('a', maxVersion: 41)];
        yield 'maxVersion under minVersion' => [fn () => Code::encode('a', minVersion: 5, maxVersion: 4)];
        yield 'mask 8'                    => [fn () => Code::encode('a', mask: 8)];
        yield 'mask -1'                   => [fn () => Code::encode('a', mask: -1)];
        yield 'not a segment'             => [fn () => Code::of(['a'])];
    }

    /** @param callable(): Code $make */
    #[DataProvider('refusals')]
    public function testRefusals(callable $make): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $make();
    }
}
