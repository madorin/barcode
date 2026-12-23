<?php

declare(strict_types=1);

// The images of the README and of the pages: docker compose run --rm test php docs/images/generate.php
// Each symbol is in the middle of a white card, all of one size, so they line up.

use Madorin\Barcode\{Aztec, Code128, Code39, DataMatrix, Ean, Itf, Pdf417, Qr};
use Madorin\Barcode\Render\Svg;

require __DIR__ . '/../../vendor/autoload.php';

const WIDTH = 360;
const HEIGHT = 220;

$url = 'https://example.com/invoice/1';
$gs1 = "01095011015300031726063010AB-123\x1D21456";

// The name of the file, the symbol, the pixels a module, the width of the card.
$images = [
    ['qr-code', Qr\Code::encode($url), 6, WIDTH],
    ['ean-13', Ean\Code::encode('4006381333931'), 2, WIDTH],
    ['upc-a', Ean\Code::encode('036000291452'), 2, WIDTH],
    ['ean-8', Ean\Code::encode('96385074', barHeight: 70), 2, WIDTH],
    ['code-128', Code128\Code::encode('INV-0001', barHeight: 70), 2, WIDTH],
    ['gs1-128', Code128\Code::encode($gs1, gs1: true), 2, 2 * WIDTH],
    ['data-matrix', DataMatrix\Code::encode('INV-0001'), 11, WIDTH],
    ['data-matrix-rectangle', DataMatrix\Code::encode('INV-0001', DataMatrix\Shape::Rectangle), 10, WIDTH],
    ['code-39', Code39\Code::encode('INV-0001', barHeight: 70), 2, WIDTH],
    ['itf-14', Itf\Code::encode('15400141288763'), 1, WIDTH],
    ['pdf417', Pdf417\Code::encode($url), 3, WIDTH],
    ['aztec-code', Aztec\Code::encode($url), 8, WIDTH],
];

foreach ($images as [$name, $code, $scale, $width]) {
    $w = ($code->width + 2 * $code->quietZone) * $scale;
    $h = ($code->height + 2 * $code->quietZone) * $scale;
    if ($w > $width) {
        throw new \LogicException("$name is $w pixels wide, over the $width of its card");
    }
    // Whole pixels, or the bars blur. The quiet zone may go over the top and the bottom, white on white.
    $x = intdiv($width - $w, 2);
    $y = intdiv(HEIGHT - $h, 2);
    $symbol = str_replace('<svg ', "<svg x=\"$x\" y=\"$y\" ", new Svg($w)->render($code));
    file_put_contents(
        __DIR__ . "/$name.svg",
        "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"$width\" height=\"" . HEIGHT . "\" viewBox=\"0 0 $width " . HEIGHT . '">'
            . "<path fill=\"#fff\" d=\"M0 0h{$width}v" . HEIGHT . "H0z\"/>$symbol</svg>\n",
    );
}
