<?php

declare(strict_types=1);

namespace Test\Itf;

use Madorin\Barcode\Itf\Code;
use Madorin\Barcode\Label;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodeTest extends TestCase
{

    /** @return iterable<string, array{string, string}> symbols written by zint: the digits without the last, the elements */
    static public function fixtures(): iterable
    {
        foreach (file(__DIR__ . '/../fixtures/itf-14.txt', FILE_IGNORE_NEW_LINES) as $line) {
            [$digits, $elements] = explode(' ', $line);
            yield $digits => [$digits, $elements];
        }
    }

    /** zint draws a wide element three times a narrow one, so only which are wide can be compared. */
    #[DataProvider('fixtures')]
    public function testTheElementsAreTheKnownOnes(string $digits, string $elements): void
    {
        $bars = Code::encode($digits, addCheckDigit: true, bearerBars: false)->rows[0];
        preg_match_all('/1+|0+/', $bars, $runs);

        $this->assertSame($elements, strtr(implode(' ', array_map(strlen(...), $runs[0])), ['2' => 'n', '5' => 'W', ' ' => '']));
    }

    public function testTheLayout(): void
    {
        $code = Code::encode('15400141288763');
        $bars = Code::encode('15400141288763', bearerBars: false)->rows[0];
        $bearer = array_fill(0, 4, str_repeat('1', 241));

        $this->assertSame([241, 159, 20, 130], [$code->width, $code->height, $code->quietZone, $code->barHeight]);
        $this->assertSame([...$bearer, ...array_fill(0, 130, $bars), ...$bearer, ...array_fill(0, 21, str_repeat('0', 241))], $code->rows);
        $this->assertEquals([new Label('15400141288763', 0, 143, 241, 16)], $code->labels);
    }

    public function testWithoutBearerBarsEverythingGoesUp(): void
    {
        $code = Code::encode('15400141288763', barHeight: 20, bearerBars: false);

        $this->assertSame([...array_fill(0, 20, $code->rows[0]), ...array_fill(0, 21, str_repeat('0', 241))], $code->rows);
        $this->assertEquals([new Label('15400141288763', 0, 25, 241, 16)], $code->labels);
    }

    public function testWithoutTextNothingIsLeftUnderTheBearerBar(): void
    {
        $code = Code::encode('15400141288763', text: false);

        $this->assertSame([], $code->labels);
        $this->assertSame(array_slice(Code::encode('15400141288763')->rows, 0, 138), $code->rows);
    }

    public function testTheCheckDigitIsAddedOnlyWhenAsked(): void
    {
        $this->assertSame('15400141288763', Code::encode('15400141288763')->digits);
        $this->assertEquals(Code::encode('15400141288763'), Code::encode('1540014128876', addCheckDigit: true));
    }

    public function testDarkIsFalseOutsideTheSymbol(): void
    {
        $code = Code::encode('15400141288763');

        $this->assertTrue($code->dark(240, 0));
        $this->assertFalse($code->dark(241, 0));
        $this->assertFalse($code->dark(0, -1));
    }

    /** @return iterable<string, array{0: string, 1: string, 2?: array<string, int|bool>}> */
    static public function refusals(): iterable
    {
        $add = ['addCheckDigit' => true];
        yield 'no data'                   => ['', 'got no data'];
        yield 'an EAN-13'                 => ['4006381333931', 'an ITF-14 has 14 digits, got 13: put a 0 in front of an EAN-13, or ask for addCheckDigit'];
        yield 'a UPC-A'                   => ['036000291452', 'got 12: put zeros in front of a shorter GTIN'];
        yield '15 digits'                 => ['154001412887631', 'an ITF-14 has 14 digits, got 15'];
        yield 'a complete number, to add' => ['15400141288763', 'addCheckDigit takes the 13 digits before the check digit, got 14', $add];
        yield 'a wrong check digit'       => ['15400141288764', 'wrong check digit in 15400141288764: 4, expected 3'];
        yield 'a letter'                  => ['1540014128876X', 'only digits'];
        yield 'a newline at the end'      => ["15400141288763\n", 'only digits'];
        yield 'barHeight 19'              => ['15400141288763', 'barHeight must be 20–400 or null, got 19', ['barHeight' => 19]];
        yield 'barHeight 401'             => ['15400141288763', 'barHeight must be 20–400 or null, got 401', ['barHeight' => 401]];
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
