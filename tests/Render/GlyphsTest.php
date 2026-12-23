<?php

declare(strict_types=1);

namespace Test\Render;

use Madorin\Barcode\Label;
use Madorin\Barcode\Render\Glyphs;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GlyphsTest extends TestCase
{

    /** @return iterable<string, array{Label, int}> */
    static public function drawings(): iterable
    {
        foreach ([1, 2, 3, 4, 7, 10] as $scale) {
            yield "$scale pixels a module" => [new Label('0123456789', 0, 0, 70, 8), $scale];
        }
        foreach ([1, 2, 3, 5] as $scale) {
            yield "all of ASCII, $scale pixels a module" => [new Label(self::ascii(), 0, 0, 665, 8), $scale];
        }
        yield 'moved'        => [new Label('39', -9, 2, 14, 8), 3];
        yield 'twice as big' => [new Label('28', 1, 1, 28, 16), 3];
        yield 'spread out'   => [new Label('47', 0, 0, 22, 8), 3];
    }

    #[DataProvider('drawings')]
    public function testThePixelsAreThoseWithTheirCentreUnderThePenOfThePath(Label $label, int $scale): void
    {
        $margin = 10;
        $dark = [];
        foreach (Glyphs::paths([$label], $margin) as $pen => $path) {
            foreach (explode('M', substr($path, 1)) as $stroke) {
                $points = array_map(
                    fn (array $at) => [((float) $at[0] - $margin) * $scale, ((float) $at[1] - $margin) * $scale],
                    array_chunk(explode(' ', $stroke), 2),
                );
                for ($i = 1; $i < count($points); $i++) {
                    $dark += self::near($points[$i - 1], $points[$i], $pen * $scale / 2);
                }
            }
        }
        $drawn = $this->drawn($label, $scale);

        ksort($dark);
        ksort($drawn);
        $this->assertSame($dark, $drawn);
    }

    public function testADigitStaysInItsShareOfTheLabel(): void
    {
        foreach ([1, 2, 3, 4, 7] as $scale) {
            for ($digit = 0; $digit < 10; $digit++) {
                $pixels = array_map(fn (string $at) => explode(',', $at), array_keys($this->drawn(new Label("$digit", 0, 0, 7, 8), $scale)));
                [$x, $y] = [array_column($pixels, 0), array_column($pixels, 1)];

                // A light column on each side keeps a digit away from the next one and from the bars.
                $this->assertGreaterThanOrEqual(intdiv($scale + 1, 2), min($x), "$digit at $scale");
                $this->assertLessThan(7 * $scale - intdiv($scale, 2), max($x), "$digit at $scale");
                $this->assertGreaterThanOrEqual(0, min($y), "$digit at $scale");
                $this->assertLessThan(8 * $scale, max($y), "$digit at $scale");
            }
        }
    }

    public function testEveryCharacterStaysInItsShareAndLooksLikeNoOther(): void
    {
        foreach ([2, 3, 4, 7] as $scale) {
            $known = [];
            foreach (str_split(trim(self::ascii())) as $character) {
                $drawn = array_keys($this->drawn(new Label($character, 0, 0, 7, 8), $scale));
                sort($drawn);
                $pixels = array_map(fn (string $at) => explode(',', $at), $drawn);
                [$x, $y] = [array_column($pixels, 0), array_column($pixels, 1)];

                $this->assertGreaterThanOrEqual(1, min($x), "$character at $scale");
                $this->assertLessThan(7 * $scale - 1, max($x), "$character at $scale");
                $this->assertGreaterThanOrEqual(0, min($y), "$character at $scale");
                $this->assertLessThan(10 * $scale, max($y), "$character at $scale");
                $this->assertNotContains($drawn, $known, "$character at $scale");
                $known[] = $drawn;
            }
        }
    }

    public function testOnlyACharacterThatGoesBelowItsLabelNeedsRoomThere(): void
    {
        $rows = array_fill(0, 8, str_repeat('0', 7));
        foreach (str_split(trim(self::ascii())) as $character) {
            $label = new Label($character, 0, 0, 7, 8);
            try {
                Glyphs::check(new Strip($rows, [$label]), 0);
                $refused = false;
            } catch (\InvalidArgumentException) {
                $refused = true;
            }

            $this->assertSame($this->bottom($label, 8) >= 64, $refused, $character);
        }
    }

    public function testASpaceKeepsThePlacesOfTheOthers(): void
    {
        $this->assertSame(
            $this->drawn(new Label('B', 14, 0, 7, 8), 3),
            array_diff_key($this->drawn(new Label('A B', 0, 0, 21, 8), 3), $this->drawn(new Label('A', 0, 0, 7, 8), 3)),
        );
    }

    public function testASmallDigitStandsOnTheSameLineAsAFullOne(): void
    {
        foreach ([2, 3, 4, 10] as $scale) {
            // Not the 9, whose shape ends a little higher.
            for ($digit = 0; $digit < 9; $digit++) {
                $this->assertSame(
                    $this->bottom(new Label("$digit", 0, 0, 7, 8), $scale),
                    $this->bottom(new Label("$digit", 0, 3, 4, 5), $scale),
                    "$digit at $scale",
                );
            }
        }
    }

    /** @return iterable<string, array{Label, string}> */
    static public function refusals(): iterable
    {
        yield 'not ASCII'        => [new Label('é', 0, 0, 14, 8), "only visible ASCII characters and at least one, got 'é'"];
        yield 'a control'        => [new Label("1\n", 0, 0, 14, 8), 'only visible ASCII characters'];
        yield 'no text'          => [new Label('', 0, 0, 7, 8), "only visible ASCII characters and at least one, got ''"];
        yield 'above the symbol' => [new Label('1', 0, -1, 7, 8), "the label '1' is not within the height of the symbol, 12 modules"];
        yield 'below the symbol' => [new Label('1', 0, 5, 7, 8), "the label '1' is not within the height of the symbol, 12 modules"];
        yield 'only its tail'    => [new Label('g', 0, 3, 7, 8), "the label 'g' is not within the height of the symbol, 12 modules"];
    }

    #[DataProvider('refusals')]
    public function testALabelThatCannotBeDrawnIsRefused(Label $label, string $message): void
    {
        $rows = array_fill(0, 12, str_repeat('0', 14));
        Glyphs::check(new Strip($rows, [new Label('1', 0, 0, 7, 8), new Label('1', 0, 4, 7, 8), new Label('g', 0, 2, 7, 8)]), 0);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        Glyphs::check(new Strip($rows, [$label]), 0);
    }

    static private function ascii(): string
    {
        return implode(array_map(chr(...), range(32, 126)));
    }

    /** The lowest row with a dark pixel. */
    private function bottom(Label $label, int $scale): int
    {
        return max(array_map(fn (string $at) => (int) explode(',', $at)[1], array_keys($this->drawn($label, $scale))));
    }

    /** @return array<string, true> by "x,y", in pixels */
    private function drawn(Label $label, int $scale): array
    {
        $drawn = [];
        foreach (Glyphs::pixels([$label], $scale) as $y => $rows) {
            foreach ($rows as $i => $runs) {
                foreach ($runs as [$x, $length]) {
                    for ($j = 0; $j < $length; $j++) {
                        $drawn[($x + $j) . ',' . ($y * $scale + $i)] = true;
                    }
                }
            }
        }

        return $drawn;
    }

    /**
     * @param array{float, float} $a
     * @param array{float, float} $b
     * @return array<string, true> by "x,y": the pixels with their centre, a hair right and down, within $radius of the segment
     */
    static private function near(array $a, array $b, float $radius): array
    {
        [$dx, $dy] = [$b[0] - $a[0], $b[1] - $a[1]];
        $near = [];
        for ($py = (int) floor(min($a[1], $b[1]) - $radius) - 1; $py <= max($a[1], $b[1]) + $radius; $py++) {
            for ($px = (int) floor(min($a[0], $b[0]) - $radius) - 1; $px <= max($a[0], $b[0]) + $radius; $px++) {
                [$x, $y] = [$px + 0.500001 - $a[0], $py + 0.500001 - $a[1]];
                $t = max(0, min(1, ($x * $dx + $y * $dy) / ($dx ** 2 + $dy ** 2)));
                if (hypot($x - $t * $dx, $y - $t * $dy) <= $radius) {
                    $near["$px,$py"] = true;
                }
            }
        }

        return $near;
    }
}
