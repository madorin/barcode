<?php

declare(strict_types=1);

namespace Test\Qr;

use Madorin\Barcode\Qr\{Mode, Segment};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SegmentTest extends TestCase
{

    public function testNumericBitsOfTheStandardExample(): void
    {
        $segment = Segment::numeric('01234567');

        $this->assertSame(Mode::Numeric, $segment->mode);
        $this->assertSame(8, $segment->count);
        $this->assertSame('0000001100' . '0101011001' . '1000011', $segment->bits);
    }

    public function testNumericRemainderOfOneDigit(): void
    {
        $this->assertSame('0001111011' . '0111', Segment::numeric('1237')->bits);
    }

    public function testAlphanumericBitsOfTheStandardExample(): void
    {
        $segment = Segment::alphanumeric('AC-42');

        $this->assertSame(Mode::Alphanumeric, $segment->mode);
        $this->assertSame(5, $segment->count);
        $this->assertSame('00111001110' . '11100111001' . '000010', $segment->bits);
    }

    public function testBytesAreTakenAsTheyAre(): void
    {
        $segment = Segment::bytes("a\xC8\x99");

        $this->assertSame(Mode::Byte, $segment->mode);
        $this->assertSame(3, $segment->count);
        $this->assertSame('01100001' . '11001000' . '10011001', $segment->bits);
    }

    public function testEciWidthGrowsWithTheAssignment(): void
    {
        $this->assertSame('00011010', Segment::eci(26)->bits);
        $this->assertSame('10' . '00000010000000', Segment::eci(128)->bits);
        $this->assertSame('110' . '000000100000000000000', Segment::eci(16384)->bits);
        $this->assertSame(0, Segment::eci(26)->count);
    }

    /** @return iterable<string, array{string, list<Mode>}> */
    static public function texts(): iterable
    {
        yield 'digits'           => ['0123', [Mode::Numeric]];
        yield 'alphanumeric set' => ['INV-0001 $%*+./:', [Mode::Alphanumeric]];
        yield 'lower case'       => ['Inv-1', [Mode::Byte]];
        yield 'empty'            => ['', [Mode::Byte]];
        yield 'diacritics'       => ['Șase', [Mode::Byte]];
    }

    /** @param list<Mode> $modes */
    #[DataProvider('texts')]
    public function testTextPicksTheNarrowestMode(string $text, array $modes): void
    {
        $this->assertSame($modes, array_map(fn (Segment $s) => $s->mode, Segment::text($text)));
    }

    public function testEciGoesOnlyBeforeBytesAbove127(): void
    {
        $this->assertSame([Mode::Eci, Mode::Byte], array_map(fn (Segment $s) => $s->mode, Segment::text('Șase', eci: true)));
        $this->assertSame('00011010', Segment::text('Șase', eci: true)[0]->bits);
        $this->assertSame([Mode::Byte], array_map(fn (Segment $s) => $s->mode, Segment::text('ascii', eci: true)));
        $this->assertSame([Mode::Numeric], array_map(fn (Segment $s) => $s->mode, Segment::text('42', eci: true)));
    }

    /** @return iterable<string, array{callable(): Segment}> */
    static public function refusals(): iterable
    {
        yield 'a letter as a digit'      => [fn () => Segment::numeric('12a')];
        yield 'a trailing newline'       => [fn () => Segment::numeric("12\n")];
        yield 'lower case alphanumeric'  => [fn () => Segment::alphanumeric('abc')];
        yield 'a negative eci'           => [fn () => Segment::eci(-1)];
        yield 'an eci over six digits'   => [fn () => Segment::eci(1000000)];
    }

    /** @param callable(): Segment $make */
    #[DataProvider('refusals')]
    public function testRefusals(callable $make): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $make();
    }
}
