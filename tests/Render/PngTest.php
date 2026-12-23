<?php

declare(strict_types=1);

namespace Test\Render;

use Madorin\Barcode\{Label, Symbol};
use Madorin\Barcode\Qr\Code;
use Madorin\Barcode\Render\{Digits, Png};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PngTest extends TestCase
{

    /** @return iterable<string, array{Symbol, ?int, bool}> */
    static public function drawings(): iterable
    {
        $qr = Code::encode('Factură fiscală nr. 42');
        yield 'qr, zlib'      => [$qr, 2, true];
        yield 'qr, stored'    => [$qr, 2, false];
        yield 'strip, zlib'   => [new Strip(), null, true];
        yield 'strip, stored' => [new Strip(), null, false];
    }

    #[DataProvider('drawings')]
    public function testThePixelsAreTheModulesAtScale(Symbol $symbol, ?int $margin, bool $compress): void
    {
        $size = 250;
        $chunks = $this->chunks(new Png(size: $size, margin: $margin, compress: $compress)->render($symbol));
        $margin ??= $symbol->quietZone;
        $header = unpack('Nwidth/Nheight/Cdepth/Ccolour/Ccompression/Cfilter/Cinterlace', $chunks[0][1]);
        $height = $header['height'];
        $pixels = $this->pixels(gzuncompress($chunks[1][1]), $size);

        $scale = intdiv($size, $symbol->width + 2 * $margin);
        $offset = intdiv($size - $symbol->width * $scale, 2);
        $expected = [];
        for ($py = 0; $py < $height; $py++) {
            $line = '';
            for ($px = 0; $px < $size; $px++) {
                $dark = $symbol->dark((int) floor(($px - $offset) / $scale), (int) floor(($py - $offset) / $scale));
                $line .= $dark ? '0' : '1';
            }
            $expected[] = $line;
        }

        $this->assertSame(['IHDR', 'IDAT', 'IEND'], array_column($chunks, 0));
        $this->assertSame(
            ['width' => $size, 'depth' => 1, 'colour' => 0, 'compression' => 0, 'filter' => 0, 'interlace' => 0],
            array_diff_key($header, ['height' => 0]),
        );
        $this->assertGreaterThanOrEqual($margin * $scale, $offset);
        $this->assertSame($size - $symbol->width * $scale + $symbol->height * $scale, $height);
        $this->assertSame($expected, $pixels);
    }

    /** @return iterable<string, array{int, int, bool}> */
    static public function labelled(): iterable
    {
        yield 'a pixel a module'            => [40, 1, true];
        yield 'exactly 3 pixels a module'   => [120, 3, true];
        yield 'more than the modules take'  => [131, 3, true];
        yield 'stored'                      => [131, 3, false];
        yield 'almost 2 pixels a module'    => [79, 1, true];
    }

    #[DataProvider('labelled')]
    public function testTheLabelsAreDrawnOverTheModulesWhereTheySay(int $size, int $scale, bool $compress): void
    {
        $bars = str_repeat('10', 9);
        $guards = '1' . str_repeat('0', 16) . '1';
        $blank = str_repeat('0', 18);
        $labels = [new Label('4', -9, 4, 7, 8), new Label('07', 2, 4, 14, 8)];
        $symbol = new Strip([$bars, $bars, $bars, $guards, $guards, $guards, ...array_fill(0, 6, $blank)], $labels);

        $chunks = $this->chunks(new Png(size: $size, margin: 11, compress: $compress)->render($symbol));
        $pixels = $this->pixels(gzuncompress($chunks[1][1]), $size);

        $offset = intdiv($size - 18 * $scale, 2);
        $expected = array_fill(0, $size - 6 * $scale, str_repeat('1', $size));
        foreach ($expected as $py => $line) {
            for ($px = 0; $px < $size; $px++) {
                if ($symbol->dark((int) floor(($px - $offset) / $scale), (int) floor(($py - $offset) / $scale))) {
                    $expected[$py][$px] = '0';
                }
            }
        }
        foreach (Digits::pixels($labels, $scale) as $y => $rows) {
            foreach ($rows as $i => $runs) {
                foreach ($runs as [$x, $length]) {
                    for ($j = 0; $j < $length; $j++) {
                        $expected[$offset + $y * $scale + $i][$offset + $x + $j] = '0';
                    }
                }
            }
        }

        $this->assertSame($expected, $pixels);
    }

    public function testAMarginThatCutsALabelIsRefused(): void
    {
        $symbol = new Strip(labels: [new Label('4', -7, 0, 7, 3)]);
        new Png(size: 100, margin: 7)->render($symbol);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('a margin of 6 cuts the text of the symbol, it needs at least 7');
        new Png(size: 100, margin: 6)->render($symbol);
    }

    public function testStoredBlocksSpanALargeImage(): void
    {
        $png = new Png(size: 1000, compress: false)->render(Code::encode('a'));
        $chunks = $this->chunks($png);

        $this->assertCount(1000, $this->pixels(gzuncompress($chunks[1][1]), 1000));
    }

    public function testASizeTooSmallForTheSymbolIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('a symbol 21 modules wide with a margin of 4 needs 29 pixels, not 28');
        new Png(size: 28)->render(Code::encode('a'));
    }

    public function testAnImageMuchHigherThanWideIsRefusedBeforeItFillsTheMemory(): void
    {
        $symbol = new Strip(array_fill(0, 200, '1011'));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('take a smaller size');
        new Png(size: 10000)->render($symbol);
    }

    /** @return iterable<string, array{int, ?int}> */
    static public function refusals(): iterable
    {
        yield 'size 0'          => [0, 4];
        yield 'size over 10000' => [10001, 4];
        yield 'negative margin' => [100, -1];
        yield 'margin over 100' => [100, 101];
    }

    #[DataProvider('refusals')]
    public function testRefusals(int $size, ?int $margin): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Png($size, $margin);
    }

    /** @return list<array{string, string}> the type and the data of each chunk, its CRC checked */
    private function chunks(string $png): array
    {
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($png, 0, 8));
        $chunks = [];
        for ($at = 8; $at < strlen($png); $at += 12 + $length) {
            $length = unpack('N', $png, $at)[1];
            $type = substr($png, $at + 4, 4);
            $data = substr($png, $at + 8, $length);
            $this->assertSame(crc32($type . $data), unpack('N', $png, $at + 8 + $length)[1], "CRC of $type");
            $chunks[] = [$type, $data];
        }

        return $chunks;
    }

    /** @return list<string> a string a pixel row, '1' white */
    private function pixels(string $raw, int $width): array
    {
        $stride = 1 + intdiv($width + 7, 8);
        $this->assertSame(0, strlen($raw) % $stride);
        $rows = [];
        foreach (str_split($raw, $stride) as $line) {
            $this->assertSame("\0", $line[0]);
            $bits = '';
            foreach (unpack('C*', substr($line, 1)) as $byte) {
                $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
            }
            $rows[] = substr($bits, 0, $width);
        }

        return $rows;
    }
}
