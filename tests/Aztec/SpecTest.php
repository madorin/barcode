<?php

declare(strict_types=1);

namespace Test\Aztec;

use Madorin\Barcode\Aztec\{Size, Spec};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SpecTest extends TestCase
{

    /** @return iterable<string, array{bool, int, int, int, int}> the format, the layers, the side, the bits of a codeword, the codewords */
    static public function ends(): iterable
    {
        yield 'compact, the smallest' => [true, 1, 15, 6, 17];
        yield 'compact, the largest'  => [true, 4, 27, 8, 76];
        yield 'full, the smallest'    => [false, 1, 19, 6, 21];
        yield 'full, the largest'     => [false, 32, 151, 12, 1664];
    }

    #[DataProvider('ends')]
    public function testTheNumbersOfASize(bool $compact, int $layers, int $side, int $bits, int $total): void
    {
        $size = new Size($compact, $layers);

        $this->assertSame([$side, $bits, $total], [$size->side, $size->bits, $size->total]);
    }

    public function testTheLevelIsLeftToErrorCorrection(): void
    {
        $this->assertSame(1278, new Size(false, 32)->data(23));
        $this->assertSame(64, new Size(true, 4)->data(5));
        $this->assertSame(0, new Size(true, 1)->data(95));
    }

    public function testTheSizesAreInOrderAndTheOptionsFilterThem(): void
    {
        $all = Spec::sizes(null, null);
        $sides = array_column($all, 'side');
        $sorted = $sides;
        sort($sorted);

        $this->assertCount(36, $all);
        $this->assertSame($sorted, $sides);
        $this->assertEquals([new Size(true, 2), new Size(false, 1)], array_slice($all, 1, 2));
        $this->assertCount(4, Spec::sizes(true, null));
        $this->assertCount(32, Spec::sizes(false, null));
        $this->assertEquals([new Size(true, 4), new Size(false, 4)], Spec::sizes(null, 4));
        $this->assertEquals([new Size(false, 5)], Spec::sizes(null, 5));
    }
}
