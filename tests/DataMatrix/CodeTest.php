<?php

declare(strict_types=1);

namespace Test\DataMatrix;

use Madorin\Barcode\DataMatrix\{Code, Shape};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodeTest extends TestCase
{

    /** @return iterable<string, array{int, int, int}> symbols written by zint: rows, columns, the digits that fill them */
    static public function fixtures(): iterable
    {
        yield '10x10'   => [10, 10, 6];
        yield '26x26'   => [26, 26, 88];
        yield '32x32'   => [32, 32, 124];
        yield '52x52'   => [52, 52, 408];
        yield '144x144' => [144, 144, 3116];
        yield '8x18'    => [8, 18, 10];
        yield '16x48'   => [16, 48, 98];
    }

    #[DataProvider('fixtures')]
    public function testTheMatrixIsTheKnownOne(int $rows, int $columns, int $digits): void
    {
        $code = Code::encode(self::digits($digits), $rows === $columns ? Shape::Square : Shape::Rectangle);
        $file = __DIR__ . '/../fixtures/datamatrix-' . $this->dataName() . '.txt';

        $this->assertSame($rows, $code->height);
        $this->assertSame($columns, $code->width);
        $this->assertSame(file($file, FILE_IGNORE_NEW_LINES), $code->rows);
    }

    public function testTheSizeAskedIsFilledWithPads(): void
    {
        $code = Code::encode('123456', rows: 16, columns: 48);

        $this->assertSame(48, $code->width);
        $this->assertSame(16, $code->height);
        $this->assertCount(16, $code->rows);
    }

    /** @return iterable<string, array{string, Shape}> the most of each kind of data */
    static public function limits(): iterable
    {
        yield 'bytes'                 => [self::highBytes(1555), Shape::Square];
        yield 'capitals'              => [str_repeat('A', 2335), Shape::Square];
        yield 'digits'                => [str_repeat('7', 3116), Shape::Square];
        yield 'bytes, rectangle'      => [self::highBytes(47), Shape::Rectangle];
        yield 'capitals, rectangle'   => [str_repeat('A', 72), Shape::Rectangle];
        yield 'digits, rectangle'     => [str_repeat('7', 98), Shape::Rectangle];
    }

    #[DataProvider('limits')]
    public function testTheLargestDataFits(string $data, Shape $shape): void
    {
        $this->assertSame($shape === Shape::Square ? 144 : 48, Code::encode($data, $shape)->width);
    }

    #[DataProvider('limits')]
    public function testOneCharacterMoreIsTooLong(string $data, Shape $shape): void
    {
        $this->expectException(\LengthException::class);
        $this->expectExceptionMessage($shape === Shape::Square ? '144 × 144' : '16 × 48');
        Code::encode($data . $data[0], $shape);
    }

    public function testDataThatDoesNotFitTheSizeAskedIsTooLong(): void
    {
        $this->expectException(\LengthException::class);
        $this->expectExceptionMessage('4 codewords, a symbol of 10 × 10 holds 3');
        Code::encode('abcd', rows: 10, columns: 10);
    }

    public function testDarkIsFalseOutsideTheSymbol(): void
    {
        $code = Code::encode('a');

        $this->assertTrue($code->dark(0, 0));
        $this->assertFalse($code->dark(-1, 0));
        $this->assertFalse($code->dark(0, $code->height));
    }

    /** @return iterable<string, array{array<string, int|bool>, string}> */
    static public function refusals(): iterable
    {
        yield 'rows alone'     => [['rows' => 16], 'must be given together, got only rows 16'];
        yield 'columns alone'  => [['columns' => 48], 'must be given together, got only columns 48'];
        yield 'no such size'   => [['rows' => 16, 'columns' => 32], 'must be one of 10 × 10, 12 × 12,'];
        yield 'a size on side' => [['rows' => 48, 'columns' => 16], 'got 48 × 16'];
        yield 'gs1 and eci'    => [['gs1' => true, 'eci' => true], 'gs1 and eci exclude each other'];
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
        Code::encode('', gs1: true);
    }

    static private function digits(int $count): string
    {
        return substr(str_repeat('1234567890', intdiv($count, 10) + 1), 0, $count);
    }

    /** Bytes above 127, for which Base 256 is the shortest. */
    static private function highBytes(int $count): string
    {
        $data = '';
        for ($i = 0; $i < $count; $i++) {
            $data .= chr(128 + $i * 37 % 128);
        }

        return $data;
    }
}
