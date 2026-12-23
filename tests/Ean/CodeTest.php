<?php

declare(strict_types=1);

namespace Test\Ean;

use Madorin\Barcode\Ean\Code;
use Madorin\Barcode\Label;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodeTest extends TestCase
{

    /** @return iterable<string, array{string, string}> symbols written by zint: the digits without the last, the bars */
    static public function fixtures(): iterable
    {
        foreach (['ean-13', 'upc-a', 'ean-8'] as $name) {
            foreach (file(__DIR__ . "/../fixtures/$name.txt", FILE_IGNORE_NEW_LINES) as $line) {
                [$digits, $bars] = explode(' ', $line);
                yield "$name, $digits" => [$digits, $bars];
            }
        }
    }

    #[DataProvider('fixtures')]
    public function testTheBarsAreTheKnownOnes(string $digits, string $bars): void
    {
        $code = Code::encode($digits, addCheckDigit: true);

        $this->assertSame(strlen($bars), $code->width);
        $this->assertSame($bars, $code->rows[0]);
    }

    public function testTheLayoutOfAnEan13(): void
    {
        $code = Code::encode('4006381333931');
        $guards = '101' . str_repeat('0', 42) . '01010' . str_repeat('0', 42) . '101';

        $this->assertSame([95, 79, 11, 70], [$code->width, $code->height, $code->quietZone, $code->barHeight]);
        $this->assertSame(
            [...array_fill(0, 70, $code->rows[0]), ...array_fill(0, 5, $guards), ...array_fill(0, 4, str_repeat('0', 95))],
            $code->rows,
        );
        $this->assertEquals(
            [new Label('4', -9, 71, 7, 8), new Label('006381', 3, 71, 42, 8), new Label('333931', 50, 71, 42, 8)],
            $code->labels,
        );
    }

    public function testTheLayoutOfAUpcA(): void
    {
        $code = Code::encode('036000291452');
        $bars = $code->rows[0];
        $guards = substr($bars, 0, 10) . str_repeat('0', 35) . '01010' . str_repeat('0', 35) . substr($bars, -10);

        $this->assertSame([95, 79, 9, 70], [$code->width, $code->height, $code->quietZone, $code->barHeight]);
        $this->assertSame(
            [...array_fill(0, 70, $bars), ...array_fill(0, 5, $guards), ...array_fill(0, 4, str_repeat('0', 95))],
            $code->rows,
        );
        $this->assertEquals(
            [new Label('0', -9, 74, 4, 5), new Label('36000', 10, 71, 35, 8), new Label('29145', 50, 71, 35, 8), new Label('2', 100, 74, 4, 5)],
            $code->labels,
        );
    }

    public function testAnEan13ThatBeginsWith0IsNotTurnedIntoAUpcA(): void
    {
        $this->assertSame('0036000291452', Code::encode('0036000291452')->digits);
    }

    public function testTheLayoutOfAnEan8(): void
    {
        $code = Code::encode('96385074', barHeight: 20);
        $guards = '101' . str_repeat('0', 28) . '01010' . str_repeat('0', 28) . '101';

        $this->assertSame([67, 29, 7, 20], [$code->width, $code->height, $code->quietZone, $code->barHeight]);
        $this->assertSame(
            [...array_fill(0, 20, $code->rows[0]), ...array_fill(0, 5, $guards), ...array_fill(0, 4, str_repeat('0', 67))],
            $code->rows,
        );
        $this->assertEquals([new Label('9638', 3, 21, 28, 8), new Label('5074', 36, 21, 28, 8)], $code->labels);
        $this->assertSame(56, Code::encode('96385074')->barHeight);
    }

    public function testWithoutTextTheGuardsStayLong(): void
    {
        $code = Code::encode('4006381333931', text: false);

        $this->assertSame([], $code->labels);
        $this->assertSame(array_slice(Code::encode('4006381333931')->rows, 0, 75), $code->rows);
        $this->assertSame(75, $code->height);
    }

    public function testTheCheckDigitIsAddedOnlyWhenAsked(): void
    {
        $this->assertSame('4006381333931', Code::encode('4006381333931')->digits);
        $this->assertEquals(Code::encode('4006381333931'), Code::encode('400638133393', addCheckDigit: true));
        $this->assertEquals(Code::encode('036000291452'), Code::encode('03600029145', addCheckDigit: true));
        $this->assertEquals(Code::encode('96385074'), Code::encode('9638507', addCheckDigit: true));
    }

    public function testDarkIsFalseOutsideTheSymbol(): void
    {
        $code = Code::encode('96385074');

        $this->assertTrue($code->dark(0, 0));
        $this->assertFalse($code->dark(-1, 0));
        $this->assertFalse($code->dark(0, $code->height));
    }

    /** @return iterable<string, array{0: string, 1: string, 2?: array<string, int|bool>}> */
    static public function refusals(): iterable
    {
        $add = ['addCheckDigit' => true];
        yield 'no data'                    => ['', 'got no data'];
        yield '11 digits'                  => ['36000291452', 'got 11: ask for addCheckDigit if the last one is missing, or put back a leading 0 that was lost'];
        yield '7 digits'                   => ['9638507', 'got 7: ask for addCheckDigit'];
        yield '14 digits'                  => ['04006381333931', 'an EAN has 13 or 8 digits and a UPC-A 12, got 14'];
        yield 'a complete number, to add'  => ['4006381333931', 'takes the 12 digits of an EAN-13, the 11 of a UPC-A or the 7 of an EAN-8, got 13', $add];
        yield '10 digits, to add'          => ['0360002914', 'or the 7 of an EAN-8, got 10', $add];
        yield 'a wrong check digit'        => ['4006381333932', 'wrong check digit in 4006381333932: 2, expected 1'];
        yield 'an EAN-13 without its own'  => ['400638133393', '3, expected 0; another digit may be the wrong one; if it is an EAN-13 without its check digit, ask for addCheckDigit'];
        yield 'two digits swapped, EAN-8'  => ['69385074', 'wrong check digit'];
        yield 'a letter'                   => ['400638133393X', 'only digits'];
        yield 'hyphens'                    => ['978-0-306-40615-7', 'only digits'];
        yield 'a newline at the end'       => ["4006381333931\n", 'only digits'];
        yield 'digits that are not ASCII'  => ['٤٠٠٦٣٨١', 'only digits', $add];
        yield 'barHeight 9'                => ['96385074', 'barHeight must be 10–200 or null, got 9', ['barHeight' => 9]];
        yield 'barHeight 201'              => ['96385074', 'barHeight must be 10–200 or null, got 201', ['barHeight' => 201]];
    }

    /** @param array<string, int|bool> $options */
    #[DataProvider('refusals')]
    public function testRefusals(string $data, string $message, array $options = []): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        Code::encode($data, ...$options);
    }
}
