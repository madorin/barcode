<?php

declare(strict_types=1);

namespace Madorin\Barcode\Render;

use Madorin\Barcode\Symbol;

/**
 * One rectangle a horizontal run of dark modules, as high as the equal rows that follow, all in a single path, on an
 * opaque white background; the labels are strokes, in a path of their own.
 */
final readonly class Svg implements Renderer
{

    private const int MAX_MARGIN = 100;

    /**
     * @param ?int $size the width in pixels, the quiet zone included; null leaves width and height out,
     *                   so the image takes the size of its container
     * @param ?int $margin the quiet zone, in modules, on each side; null is the one the symbology asks
     */
    public function __construct(public ?int $size = null, public ?int $margin = null)
    {
        if ($size !== null && $size < 1) {
            throw new \InvalidArgumentException("size must be at least 1 or null, got $size");
        }
        if ($margin !== null && ($margin < 0 || $margin > self::MAX_MARGIN)) {
            throw new \InvalidArgumentException('margin must be 0–' . self::MAX_MARGIN . " or null, got $margin");
        }
    }

    public function mediaType(): string
    {
        return 'image/svg+xml';
    }

    /** @throws \InvalidArgumentException when the margin would cut a label of the symbol, or a label cannot be drawn */
    public function render(Symbol $symbol): string
    {
        $margin = $this->margin ?? $symbol->quietZone;
        Digits::check($symbol, $margin);
        $w = $symbol->width + 2 * $margin;
        $h = $symbol->height + 2 * $margin;
        $d = '';
        $rows = $symbol->rows;
        for ($y = 0, $count = count($rows); $y < $count; $y += $height) {
            $height = 1;
            while ($y + $height < $count && $rows[$y + $height] === $rows[$y]) {
                $height++;
            }
            preg_match_all('/1+/', $rows[$y], $runs, PREG_OFFSET_CAPTURE);
            $top = $y + $margin;
            foreach ($runs[0] as [$run, $x]) {
                $length = strlen($run);
                $d .= 'M' . ($x + $margin) . " {$top}h{$length}v{$height}h-{$length}z";
            }
        }
        $text = '';
        foreach (Digits::paths($symbol->labels, $margin) as $pen => $strokes) {
            // crispEdges, right for the modules, would make them jagged.
            $text .= "<path fill=\"none\" stroke=\"#000\" stroke-width=\"$pen\" stroke-linecap=\"round\""
                . " stroke-linejoin=\"round\" shape-rendering=\"geometricPrecision\" d=\"$strokes\"/>";
        }
        $dimensions = '';
        if ($this->size !== null) {
            $height = rtrim(rtrim(number_format($this->size * $h / $w, 2, '.', ''), '0'), '.');
            $dimensions = " width=\"$this->size\" height=\"$height\"";
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 $w $h\"$dimensions shape-rendering=\"crispEdges\">"
            . "<path fill=\"#fff\" d=\"M0 0h{$w}v{$h}h-{$w}z\"/>"
            . "<path d=\"$d\"/>$text</svg>";
    }
}
