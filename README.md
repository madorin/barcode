# madorin/barcode

[![Tests](https://github.com/madorin/barcode/actions/workflows/test.yml/badge.svg?branch=main)](https://github.com/madorin/barcode/actions/workflows/test.yml)
[![Version](https://img.shields.io/packagist/v/madorin/barcode)](https://packagist.org/packages/madorin/barcode)
[![PHP](https://img.shields.io/packagist/dependency-v/madorin/barcode/php)](composer.json)
[![Licence](https://img.shields.io/packagist/l/madorin/barcode)](LICENSE)

A fast barcode generator in pure PHP that draws SVG and PNG.

- 🔳 **Eight symbologies:** QR code, EAN and UPC, Code 128, Data Matrix, Code 39, ITF-14, PDF417, Aztec Code
- 📦 **Nothing else to install:** no dependencies, no required extensions
- ⚡ **Fast:** a typical URL becomes an SVG in under a millisecond
- 🏷️ **GS1:** GS1-128 and GS1 DataMatrix
- 🖨️ **Made for print:** sharp PNG, a whole number of pixels a module, and the sizes for the usual printers
- ⚙️ **From a config:** symbologies and formats by name

```php
use Madorin\Barcode\{Qr, Render\Svg};

$svg = new Svg(size: 300)->render(Qr\Code::encode('https://example.com/invoice/1'));
```

<table>
<tr>
<td align="center"><a href="docs/qr-code.md"><img src="docs/images/qr-code.svg" alt="QR code"></a><br><a href="docs/qr-code.md"><b>QR code</b></a></td>
<td align="center"><a href="docs/ean.md"><img src="docs/images/ean-13.svg" alt="EAN-13"></a><br><a href="docs/ean.md"><b>EAN-13</b>, UPC-A, EAN-8</a></td>
</tr>
<tr>
<td align="center"><a href="docs/code-128.md"><img src="docs/images/code-128.svg" alt="Code 128"></a><br><a href="docs/code-128.md"><b>Code 128</b>, GS1-128</a></td>
<td align="center"><a href="docs/data-matrix.md"><img src="docs/images/data-matrix.svg" alt="Data Matrix"></a><br><a href="docs/data-matrix.md"><b>Data Matrix</b></a></td>
</tr>
<tr>
<td align="center"><a href="docs/code-39.md"><img src="docs/images/code-39.svg" alt="Code 39"></a><br><a href="docs/code-39.md"><b>Code 39</b></a></td>
<td align="center"><a href="docs/itf-14.md"><img src="docs/images/itf-14.svg" alt="ITF-14"></a><br><a href="docs/itf-14.md"><b>ITF-14</b></a></td>
</tr>
<tr>
<td align="center"><a href="docs/pdf417.md"><img src="docs/images/pdf417.svg" alt="PDF417"></a><br><a href="docs/pdf417.md"><b>PDF417</b></a></td>
<td align="center"><a href="docs/aztec-code.md"><img src="docs/images/aztec-code.svg" alt="Aztec Code"></a><br><a href="docs/aztec-code.md"><b>Aztec Code</b></a></td>
</tr>
</table>

## Installation

```sh
composer require madorin/barcode
```

PHP 8.4 or later. `ext-zlib` is optional: with it, PNG files are smaller.

## Symbologies

Each has a page with its options, limits and sources, and for the linear ones the print sizes.

| Symbology | Name | Shape | Holds at most | Error correction |
|---|---|---|---|---|
| [QR code](docs/qr-code.md) | `qr` | square | 7089 digits, 4296 capitals, 2953 bytes | 4 levels |
| [EAN-13, UPC-A and EAN-8](docs/ean.md) | `ean` | bars, the digits under them | 13, 12 or 8 digits | none, only a check digit |
| [Code 128](docs/code-128.md), GS1-128 included | `code128` | bars, the text under them | 80 characters of ASCII, 48 as a GS1-128 | none, only a check character |
| [Data Matrix](docs/data-matrix.md), GS1 included | `datamatrix` | square or rectangle | 3116 digits, 2335 capitals, 1555 bytes | fixed by the size |
| [Code 39](docs/code-39.md) | `code39` | bars, the text under them | 80 digits, capitals and seven signs | none; a check character if asked |
| [ITF-14](docs/itf-14.md) | `itf14` | bars between two bearer bars, the digits under them | 14 digits | none, only a check digit |
| [PDF417](docs/pdf417.md) | `pdf417` | wide, stacked rows | 2710 digits, 1850 capitals, 1108 bytes | 9 levels |
| [Aztec Code](docs/aztec-code.md) | `aztec` | square, no quiet zone | 4729 digits, 3784 capitals, 2360 bytes | any percentage, 5 to 95 |

The four 2D codes, QR code, Data Matrix, PDF417 and Aztec Code, take any bytes, written as they are: UTF-8 is not checked.

## Usage

### With the classes

```php
use Madorin\Barcode\{Aztec, Code128, Code39, DataMatrix, Ean, Itf, Pdf417, Qr};
use Madorin\Barcode\Render\{Png, Svg};

$code = Qr\Code::encode('https://example.com/invoice/1', Qr\Level::Q);
$code = Ean\Code::encode('4006381333931');
$code = Code128\Code::encode('INV-0001');
$code = DataMatrix\Code::encode('INV-0001');
$code = Code39\Code::encode('INV-0001');
$code = Itf\Code::encode('15400141288763');
$code = Pdf417\Code::encode('https://example.com/invoice/1');
$code = Aztec\Code::encode('https://example.com/invoice/1');

$svg = new Svg(size: 300)->render($code);
$png = new Png(size: 600)->render($code);
$uri = 'data:image/png;base64,' . base64_encode($png);
```

`size` is the width in pixels. How to choose it, for print above all, is in [Drawing and printing](docs/rendering.md).

### By name, from a config

`Barcode` picks the classes by name, so a new symbology or format needs no change in the calling code:

```php
use Madorin\Barcode\Barcode;

$image = Barcode::render('qr', $data, 'png', ['level' => 'Q'], ['size' => 300]);

$symbology = Barcode::symbology('qr', level: 'Q');       // a Qr\Encoder
$renderer  = Barcode::renderer('svg', size: 300);        // a Render\Svg
$image     = $renderer->render($symbology->encode($data));
```

The names of the symbologies are in the table above, those of the renderers are `svg` and `png`, all in any case. The options
are those of each constructor, by name and with its types: `'size' => '300'` is refused, as a string. The QR `level` and the
Data Matrix `shape` may be strings, `'Q'` and `'rectangle'`.

### The symbol

An `Encoder` is a `Symbology`: it keeps the options of `Code::encode()`, for any number of texts. Either way the result is an
immutable `Symbol`, which any `Renderer` turns into a string of bytes; `mediaType()` names its format. To draw one yourself:

| Member of `Symbol` | |
|---|---|
| `rows` | a list of strings, one a row, `'1'` a dark module |
| `width`, `height` | in modules |
| `quietZone` | the margin the standard asks, in modules |
| `labels` | the text that goes with a linear code, a list of `Label`, each a `text` with its place in modules; empty for the 2D codes |
| `dark($x, $y)` | whether a module is dark; false outside the symbol |

## Errors

| Exception | When |
|---|---|
| `\LengthException` | the data does not fit the largest symbol the options allow, or is over the limit of characters of a Code 128 or a Code 39 |
| `\InvalidArgumentException` | data the symbology cannot hold, a wrong check digit, no data, except for a QR code |
| | an option out of range or that excludes another |
| | a `size` or a `margin` the symbol cannot be drawn with |
| | through `Barcode`, also a name or an option not known, a required option missing or one of the wrong type |

Nothing else is thrown for data and configurations. Calling a constructor directly with an unknown option is an `\Error` and
with a wrong type a `\TypeError`, as anywhere in PHP. The library writes nothing to disk, reads nothing and keeps no
global state but the tables it computes.

## What it does not do

It does not read codes. It draws no colours, no logo in the middle and no rounded modules, which lower the contrast or cover data
and are paid for out of the error correction, and no inverted code, light on dark, which many readers do not read. What is left
out of a symbology is in its page.

## Speed

On PHP 8.4, a URL of 64 characters encoded and drawn as SVG takes 0.8 ms as a QR code and 0.15 to 0.21 ms as another 2D code; a
short linear code, under 0.1 ms. More in [Speed](docs/speed.md).

## Tests

PHP and the tools run in a container:

```sh
docker compose run --rm test composer install
docker compose run --rm test composer test                              # unit
docker compose run --rm test vendor/bin/phpunit --testsuite live        # read back by zbarimg and ZXingReader
```

## Credits

The QR code follows Project Nayuki's QR Code generator (MIT), with the mask penalty as bacon/bacon-qr-code reads it, after ZXing.
Most of the others are not written from the full text of their standard: the page of each says what it follows and how it was
checked.

"QR Code" is a registered trademark of DENSO WAVE INCORPORATED.

## Licence

MIT, see [LICENSE](LICENSE).
