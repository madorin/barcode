# Drawing and printing

[Back to the README](../README.md)

```php
use Madorin\Barcode\Render\{Png, Svg};

$svg = new Svg(size: 300)->render($code);
$png = new Png(size: 468, margin: 11)->render($code);
```

## Options

| Option | `Svg` | `Png` |
|---|---|---|
| `size` | the width in pixels, quiet zone included; `null` (default) leaves width and height out, so the image takes its container's | the same, 1–10 000; required |
| `margin` | the quiet zone in modules on each side, 0–100; `null` (default) is the one of the symbology | the same |
| `compress` | | `true` by default; `false` writes stored deflate blocks even with zlib loaded |

The options are also public properties of the same names, so they travel as an array: `new Svg(...$options)` and
`get_object_vars($svg)`.

The height follows from the width. The colours are fixed, black modules on an opaque white background, drawn always:
without it the quiet zone vanishes on a coloured page.

## Quiet zone

The default `margin`, in modules:

| Symbology | `margin` |
|---|---|
| QR code | 4 |
| EAN-13 / UPC-A / EAN-8 | 11 / 9 / 7 |
| Code 128 | 10 |
| Data Matrix | 1 |
| Code 39 | 10 |
| ITF-14 | 20 |
| PDF417 | 2 |
| Aztec Code | 0 |

A `margin` that would cut the digits of an EAN-13 or a UPC-A is refused.

## The size of a PNG

A PNG is exactly `size` pixels wide: a module takes the largest whole number of pixels that fits, and what is left goes to
the quiet zone, above and below too. On a wide symbol that shows as a blank band, so take a `size` that is a multiple of the
width with the quiet zone:

```php
$pixelsPerModule = 3;
$size = ($code->width + 2 * $code->quietZone) * $pixelsPerModule;
```

A `size` under one pixel a module is refused, and so is an image of over 100 million pixels, which one higher than wide may reach.

## Printing

Print without scaling, with a whole number of printer dots a module. The sizes for the usual printers are in the pages of
[EAN and UPC](ean.md#print-sizes), [Code 128](code-128.md#print-sizes), [GS1-128](code-128.md#gs1-128),
[Code 39](code-39.md#print-sizes) and [ITF-14](itf-14.md#print-sizes).
