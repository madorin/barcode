<?php

declare(strict_types=1);

namespace Test\Pdf417;

use Madorin\Barcode\Pdf417\Compaction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CompactionTest extends TestCase
{

    /** @return iterable<string, array{string, list<int>}> */
    static public function examples(): iterable
    {
        yield 'text, Table 6' => ['PDF417', [453, 178, 121, 239]];
        yield 'bytes, Annex C' => ["\xE7\x65\x0B\x61\xCD\x02", [924, 387, 700, 208, 213, 302]];
        yield 'digits, Annex D' => ['000213298174000', [902, 1, 624, 434, 632, 282, 200]];
        yield 'seven bytes' => ["\xE7\x65\x0B\x61\xCD\x02\xFF", [901, 387, 700, 208, 213, 302, 255]];
        yield 'six low bytes' => ["\0\0\0\0\0\1", [924, 0, 0, 0, 0, 1]];
        yield 'a byte' => ["\xE9", [913, 233]];
        yield 'a byte in text' => ["ABCDEF\xE9ABCDEF", [1, 63, 125, 913, 233, 1, 63, 125]];
        // An odd run of punctuation: its pad, 29, is a latch to Alpha there, and is not cancelled by the byte shift.
        yield 'odd punctuation' => ["?????\xE9ABCDEF", [865, 775, 775, 779, 913, 233, 1, 63, 125]];
        // The sub-mode before the byte shift is still in effect after it, pad or no pad.
        yield 'odd lower case' => ["abcdef\xE9abcdef", [810, 32, 94, 179, 913, 233, 1, 63, 125]];
        yield 'short text' => ['abc', [810, 32]];
        yield 'short text after digits' => ['0000000000000AB', [902, 15, 217, 379, 11, 100, 900, 1]];
        yield 'text after digits' => ['abcdef0000000000000ABCDEF', [810, 32, 94, 179, 902, 15, 217, 379, 11, 100, 900, 1, 63, 125]];
    }

    /** @param list<int> $codewords */
    #[DataProvider('examples')]
    public function testCodewords(string $data, array $codewords): void
    {
        $this->assertSame($codewords, Compaction::codewords($data, false));
    }

    public function testTextTakesTheFewestSubmodeSwitches(): void
    {
        // The first by shifts, the second by a latch to Punctuation, the shorter way for a run of it.
        $this->assertCount(5, Compaction::codewords('aBcd!ef', false));
        $this->assertCount(6, Compaction::codewords('A?{?{?{?B', false));
    }

    public function testUtf8IsDeclaredOnlyWhenAskedAndOnlyBeforeBytesAbove127(): void
    {
        $plain = Compaction::codewords('Șase lei', false);

        $this->assertSame([927, 26, ...$plain], Compaction::codewords('Șase lei', true));
        $this->assertSame(Compaction::codewords('PDF417', false), Compaction::codewords('PDF417', true));
    }

    public function testRunsOfTextInBinaryDataNeverCostMoreThanBytesAlone(): void
    {
        $data = str_repeat("\x80\x81ABCDE\x82\x83\x84", 20);

        $this->assertCount(1 + 33 * 5 + 2, Compaction::codewords($data, false));
    }
}
