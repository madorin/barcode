<?php

declare(strict_types=1);

namespace Test\Aztec;

use Madorin\Barcode\Aztec\Code;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodeTest extends TestCase
{

    /** @return iterable<string, array{bool, int, int, int}> symbols written by zint: the format, the layers, the side, the digits */
    static public function fixtures(): iterable
    {
        yield 'compact-1' => [true, 1, 15, 12];
        yield 'compact-4' => [true, 4, 27, 100];
        yield 'full-2'    => [false, 2, 23, 40];
        yield 'full-9'    => [false, 9, 53, 400];
        yield 'full-23'   => [false, 23, 113, 2000];
    }

    #[DataProvider('fixtures')]
    public function testTheMatrixIsTheKnownOne(bool $compact, int $layers, int $side, int $digits): void
    {
        $code = Code::encode(substr(str_repeat('1234567890', 200), 0, $digits), compact: $compact, layers: $layers);
        $file = __DIR__ . '/../fixtures/aztec-' . $this->dataName() . '.txt';

        $this->assertSame([$side, $side], [$code->width, $code->height]);
        $this->assertSame([$compact, $layers], [$code->compact, $code->layers]);
        $this->assertSame(file($file, FILE_IGNORE_NEW_LINES), $code->rows);
    }

    /** @return iterable<string, array{string, int}> the most of each kind of data, the level */
    static public function limits(): iterable
    {
        yield 'digits'            => [str_repeat('7', 3832), 23];
        yield 'capitals'          => [str_repeat('A', 3067), 23];
        yield 'bytes'             => [self::highBytes(1914), 23];
        yield 'digits, level 5'   => [str_repeat('7', 4729), 5];
        yield 'capitals, level 5' => [str_repeat('A', 3784), 5];
        yield 'bytes, level 5'    => [self::highBytes(2360), 5];
    }

    #[DataProvider('limits')]
    public function testTheLargestDataFits(string $data, int $level): void
    {
        $code = Code::encode($data, $level);

        $this->assertSame([151, 32, $level], [$code->width, $code->layers, $code->level]);
    }

    #[DataProvider('limits')]
    public function testOneCharacterMoreIsTooLong(string $data, int $level): void
    {
        $this->expectException(\LengthException::class);
        $this->expectExceptionMessage("a full symbol of 151 × 151 at level $level holds");
        Code::encode($data . $data[0], $level);
    }

    public function testPairsAreDenserThanDigits(): void
    {
        $this->assertSame(32, Code::encode(str_repeat('. ', 3065))->layers);
    }

    public function testDataThatDoesNotFitTheSizeAskedIsTooLong(): void
    {
        $this->expectException(\LengthException::class);
        $this->expectExceptionMessage('11 codewords, a compact symbol of 15 × 15 at level 23 holds 10');
        Code::encode('ABCDEFGHIJKLM', compact: true, layers: 1);
    }

    public function testDarkIsFalseOutsideTheSymbol(): void
    {
        $code = Code::encode('a');

        $this->assertTrue($code->dark(7, 7));
        $this->assertFalse($code->dark(-1, 0));
        $this->assertFalse($code->dark(0, $code->height));
    }

    /** @return iterable<string, array{array<string, int|bool>, string}> */
    static public function refusals(): iterable
    {
        yield 'level 4'           => [['level' => 4], 'level must be 5–95, got 4'];
        yield 'level 96'          => [['level' => 96], 'level must be 5–95, got 96'];
        yield 'layers 0'          => [['layers' => 0], 'layers must be 1–32 or null, got 0'];
        yield 'layers 33'         => [['layers' => 33], 'layers must be 1–32 or null, got 33'];
        yield 'compact, layers 5' => [['compact' => true, 'layers' => 5], 'layers must be 1–4 or null when compact, got 5'];
    }

    /** @param array<string, int|bool> $options */
    #[DataProvider('refusals')]
    public function testRefusals(array $options, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        Code::encode('a', ...$options);
    }

    public function testNoDataIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Code::encode('');
    }

    /** Bytes above 127, which only a run of bytes can write. */
    static private function highBytes(int $count): string
    {
        $data = '';
        for ($i = 0; $i < $count; $i++) {
            $data .= chr(128 + $i * 37 % 128);
        }

        return $data;
    }
}
