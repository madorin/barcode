<?php

declare(strict_types=1);

namespace Test\Code128;

use Madorin\Barcode\Code128\Code;
use Madorin\Barcode\Label;
use Madorin\Barcode\Render\Svg;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodeTest extends TestCase
{

    /** @return iterable<string, array{string, bool, string}> symbols written by zint: the data, whether it is GS1, the bars */
    static public function fixtures(): iterable
    {
        foreach (['code-128' => false, 'gs1-128' => true] as $name => $gs1) {
            foreach (file(__DIR__ . "/../fixtures/$name.txt", FILE_IGNORE_NEW_LINES) as $line) {
                [$data, $bars] = explode(' ', $line);
                yield "$name, $data" => [hex2bin($data), $gs1, $bars];
            }
        }
    }

    #[DataProvider('fixtures')]
    public function testTheBarsAreTheKnownOnes(string $data, bool $gs1, string $bars): void
    {
        $this->assertSame($bars, Code::encode($data, $gs1)->rows[0]);
    }

    public function testTheLayout(): void
    {
        $code = Code::encode('INV-0001');

        $this->assertSame([112, 61, 10, 50], [$code->width, $code->height, $code->quietZone, $code->barHeight]);
        $this->assertSame([...array_fill(0, 50, $code->rows[0]), ...array_fill(0, 11, str_repeat('0', 112))], $code->rows);
        $this->assertEquals([new Label('INV-0001', 28, 51, 56, 8)], $code->labels);
        $this->assertSame('INV-0001', $code->text);
    }

    public function testAGs1128IsHigherAndShowsItsFields(): void
    {
        $code = Code::encode("01095011015300031726063010AB-123\x1D21456", gs1: true);
        $text = '(01)09501101530003(17)260630(10)AB-123(21)456';

        $this->assertSame([76, 65, $text], [$code->height, $code->barHeight, $code->text]);
        $this->assertSame($text, $code->labels[0]->text);
        $this->assertSame($text, Code::encode("01095011015300031726063010AB-123\x1D21456", gs1: true, text: false)->text);
    }

    public function testWithoutTextThereAreOnlyTheBars(): void
    {
        $code = Code::encode('INV-0001', barHeight: 10, text: false);

        $this->assertSame([], $code->labels);
        $this->assertSame(array_fill(0, 10, Code::encode('INV-0001')->rows[0]), $code->rows);
        $this->assertSame('INV-0001', $code->text);
    }

    public function testALongNumberIsNarrowedToTheBars(): void
    {
        $code = Code::encode(str_repeat('0123456789', 4));

        $this->assertSame(255, $code->width);
        $this->assertEquals([new Label($code->text, 0, 51, 255, 8)], $code->labels);
    }

    public function testAControlCharacterIsShownAsASpace(): void
    {
        $code = Code::encode("a\tb\x7Fc");

        $this->assertSame('a b c', $code->text);
        $this->assertStringStartsWith('<svg', new Svg()->render($code));
    }

    public function testDarkIsFalseOutsideTheSymbol(): void
    {
        $code = Code::encode('A');

        $this->assertTrue($code->dark(0, 0));
        $this->assertFalse($code->dark(-1, 0));
        $this->assertFalse($code->dark(0, $code->height));
    }

    /** @return iterable<string, array{0: string, 1: string, 2?: array<string, int|bool>}> */
    static public function refusals(): iterable
    {
        yield 'no data'       => ['', 'no data'];
        yield 'not ASCII'     => ['é', 'only from ASCII; for other characters take a 2D code'];
        yield 'GS1 fields'    => ['0195011', "the GS1 field 01 takes 14 digits, got '95011'", ['gs1' => true, 'text' => false]];
        yield 'barHeight 9'   => ['A', 'barHeight must be 10–200 or null, got 9', ['barHeight' => 9]];
        yield 'barHeight 201' => ['A', 'barHeight must be 10–200 or null, got 201', ['barHeight' => 201]];
    }

    /** @param array<string, int|bool> $options */
    #[DataProvider('refusals')]
    public function testRefusals(string $data, string $message, array $options = []): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        Code::encode($data, ...$options);
    }

    public function testAGs1128IsShorter(): void
    {
        $this->assertSame(48, strlen(Code::encode('10' . str_repeat('a', 46), gs1: true)->text) - 2);

        $this->expectException(\LengthException::class);
        $this->expectExceptionMessage('data too long: 49 characters, a GS1-128 holds 48');
        Code::encode('10' . str_repeat('a', 47), gs1: true);
    }

    public function testDataTooLongIsRefused(): void
    {
        $this->assertSame(80, strlen(Code::encode(str_repeat('a', 80))->text));

        $this->expectException(\LengthException::class);
        $this->expectExceptionMessage('data too long: 81 characters, a Code 128 holds 80');
        Code::encode(str_repeat('a', 81));
    }
}
