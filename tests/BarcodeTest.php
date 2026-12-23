<?php

declare(strict_types=1);

namespace Test;

use Madorin\Barcode\Barcode;
use Madorin\Barcode\Qr\{Code, Encoder, Level};
use Madorin\Barcode\Render\{Png, Svg};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BarcodeTest extends TestCase
{

    public function testANameGivesTheClassWithTheOptionsAsked(): void
    {
        $this->assertEquals(new Encoder(level: Level::Q, minVersion: 3), Barcode::symbology('QR', level: Level::Q, minVersion: 3));
        $this->assertEquals(new Png(size: 200, margin: 2), Barcode::renderer('png', size: 200, margin: 2));
    }

    public function testOneCallDoesTheWholeDrawing(): void
    {
        $expected = new Svg(size: 300)->render(Code::encode('https://example.com', Level::Q));

        $this->assertSame($expected, Barcode::render('qr', 'https://example.com', 'svg', ['level' => 'q'], ['size' => 300]));
    }

    public function testOptionsRoundTripThroughAnArray(): void
    {
        $encoder = new Encoder(level: 'H', mask: 2);

        $this->assertEquals($encoder, Barcode::symbology('qr', ...get_object_vars($encoder)));
    }

    /** @return iterable<string, array{callable(): mixed, string}> */
    static public function refusals(): iterable
    {
        yield 'unknown symbology' => [fn () => Barcode::symbology('ean99'), "unknown symbology 'ean99', known: qr, ean, code128, datamatrix, code39, itf14, pdf417, aztec"];
        yield 'unknown renderer'  => [fn () => Barcode::renderer('gif'), "unknown renderer 'gif', known: svg, png"];
        yield 'unknown option'    => [fn () => Barcode::symbology('qr', colour: 'red'), "qr: unknown option 'colour', known: level, eci,"];
        yield 'positional option' => [fn () => Barcode::render('qr', 'a', 'svg', [], ['size' => 300, 5]), 'svg: options are given by name, got one at position 0'];
        yield 'missing option'    => [fn () => Barcode::renderer('png'), "png: option 'size' is required"];
        yield 'wrong type'        => [fn () => Barcode::render('qr', 'a', 'svg', [], ['size' => '300']), 'svg: Madorin\Barcode\Render\Svg::__construct(): Argument #1 ($size) must be of type ?int, string given'];
        yield 'unknown level'     => [fn () => Barcode::symbology('qr', level: 'X'), "level must be L, M, Q or H, got 'X'"];
        yield 'bad value'         => [fn () => Barcode::render('qr', 'a', 'png', [], ['size' => 0]), 'size must be'];
    }

    #[DataProvider('refusals')]
    public function testAMistakeInAConfigIsAnInvalidArgument(callable $call, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        try {
            $call();
        } catch (\InvalidArgumentException $e) {
            $this->assertStringNotContainsString('called in', $e->getMessage());
            throw $e;
        }
    }
}
