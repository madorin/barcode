<?php

declare(strict_types=1);

namespace Test\Pdf417;

use Madorin\Barcode\Pdf417\Code;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodeTest extends TestCase
{

    /** @return iterable<string, array{string, array<string, int>, int}> symbols written by zint, a line a row */
    static public function fixtures(): iterable
    {
        yield 'text-1'   => ['PDF417', ['level' => 1, 'columns' => 3], 3];
        yield 'digits-2' => [str_repeat('0123456789', 6), ['level' => 2, 'columns' => 4], 8];
        yield 'bytes-3'  => ["\xE7\x65\x0B\x61\xCD\x02\xFF\x80\x81\x82\x83\x84\x85", ['level' => 3, 'columns' => 5], 6];
        yield 'bytes-5'  => [self::highBytes(1034), ['level' => 5, 'columns' => 16], 58];
        yield 'pads-4'   => ['ABCDEFGHIJKLMNOPQRSTUVWXYZ', ['level' => 4, 'columns' => 6, 'rows' => 20], 20];
    }

    /** @param array<string, int> $options */
    #[DataProvider('fixtures')]
    public function testTheMatrixIsTheKnownOne(string $data, array $options, int $rowCount): void
    {
        $code = Code::encode($data, ...$options);
        $rows = [];
        foreach (file(__DIR__ . '/../fixtures/pdf417-' . $this->dataName() . '.txt', FILE_IGNORE_NEW_LINES) as $row) {
            array_push($rows, $row, $row, $row);
        }

        $this->assertSame($options['level'], $code->level);
        $this->assertSame($options['columns'], $code->columns);
        $this->assertSame($rowCount, $code->rowCount);
        $this->assertSame(17 * $options['columns'] + 69, $code->width);
        $this->assertSame(3 * $rowCount, $code->height);
        $this->assertSame($rows, $code->rows);
    }

    public function testTheRowHeightRepeatsTheRows(): void
    {
        $low = Code::encode('PDF417', columns: 3);
        $high = Code::encode('PDF417', columns: 3, rowHeight: 5);

        $this->assertSame($low->rowCount * 5, $high->height);
        $this->assertCount($high->height, $high->rows);
        foreach ($high->rows as $y => $row) {
            $this->assertSame($low->rows[intdiv($y, 5) * 3], $row);
        }
    }

    public function testTheLevelFollowsTheAmountOfData(): void
    {
        $this->assertSame(2, Code::encode('PDF417')->level);
        $this->assertSame(5, Code::encode(self::highBytes(1000))->level);
        $this->assertSame(0, Code::encode('PDF417', 0)->level);
    }

    /** @return iterable<string, array{string, int}> the most of each mode at the largest and the recommended capacity */
    static public function limits(): iterable
    {
        yield 'text, level 0'   => [str_repeat('A', 1850), 0];
        yield 'bytes, level 0'  => [self::highBytes(1108), 0];
        yield 'digits, level 0' => [str_repeat('7', 2710), 0];
        yield 'text, level 5'   => [str_repeat('A', 1726), 5];
        yield 'bytes, level 5'  => [self::highBytes(1034), 5];
        yield 'digits, level 5' => [str_repeat('7', 2528), 5];
    }

    #[DataProvider('limits')]
    public function testTheLargestDataFits(string $data, int $level): void
    {
        $code = Code::encode($data, $level);

        $this->assertLessThanOrEqual(928, $code->columns * $code->rowCount);
    }

    #[DataProvider('limits')]
    public function testOneCharacterMoreIsTooLong(string $data, int $level): void
    {
        $this->expectException(\LengthException::class);
        Code::encode($data . $data[0], $level);
    }

    public function testAnyBytesFitUpToTheCapacityOfTheStandard(): void
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(417));
        for ($i = 0; $i < 20; $i++) {
            $this->assertSame(5, Code::encode($random->getBytes(1033))->level);
        }
    }

    public function testTooMuchDataForTheRecommendedLevelIsNotGivenALowerOne(): void
    {
        $this->expectException(\LengthException::class);
        $this->expectExceptionMessage('a lower level can be asked for');
        Code::encode(self::highBytes(1100));
    }

    public function testDarkIsFalseOutsideTheSymbol(): void
    {
        $code = Code::encode('a');

        $this->assertTrue($code->dark(0, 0));
        $this->assertFalse($code->dark(-1, 0));
        $this->assertFalse($code->dark(0, $code->height));
    }

    /** @return iterable<string, array{array<string, int>, string}> */
    static public function refusals(): iterable
    {
        yield 'level -1'       => [['level' => -1], 'level must be'];
        yield 'level 9'        => [['level' => 9], 'level must be'];
        yield 'columns 0'      => [['columns' => 0], 'columns must be'];
        yield 'columns 31'     => [['columns' => 31], 'columns must be'];
        yield 'rows 2'         => [['rows' => 2], 'rows must be'];
        yield 'rows 91'        => [['rows' => 91], 'rows must be'];
        yield 'columns × rows' => [['columns' => 30, 'rows' => 31], 'columns × rows must be at most 928'];
        yield 'rowHeight 2'    => [['rowHeight' => 2], 'rowHeight must be'];
        yield 'rowHeight 11'   => [['rowHeight' => 11], 'rowHeight must be'];
    }

    /** @param array<string, int> $options */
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

    /** Bytes above 127, which have a single best encoding. */
    static private function highBytes(int $count): string
    {
        $data = '';
        for ($i = 0; $i < $count; $i++) {
            $data .= chr(128 + $i * 37 % 128);
        }

        return $data;
    }
}
