<?php

declare(strict_types=1);

namespace Test\Code39;

use Madorin\Barcode\Code39\Code;
use Madorin\Barcode\Label;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodeTest extends TestCase
{

    /** @return iterable<string, array{string, string}> symbols written by zint, all 43 characters: the data, the elements */
    static public function fixtures(): iterable
    {
        foreach (file(__DIR__ . '/../fixtures/code-39.txt', FILE_IGNORE_NEW_LINES) as $line) {
            [$data, $elements] = explode(' ', $line);
            yield $data => [hex2bin($data), $elements];
        }
    }

    /** zint draws a wide element twice a narrow one, so only which are wide can be compared. */
    #[DataProvider('fixtures')]
    public function testTheElementsAreTheKnownOnes(string $data, string $elements): void
    {
        preg_match_all('/1+|0+/', Code::encode($data)->rows[0], $runs);

        $this->assertSame($elements, strtr(implode(' ', array_map(strlen(...), $runs[0])), ['1' => 'n', '3' => 'W', ' ' => '']));
    }

    public function testTheLayout(): void
    {
        $code = Code::encode('INV-0001');

        $this->assertSame([159, 59, 10, 50], [$code->width, $code->height, $code->quietZone, $code->barHeight]);
        $this->assertSame([...array_fill(0, 50, $code->rows[0]), ...array_fill(0, 9, str_repeat('0', 159))], $code->rows);
        $this->assertEquals([new Label('INV-0001', 51, 51, 56, 8)], $code->labels);
    }

    public function testWithoutTextThereAreOnlyTheBars(): void
    {
        $code = Code::encode('INV-0001', barHeight: 10, text: false);

        $this->assertSame([], $code->labels);
        $this->assertSame(array_fill(0, 10, Code::encode('INV-0001')->rows[0]), $code->rows);
        $this->assertSame('INV-0001', $code->text);
    }

    public function testTheCheckCharacterIsAddedToTheBarsAndToTheText(): void
    {
        $this->assertSame('12345/ABCDE', Code::encode('12345/ABCDE')->text);
        $this->assertEquals(Code::encode('12345/ABCDET'), Code::encode('12345/ABCDE', addCheckCharacter: true));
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
        yield 'no data'              => ['', 'the space and - . $ / + %, got no data'];
        yield 'a small letter'       => ['INV-0001a', 'no small letters: write them as capitals or take Code 128'];
        yield 'an asterisk'          => ['*A*', 'Code 39 has only 0–9, A–Z'];
        yield 'not ASCII'            => ['É', 'Code 39 has only 0–9, A–Z'];
        yield 'a newline at the end' => ["A\n", 'Code 39 has only 0–9, A–Z'];
        yield 'barHeight 9'          => ['A', 'barHeight must be 10–200 or null, got 9', ['barHeight' => 9]];
        yield 'barHeight 201'        => ['A', 'barHeight must be 10–200 or null, got 201', ['barHeight' => 201]];
    }

    /** @param array<string, int|bool> $options */
    #[DataProvider('refusals')]
    public function testRefusals(string $data, string $message, array $options = []): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        Code::encode($data, ...$options);
    }

    public function testDataTooLongIsRefused(): void
    {
        $this->assertSame(81, strlen(Code::encode(str_repeat('A', 80), addCheckCharacter: true)->text));

        $this->expectException(\LengthException::class);
        $this->expectExceptionMessage('data too long: 81 characters, a Code 39 holds 80');
        Code::encode(str_repeat('A', 81));
    }
}
