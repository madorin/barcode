<?php

declare(strict_types=1);

namespace Test\Render;

use Madorin\Barcode\Qr\Code;
use Madorin\Barcode\Render\Svg;
use Madorin\Barcode\Symbol;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SvgTest extends TestCase
{

    public function testTheViewBoxHoldsTheSymbolAndTheMargin(): void
    {
        $code = Code::encode('https://example.com');
        $svg = new Svg(size: 300, margin: 2)->render($code);
        $n = $code->width + 4;

        $this->assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg"', $svg);
        $this->assertStringContainsString("viewBox=\"0 0 $n $n\"", $svg);
        $this->assertStringContainsString('width="300" height="300"', $svg);
        $this->assertStringContainsString("<path fill=\"#fff\" d=\"M0 0h{$n}v{$n}h-{$n}z\"/>", $svg);
        $this->assertNotFalse(simplexml_load_string($svg));
    }

    public function testWithoutAMarginTheSymbologysQuietZoneIsUsed(): void
    {
        $this->assertStringContainsString('viewBox="0 0 29 29"', new Svg()->render(Code::encode('a')));
        $this->assertStringContainsString('viewBox="0 0 19 9"', new Svg()->render(new Strip()));
    }

    public function testWithoutASizeTheImageTakesItsContainer(): void
    {
        $this->assertStringNotContainsString('width=', new Svg()->render(Code::encode('a')));
    }

    public function testTheHeightFollowsTheWidthOfASymbolThatIsNotSquare(): void
    {
        $this->assertStringContainsString('width="380" height="180"', new Svg(size: 380)->render(new Strip()));
        $this->assertStringContainsString('width="100" height="47.37"', new Svg(size: 100)->render(new Strip()));
    }

    /** @return iterable<string, array{Symbol}> */
    static public function symbols(): iterable
    {
        yield 'qr'    => [Code::encode('Factură fiscală nr. 42')];
        yield 'strip' => [new Strip()];
    }

    #[DataProvider('symbols')]
    public function testThePathCoversExactlyTheDarkModules(Symbol $symbol): void
    {
        $margin = 3;
        $svg = new Svg(margin: $margin)->render($symbol);

        preg_match_all('/M(\d+) (\d+)h(\d+)v(\d+)h-\3z/', explode('<path d=', $svg)[1], $rects, PREG_SET_ORDER);
        $drawn = [];
        foreach ($rects as [, $x, $y, $w, $h]) {
            for ($j = 0; $j < (int) $h; $j++) {
                for ($i = 0; $i < (int) $w; $i++) {
                    $drawn[] = ((int) $x + $i - $margin) . ',' . ((int) $y + $j - $margin);
                }
            }
        }
        $dark = [];
        for ($y = 0; $y < $symbol->height; $y++) {
            for ($x = 0; $x < $symbol->width; $x++) {
                if ($symbol->dark($x, $y)) {
                    $dark[] = "$x,$y";
                }
            }
        }

        sort($dark);
        sort($drawn);
        $this->assertSame($dark, $drawn);
    }

    public function testEqualRowsInSuccessionAreOneRectangleHigh(): void
    {
        $svg = new Svg(margin: 0)->render(new Strip(['101', '101', '110', '101']));

        $this->assertStringContainsString(
            '<path d="M0 0h1v2h-1zM2 0h1v2h-1zM0 2h2v1h-2zM0 3h1v1h-1zM2 3h1v1h-1z"/>',
            $svg,
        );
    }

    /** @return iterable<string, array{?int, ?int}> */
    static public function refusals(): iterable
    {
        yield 'size 0'          => [0, 4];
        yield 'negative margin' => [100, -1];
        yield 'margin over 100' => [100, 101];
    }

    #[DataProvider('refusals')]
    public function testRefusals(?int $size, ?int $margin): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Svg($size, $margin);
    }

    public function testTheOptionsTravelAsAnArray(): void
    {
        $svg = new Svg(...['size' => 300, 'margin' => 2]);

        $this->assertSame(['size' => 300, 'margin' => 2], get_object_vars($svg));
    }
}
