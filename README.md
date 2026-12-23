# madorin/barcode

A fast barcode generator in pure PHP, with no dependencies and no required extensions, that draws SVG and PNG.
It writes QR codes and PDF417: a typical URL becomes an SVG in under a millisecond.

## Installation

```sh
composer require madorin/barcode
```

PHP 8.4 or later. `ext-zlib` is optional: with it, PNG files are smaller.

## Usage

```php
use Madorin\Barcode\Qr\{Code, Encoder, Level, Segment};
use Madorin\Barcode\Render\{Svg, Png};

$code = Code::encode('https://example.com/invoice/1');             // Level::M
$svg  = new Svg(size: 300)->render($code);
$png  = new Png(size: 300, margin: 2)->render($code);

$code = Code::of([Segment::alphanumeric('INV-'), Segment::numeric('000123')], Level::Q, minVersion: 5);
```

PDF417 is used the same way:

```php
use Madorin\Barcode\Pdf417\Code;

$code = Code::encode('https://example.com/invoice/1');             // level and shape chosen
$code = Code::encode('https://example.com/invoice/1', level: 4, columns: 9);
```

A `data:` URI is the caller's: `'data:' . $renderer->mediaType() . ';base64,' . base64_encode($renderer->render($code))`.

### By name, from a config

`Barcode` picks the classes by name, so which barcode and which format can live in a config, and a new symbology
needs no change in the calling code:

```php
use Madorin\Barcode\Barcode;

$config = ['type' => 'qr', 'options' => ['level' => 'Q'], 'format' => 'png', 'draw' => ['size' => 300]];

$image = Barcode::render($config['type'], $data, $config['format'], $config['options'], $config['draw']);

$symbology = Barcode::symbology('qr', level: 'Q');       // a Qr\Encoder
$renderer  = Barcode::renderer('svg', size: 300);        // a Render\Svg
```

| Name | Class |
|---|---|
| `qr` | `Qr\Encoder` |
| `pdf417` | `Pdf417\Encoder` |
| `svg`, `png` | `Render\Svg`, `Render\Png` |

Names are case-insensitive; the options are those of each class's constructor, and the QR `level` may be given as its
letter; that of PDF417 is a number. Options go by name, with the types of the constructor (`'size' => '300'` is refused, as a string). An unknown name, an
option the class does not take, a required one missing or one of the wrong type is an `\InvalidArgumentException`,
naming it, since it comes from a config rather than from code.

## Three layers

```
 input                          symbol                        output
 ─────                          ──────                        ──────
 Symbology + text   ──────►     Symbol         ──────►        Renderer → string
 Qr\Encoder(level, …)           Qr\Code                       Svg(size, margin)
 Pdf417\Encoder(level, …)       Pdf417\Code                   Png(size, margin)
 or …\Code::encode(…)           (immutable)
```

1. **Input** says *what* is encoded and *how robustly*. Each symbology has its namespace and its options: for QR, the
   data (`Segment`), the error correction level (`Level`), the range of versions, the mask; for PDF417, the level, the
   columns, the rows and their height. It knows nothing of pixels.
2. **Symbol** (`Madorin\Barcode\Symbol`, here `Qr\Code` or `Pdf417\Code`) is the result, a grid of dark and light modules: pure,
   immutable data. `rows` is a list of strings, one a row, `'1'` a dark module; `dark($x, $y)` is false outside the
   symbol; `quietZone` is the margin the symbology's standard asks.
3. **Output** (`Render\Renderer`) says *how it looks*: the format, the size in pixels, the quiet zone. It takes any
   `Symbol` and returns a string of bytes. A new format is a new class in `Render\`, with nothing else touched.

A `Symbology` keeps the options of a symbology in an object, so code that does not know which one it draws stays the same:

```php
$symbology = new Encoder(level: Level::Q);        // or new Encoder(...$options), or Barcode::symbology('qr', …)
$output    = $renderer->render($symbology->encode($text));
```

Like a renderer, an `Encoder` checks its options in the constructor.

## QR code

`Code::encode($data)` picks the mode the text fits: numeric for digits only, alphanumeric for `0-9 A-Z space $ % * + - . / :`
only, bytes otherwise. Bytes pass as they are; the library does not check UTF-8. `eci: true` declares UTF-8 with an ECI
segment, and only before bytes above 127: today's readers detect UTF-8 themselves, and some scanners do not read a code
with an ECI or paste its prefix into the text. `Code::of()` takes segments made by hand, mixed modes included.

| `Code::encode()`, `Code::of()`, `new Encoder()` | |
|---|---|
| `level` | `Level::L`, `M` (default), `Q`, `H`: about 7, 15, 25, 30% of the code restored; `Encoder` also takes the letter, `'Q'` |
| `minVersion`, `maxVersion` | 1–40; the smallest version that fits is used, from `minVersion` up (the same size on a batch of documents) |
| `mask` | 0–7 to force one; `null`, the default, picks the one with the lowest penalty |
| `eci` | `Code::encode()` and `Encoder` only: `true` puts a UTF-8 ECI before bytes above 127; `false` by default |

## PDF417

`Pdf417\Code::encode($data)` takes any bytes, as they are, and switches between the text, digits and bytes modes by itself.

| `Code::encode()`, `new Encoder()` | |
|---|---|
| `level` | 0–8: 2, 4, 8 … 512 codewords of error correction; `null`, the default, is the level the standard recommends for the amount of data, 2 to 5 |
| `eci` | `true` puts a UTF-8 ECI before data with bytes above 127; `false` by default |
| `columns` | 1–30, of data; `null`, the default, picks the shape: about twice as wide as high or, with `rows`, the narrowest that holds the data |
| `rows` | 3–90, exactly that many, filled with pads (with `columns`, the same size on a batch of documents); `null`, the default, takes what is needed |
| `rowHeight` | 3–10 modules, 3 by default |

The symbol tells what was chosen: `level`, `columns`, `rowCount` and `rowHeight`. `rowCount` is the rows of the symbol;
`rows`, as for any `Symbol`, is the grid of modules, where each of them is repeated `rowHeight` times.

A symbol has at most 928 codewords, error correction included, so `columns` × `rows` cannot be more:

| At most | text | digits | bytes |
|---|---|---|---|
| level 0 | 1850 | 2710 | 1108 |
| level 5, the one recommended for that much | 1726 | 2528 | 1034 |

The text is capitals and spaces; other characters cost more, as they switch sub-modes. Data that does not fit the
recommended level is refused, not written with a lower one: a lower `level` has to be asked for.

On a `Png`, take a `size` that is a multiple of the width with the quiet zone, 17 × `columns` + 73: the pixels left over
go above and below too, and show as a blank band on a wide symbol.

## Drawing options

| | `Svg` | `Png` |
|---|---|---|
| `size` | the width in pixels, quiet zone included; `null` (default) leaves width and height out, so the image takes its container's | the width in pixels, quiet zone included, 1–10 000; required. An image higher than wide may have at most 100 million pixels |
| `margin` | the quiet zone in modules on each side, 0–100; `null` (default) is the one the symbology asks, 4 for QR, 2 for PDF417 | the same |
| `compress` | | `false` writes stored deflate blocks even with zlib loaded |

The height follows from the width, so a square symbol makes a square image. A PNG is exactly `size` pixels wide: a
module takes the largest whole number of pixels that fits, and what is left goes to the quiet zone, split between the
two sides; the quiet zone above and below is the same as on the left and right. The colours are fixed, black modules on an opaque white
background, drawn always: without it the quiet zone vanishes on a coloured page.

The options are the constructor's parameters, and public properties of the same names, so they travel as an array:

```php
$options = ['size' => 300, 'margin' => 2];
$svg     = new Svg(...$options);          // what is missing takes its default
$saved   = get_object_vars($svg);         // ['size' => 300, 'margin' => 2]
```

An unknown key throws `\Error` and a wrong type `\TypeError`: programming errors, not input to validate.

## Speed

Measured on PHP 8.4 CLI in the test image, default settings, best of five runs:

| | |
|---|---|
| a 64-character URL encoded (version 5, level M) | 0.7 ms |
| the same, encoded and drawn as SVG | 0.8 ms |
| a 200-byte text encoded (version 10, level M) | 1.4 ms |
| the largest symbol, 2953 bytes (version 40, level L) | 9.5 ms |
| a URL drawn as a 300 px PNG | 0.25 ms |
| a URL drawn as a 1000 px PNG | 0.65 ms |
| PDF417: the same URL encoded (level 3, 3 columns) | 0.04 ms |
| PDF417: the same, encoded and drawn as SVG | 0.15 ms |
| PDF417: 1000 characters of text encoded (level 5) | 0.8 ms |
| PDF417: 1033 random bytes encoded (level 5) | 0.9 ms |
| PDF417: 480 bytes at level 8 | 2.2 ms |

The work is done on whole strings: in a QR code the modules are rows and columns of `'0'` and `'1'`, a mask is one XOR of a row,
the penalty rules are regular expressions and `substr_count`, Reed-Solomon runs on log/exp tables, and a PNG row is
packed into bytes with one `strtr`.

## Errors

| Exception | When |
|---|---|
| `\LengthException` | the data does not fit `maxVersion` at the level asked; for PDF417, the level, the `columns` and the `rows` |
| `\InvalidArgumentException` | a wrong argument: a character outside the mode, a version, mask, level, `columns`, `rows` or `rowHeight` out of range, no data for a PDF417, a `size` or `margin` not allowed, a `Png` smaller than the symbol or over 100 million pixels |

For data and configurations nothing else is thrown (a call with wrong PHP types is a `\TypeError`, as anywhere), and there are no exception classes of the library's own. The library writes nothing to disk,
reads nothing and keeps no global state but tables computed once.

## What it does not do

- Colours, a logo in the middle, rounded modules: they lower the contrast or cover data, and are paid for out of the error correction.
- An inverted code (light modules on a dark background): the standard allows it, many readers do not read it.
- Kanji, mixed segments chosen automatically, Micro QR, Structured Append. Mixed segments can be given by hand to `Qr\Code::of()`.
- Compact PDF417, Macro PDF417 (data over several symbols), MicroPDF417.
- Raising the level when the data fits the same version anyway: the level asked is the level written.
- Reading a code.

## Tests

PHP and the tools run in a container:

```sh
docker compose run --rm test composer install
docker compose run --rm test composer test                              # unit
docker compose run --rm test vendor/bin/phpunit --testsuite live        # read back by zbarimg and ZXingReader
```

## Credits

The algorithm follows Project Nayuki's QR Code generator (MIT); the mask penalty is
bacon/bacon-qr-code's reading of the four rules, after ZXing, so both choose the same mask.
PDF417 is written from the standard, ISO/IEC 15438:2006, its tables included; ZXing and zint were used to check it, not as a source of code.
"QR Code" is a registered trademark of DENSO WAVE INCORPORATED.

## Licence

MIT, see [LICENSE](LICENSE).
