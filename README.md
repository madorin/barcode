# madorin/barcode

A fast barcode generator in pure PHP, with no dependencies and no required extensions, that draws SVG and PNG:
a typical URL becomes an SVG in under a millisecond.

| Symbology | Name | Shape | Holds at most | Error correction |
|---|---|---|---|---|
| [QR code](#qr-code) | `qr` | square | 7089 digits, 4296 capitals, 2953 bytes | 4 levels |
| [EAN-13, UPC-A and EAN-8](#ean-13-upc-a-and-ean-8) | `ean` | bars, the digits under them | 13, 12 or 8 digits | none, only a check digit |
| [Code 128](#code-128), GS1-128 included | `code128` | bars, the text under them | 80 characters of ASCII, 48 as a GS1-128 | none, only a check character |
| [Data Matrix](#data-matrix), GS1 included | `datamatrix` | square or rectangle | 3116 digits, 2335 capitals, 1555 bytes | fixed by the size |
| [Code 39](#code-39) | `code39` | bars, the text under them | 80 digits, capitals and seven signs | none; a check character if asked |
| [ITF-14](#itf-14) | `itf14` | bars between two bearer bars, the digits under them | 14 digits | none, only a check digit |
| [PDF417](#pdf417) | `pdf417` | wide, stacked rows | 2710 digits, 1850 capitals, 1108 bytes | 9 levels |
| [Aztec Code](#aztec-code) | `aztec` | square, no quiet zone | 4729 digits, 3784 capitals, 2360 bytes | any percentage, 5 to 95 |

## Installation

```sh
composer require madorin/barcode
```

PHP 8.4 or later. `ext-zlib` is optional: with it, PNG files are smaller.

## Usage

```php
use Madorin\Barcode\{Aztec, Code128, Code39, DataMatrix, Ean, Itf, Pdf417, Qr};
use Madorin\Barcode\Render\{Png, Svg};

$code = Qr\Code::encode('https://example.com/invoice/1');
$code = Ean\Code::encode('4006381333931');
$code = Code128\Code::encode('INV-0001');
$code = DataMatrix\Code::encode('INV-0001');
$code = Code39\Code::encode('INV-0001');
$code = Itf\Code::encode('15400141288763');
$code = Pdf417\Code::encode('https://example.com/invoice/1');
$code = Aztec\Code::encode('https://example.com/invoice/1');

$svg = new Svg(size: 300)->render($code);
$png = new Png(size: 468)->render($code);
$uri = 'data:image/png;base64,' . base64_encode($png);
```

### By name, from a config

`Barcode` picks the classes by name, so a new symbology or format needs no change in the calling code:

```php
use Madorin\Barcode\Barcode;

$image = Barcode::render('qr', $data, 'png', ['level' => 'Q'], ['size' => 300]);

$symbology = Barcode::symbology('qr', level: 'Q');       // a Qr\Encoder
$renderer  = Barcode::renderer('svg', size: 300);        // a Render\Svg
$image     = $renderer->render($symbology->encode($data));
```

The symbologies are `qr`, `ean`, `code128`, `datamatrix`, `code39`, `itf14`, `pdf417` and `aztec`, the renderers `svg` and
`png`, in any case. The options are those of each constructor, by name and with its types: `'size' => '300'` is refused, as a string. The QR `level` and
the Data Matrix `shape` may be strings, `'Q'` and `'rectangle'`.

## Three layers

```
 input                          symbol                        output
 ─────                          ──────                        ──────
 Symbology + text   ──────►     Symbol         ──────►        Renderer → string
 Qr\Encoder(level, …)           Qr\Code                       Svg(size, margin)
 Ean\Encoder(barHeight, …)      Ean\Code                      Png(size, margin)
 Code128\Encoder(barHeight, …)  Code128\Code
 DataMatrix\Encoder(shape, …)   DataMatrix\Code
 Code39\Encoder(barHeight, …)   Code39\Code
 Itf\Encoder(barHeight, …)      Itf\Code
 Pdf417\Encoder(level, …)       Pdf417\Code
 Aztec\Encoder(level, …)        Aztec\Code
 or …\Code::encode(…)           (immutable)
```

1. **Input** says *what* is encoded and *how robustly*, and knows nothing of pixels. An `Encoder` is a `Symbology`: it
   keeps the options of `Code::encode()` in an object and checks them in its constructor.
2. **Symbol** is the result, an immutable grid of dark and light modules. `rows` is a list of strings, one a row, `'1'` a
   dark module; `width` and `height` are in modules; `dark($x, $y)` is false outside the symbol; `quietZone` is the
   margin the standard asks. `labels` is the text that goes with the modules, a list of `Label`, each a `text` with its
   place in modules: the digits of an EAN or an ITF-14, the text of a Code 128 or a Code 39; empty for the 2D codes.
3. **Output** says *how it looks*: the format, the size in pixels, the quiet zone. A renderer takes any `Symbol` and
   returns a string of bytes; `mediaType()` names its format.

## Symbologies

The options below are those of `Code::encode()` and of the `Encoder`. An EAN and an ITF-14 take only digits, a Code 128 only
ASCII, a Code 39 only 43 characters. For the four 2D codes data is any bytes, written as they are: UTF-8 is not checked. These four also take:

| Option | |
|---|---|
| `eci` | `true` declares UTF-8 with an ECI, only before data with bytes above 127; `false` by default, as today's readers detect UTF-8 themselves, and some scanners do not read a code with an ECI or paste its prefix into the text |

### QR code

```php
use Madorin\Barcode\Qr\{Code, Level, Segment};

$code = Code::encode('https://example.com/invoice/1', Level::Q);
$code = Code::of([Segment::alphanumeric('INV-'), Segment::numeric('000123')], minVersion: 5);
```

| Option | |
|---|---|
| `level` | `Level::L`, `M` (default), `Q`, `H`: about 7, 15, 25, 30% of the code restored |
| `minVersion`, `maxVersion` | 1–40; the smallest version that fits is used, from `minVersion` up (the same size on a batch of documents) |
| `mask` | 0–7 to force one; `null`, the default, picks the one with the lowest penalty |

`encode()` picks one mode for the whole text: numeric for digits only, alphanumeric for `0-9 A-Z space $ % * + - . / :` only,
bytes otherwise. `Code::of()` takes segments made by hand, mixed modes included, and the same options but `eci`.

The level asked is the level written, even when a higher one fits the same version.

### EAN-13, UPC-A and EAN-8

```php
use Madorin\Barcode\Ean\Code;

$code = Code::encode('4006381333931');                             // EAN-13
$code = Code::encode('036000291452');                              // UPC-A
$code = Code::encode('96385074');                                  // EAN-8
$code = Code::encode('400638133393', addCheckDigit: true);         // EAN-13, the last digit computed
$code->digits;                                                     // '4006381333931'
```

| Option | |
|---|---|
| `addCheckDigit` | `false` by default: the data is complete, 13, 12 or 8 digits, and its check digit is verified; `true`: it comes without one, 12, 11 or 7 digits, and it is computed |
| `barHeight` | 10–200 modules, without the ends of the guard bars and the digits; `null`, the default, is the nominal height: 70 for EAN-13 and UPC-A, 56 for EAN-8 |
| `text` | `true` by default; `false` leaves out the digits, which GS1 requires, for a caller that sets them itself; the guard bars stay long |

- **Format:** the count of digits tells it. Spaces and hyphens, as in an ISBN, are for the caller to take out.
- **UPC-A:** give its 12 digits as they are. With a `0` in front it is an EAN-13: the same bars, but the digits laid out as on
  one. A scanner may report either form.
- **12 digits** are a UPC-A, or with `addCheckDigit` an EAN-13 without its last digit. Without the option, such an EAN-13 is
  refused nine times in ten, for a wrong check digit; the tenth it passes for a UPC-A, so ask for it.
  Never ask for it with a complete UPC-A: its 12 digits would become another valid number, an EAN-13, with no error.
- **A leading `0`:** many UPC-A begin with one, and a spreadsheet or an integer column drops it, so keep the numbers as strings:
  the 11 digits left are refused, but with `addCheckDigit` they become another valid number.
- **Check digit:** a wrong one is refused, not corrected, as it usually means a mistake in another digit.
- **Quiet zone:** 7 modules for EAN-8, 9 for UPC-A and 11 for EAN-13, where the standard asks 11 on the left and 7 on the right.
  The first digit of an EAN-13 is in it, and the first and the last of a UPC-A, so a `margin` under 9 is refused for both, unless
  `text` is `false`.
- **Bars:** each is a whole number of modules. The thirteenth of a module by which GS1 adjusts those of 1, 2, 7 and 8 is left
  out, as pixels cannot show it.

At the till GS1 allows a module of 0.264 to 0.66 mm, 0.33 nominal, and bars at least as high as the nominal ones in proportion,
so a lower `barHeight` is for other uses. With the default margin, print at these sizes, without scaling:

| Printer | Pixels a module | Module | `size`, EAN-13 | `size`, UPC-A | `size`, EAN-8 |
|---|---|---|---|---|---|
| 203 dpi | 3 | 0.375 mm | 351 | 339 | 243 |
| 300 dpi | 4 | 0.339 mm | 468 | 452 | 324 |
| 600 dpi | 8 | 0.339 mm | 936 | 904 | 648 |
| any, from SVG | | 0.33 mm | 38.61 mm wide | 37.29 mm wide | 26.73 mm wide |

On a screen take at least 2 pixels a module: at one, zbarimg does not read them all, and the small digits of a UPC-A are hard to
make out.

### Code 128

```php
use Madorin\Barcode\Code128\Code;

$code = Code::encode('INV-0001');
$code = Code::encode('INV-0001', barHeight: 40, text: false);
$code = Code::encode("01095011015300031726063010AB-123\x1D21456", gs1: true);
$code->text;                                                       // '(01)09501101530003(17)260630(10)AB-123(21)456'
```

| Option | |
|---|---|
| `gs1` | `true` makes it a GS1-128; `false` by default |
| `barHeight` | 10–200 modules, without the text; `null`, the default, is 50, or 65 with `gs1` |
| `text` | `true` by default; `false` leaves the text out |

- **Data:** ASCII, control characters included, at most 80 characters; that limit is ours, for print, as the standard has none.
  Bytes above 127 are refused: ZBar would read them wrong with no error, so take a 2D code for them.
- **Code sets:** it switches between the three by itself, for the shortest symbol: 11 modules a character, 5.5 a digit in a run
  of them, and 35 more.
- **Text:** a control character is shown as a space. A long number is written smaller, to stay under its bars.

With the default margin `size` is (`$code->width` + 20) × the pixels of a module. The modules usual on labels, printed without
scaling:

| Printer | Pixels a module | Module | `size` of `INV-0001`, 112 modules |
|---|---|---|---|
| 203 dpi | 2 | 0.250 mm | 264 |
| 300 dpi | 3 | 0.254 mm | 396 |
| 600 dpi | 6 | 0.254 mm | 792 |
| any, from SVG | | 0.25 mm | 33 mm wide |

On a screen take at least 2 pixels a module: at one, zbarimg does not read them all, and now and then reads one wrong. An SVG needs
a `size` that is a multiple of the width with the quiet zone, or at least 2.5 pixels a module: at 2.26, where a bar of one module is
drawn as 2 or as 3 pixels, ZXingReader misses some.

**GS1-128** takes the same data as a GS1 DataMatrix: the element string as it is transmitted, without parentheses, and with
`"\x1D"` after a field of variable length that is not the last. At most 48 characters, separators included. The fields are told
apart by the first digits of each, to show them with parentheses, and data where that fails is refused, with `text: false` too:

| Data | Message |
|---|---|
| `(01)09501101530003` | `no GS1 application identifier begins with '(0', at '(01)09501101530003'; give the data without parentheses` |
| `01095011015300` | `the GS1 field 01 takes 14 digits, got '095011015300'` |
| `10A B` | `GS1 data cannot have the byte 0x20` |
| `"\x1D"` at the end, or two in a row | `an empty GS1 field: "\x1D" goes only between two fields` |
| `10` | `the GS1 field '10' has no data or a wrong identifier` |

- **A separator that is missing cannot be found:** `10AB-12321456` is a valid batch number, `AB-12321456`, though a batch `AB-123`
  and a serial number `456` were meant. Only the text under the bars shows it, so look at it.
- **Not checked:** check digits, dates, the length of the fields of variable length, which identifiers exist or go together.

GS1 asks for a module of at least 0.495 mm, with less only where there is no room, bars 31.75 mm high, which 65 modules are, and a
symbol of at most 165.10 mm, which is not checked: at 0.495 mm that is 333 modules with the quiet zone.

| Printer | Pixels a module | Module | `size` of an SSCC, 156 modules |
|---|---|---|---|
| 203 dpi | 4 | 0.500 mm | 704 |
| 300 dpi | 6 | 0.508 mm | 1056 |
| 600 dpi | 12 | 0.508 mm | 2112 |
| any, from SVG | | 0.495 mm | 87.12 mm wide |

### Data Matrix

```php
use Madorin\Barcode\DataMatrix\{Code, Shape};

$code = Code::encode('INV-0001');                                  // the smallest square
$code = Code::encode('INV-0001', Shape::Rectangle);                // the smallest rectangle
$code = Code::encode('INV-0001', rows: 32, columns: 32);           // exactly that size
$code = Code::encode("01095011015300031726063010AB-123\x1D21456", gs1: true);
```

| Option | |
|---|---|
| `shape` | `Shape::Square` (default) or `Shape::Rectangle`: the smallest size of it that holds the data is used |
| `rows`, `columns` | given together, exactly that size, of either shape, filled with pads (the same size on a batch of labels); `null`, the default, picks it |
| `gs1` | `true` makes it a GS1 DataMatrix; `false` by default; not together with `eci` |

| Shape | Sizes, rows × columns | The largest holds |
|---|---|---|
| square | 10, 12, 14, 16, 18, 20, 22, 24, 26, 32, 36, 40, 44, 48, 52, 64, 72, 80, 88, 96, 104, 120, 132, 144 a side | 3116 digits, 2335 capitals, 1555 bytes |
| rectangle | 8 × 18, 8 × 32, 12 × 26, 12 × 36, 16 × 36, 16 × 48 | 98 digits, 72 capitals, 47 bytes |

- **Encodation:** ECC 200, the only kind in the current standard; it switches between the six schemes by itself, for the
  fewest codewords.
- **Error correction:** the size fixes it, from 62% of the codewords in a 10 × 10 to 28% in a 144 × 144. For more ask for a
  larger size, though the room it adds is filled with pads, and its correction covers them too.
- **GS1:** the data is the element string as it is transmitted: without parentheses, and with `"\x1D"` after a field of
  variable length that is not the last. The application identifiers, their lengths and check digits are not checked.
- **Quiet zone:** the one module the standard asks is little on a crowded label; `margin` raises it.
- **144 × 144:** the error correction is laid out as the 2024 edition of the standard clarifies; an old reader may know
  only the other layout, which many encoders write. Without a size asked, it matters over 1304 codewords of data.

### Code 39

```php
use Madorin\Barcode\Code39\Code;

$code = Code::encode('INV-0001');
$code = Code::encode('12345/ABCDE', addCheckCharacter: true);
$code->text;                                                       // '12345/ABCDET'
```

| Option | |
|---|---|
| `addCheckCharacter` | `true` adds the check character of modulo 43, to the bars and to the text; `false` by default |
| `barHeight` | 10–200 modules, without the text; `null`, the default, is 50 |
| `text` | `true` by default; `false` leaves the text out |

- **Data:** `0-9 A-Z`, the space and `- . $ / + %`, at most 80 characters, a limit of ours, for print. Small letters are refused,
  not turned into capitals. Where nothing asks for Code 39, Code 128 takes them, and less room.
- **`$ / + %` in front of a letter are not safe:** in Full ASCII, an extension with the same bars, such a pair is another character,
  and some readers apply it by themselves. ZXingReader returns `12!5` for `12/A5` and `a1` for `+A1`; zbarimg returns what was
  written. They are not refused, as they are valid. Full ASCII itself is left out; who needs it writes the pairs.
- **Check character:** a reader reports it as data unless it is set up to check it. Unlike the check digit of an EAN, one that is
  in the data already is not verified: any last character is valid, so nothing tells that it is there. It may be a space, which
  the text cannot show.
- **Asterisks:** the start and the stop, often written as `*`, are added by themselves and not shown, as no reader returns them.
- **A space in front** tells some readers to wait for another symbol and join the two.
- **Bars:** a wide one is three modules.

With the default margin `size` is (`$code->width` + 20) × the pixels of a module, and the width 16 modules a character and 31 more:

| Printer | Pixels a module | Module | `size` of `INV-0001`, 159 modules |
|---|---|---|---|
| 203 dpi | 2 | 0.250 mm | 358 |
| 300 dpi | 3 | 0.254 mm | 537 |
| 600 dpi | 6 | 0.254 mm | 1074 |
| any, from SVG | | 0.25 mm | 44.75 mm wide |

MIL-STD-1189B, where it applies, asks for more: a quiet zone of at least 6.35 mm, so `margin: 25` at 0.254 mm; a text of at least
2.39 mm, so a module of 0.3 mm or more; and at most 30 characters.

### ITF-14

```php
use Madorin\Barcode\Itf\Code;

$code = Code::encode('15400141288763');
$code = Code::encode('1540014128876', addCheckDigit: true);        // the last digit computed
$code->digits;                                                     // '15400141288763'
```

| Option | |
|---|---|
| `addCheckDigit` | `false` by default: the data is complete, 14 digits, and its check digit is verified; `true`: it comes without one, 13 digits, and it is computed |
| `barHeight` | 20–400 modules, **two to a narrow bar**, without the bearer bars and the digits; `null`, the default, is 130 |
| `bearerBars` | `true` by default; `false` leaves out the bars above and below, for a carton that has them printed already |
| `text` | `true` by default; `false` leaves the digits out |

- **A module is half a narrow bar here**, as GS1 targets wide bars 2.5 times the narrow ones: 5 modules and 2. So everything in
  modules counts double: the quiet zone is 20, for ten narrow bars.
- **A shorter GTIN** takes zeros in front, which are not added silently: the first digit says the level of packaging.
- **A complete EAN-13 has 13 digits too**, so never ask for `addCheckDigit` with one: it would become another valid number, with no
  error. Without the option it is refused.
- **Bearer bars:** they keep a slanted scan from reading a part of the digits as a shorter number, which any ITF allows, so GS1
  requires them where they can be printed. The full frame, for printing plates, is left out.

GS1 asks for a narrow bar of 0.495 to 1.016 mm, at least 0.635 when printed directly on corrugated board, and bars 31.75 mm high,
which the default is. With the default margin, print at these sizes, without scaling:

| Printer | Pixels a module | Narrow bar | `size` |
|---|---|---|---|
| 203 dpi | 2 | 0.500 mm | 562 |
| 300 dpi | 3 | 0.508 mm | 843 |
| 600 dpi | 6 | 0.508 mm | 1686 |
| any, from SVG | | 0.495 mm | 69.55 mm wide |

### PDF417

```php
use Madorin\Barcode\Pdf417\Code;

$code = Code::encode('https://example.com/invoice/1');             // level and shape chosen
$code = Code::encode('https://example.com/invoice/1', level: 4, columns: 9);
```

| Option | |
|---|---|
| `level` | 0–8: 2, 4, 8 … 512 codewords of error correction; `null`, the default, is the level the standard recommends for the amount of data, 2 to 5 |
| `columns` | 1–30, of data; `null`, the default, picks the shape: about twice as wide as high or, with `rows`, the narrowest that holds the data |
| `rows` | 3–90, exactly that many, filled with pads (with `columns`, the same size on a batch of documents); `null`, the default, takes what is needed |
| `rowHeight` | 3–10 modules, 3 by default |

A symbol has at most 928 codewords, error correction included, so `columns` × `rows` cannot be more:

| At most | digits | capitals and spaces | bytes |
|---|---|---|---|
| level 0 | 2710 | 1850 | 1108 |
| level 5, the one recommended for that much | 2528 | 1726 | 1034 |

- **Modes:** it switches between text, digits and bytes by itself. Characters other than capitals and spaces may cost
  more, as they switch sub-modes.
- **Level:** data that does not fit the recommended one is refused, not written with a lower one: that has to be asked for.
- **What was chosen** is in `level`, `columns`, `rowCount` and `rowHeight`. `rowCount` is the rows of the symbol; `rows`, as
  for any `Symbol`, is the grid of modules, where each of them is repeated `rowHeight` times.

### Aztec Code

```php
use Madorin\Barcode\Aztec\Code;

$code = Code::encode('https://example.com/invoice/1');                              // 23%, the smallest size
$code = Code::encode('https://example.com/invoice/1', level: 33, compact: false, layers: 8);
```

| Option | |
|---|---|
| `level` | 5–95: the least error correction, in percent of the symbol; 23 by default, the usual recommendation |
| `compact` | `true` for the compact format, `false` for the full one; `null`, the default, takes whichever is smaller |
| `layers` | 1–32, 1–4 when compact, exactly that many; `null`, the default, takes what is needed |

| Format | Layers | Modules a side | The largest holds, at level 23 | at level 5 |
|---|---|---|---|---|
| compact | 1–4 | 15, 19, 23, 27 | 108 digits, 88 capitals, 52 bytes | 126 digits, 102 capitals, 61 bytes |
| full | 1–32 | 19–151 | 3832 digits, 3067 capitals, 1914 bytes | 4729 digits, 3784 capitals, 2360 bytes |

- **Modes:** it switches between the five modes and bytes by itself, for the fewest bits. A few contents, long runs of zero
  bits or of ones, take a little more, so at the limit not all data of the same length fits.
- **Level:** all the room that data leaves goes to error correction, so the real level is usually above the one asked. ZXing
  counts the percentage from the data and not from the symbol, so the same number there means less.
- **The same size on a batch:** give both `compact` and `layers`, as 1 to 4 layers alone may be of either format. What was
  chosen is in the properties of the same names.
- **Quiet zone:** it needs none, so by default the image has no margin; where the page around is dark, take a `margin` of 1
  or 2.

## Drawing options

| | `Svg` | `Png` |
|---|---|---|
| `size` | the width in pixels, quiet zone included; `null` (default) leaves width and height out, so the image takes its container's | the same, 1–10 000; required. An image higher than wide may have at most 100 million pixels |
| `margin` | the quiet zone in modules on each side, 0–100; `null` (default) is the one the symbology asks: 4 for QR, 11 for EAN-13, 9 for UPC-A, 7 for EAN-8, 10 for Code 128, 1 for Data Matrix, 10 for Code 39, 20 for ITF-14, 2 for PDF417, 0 for Aztec. One that would cut the digits of an EAN is refused | the same |
| `compress` | | `false` writes stored deflate blocks even with zlib loaded |

The height follows from the width. The colours are fixed, black modules on an opaque white background, drawn always:
without it the quiet zone vanishes on a coloured page.

A PNG is exactly `size` pixels wide: a module takes the largest whole number of pixels that fits, and what is left goes to
the quiet zone, above and below too. On a wide symbol that shows as a blank band, so take a `size` that is a multiple of the
width with the quiet zone: `$code->width + 2 * $code->quietZone`.

The options are also public properties of the same names, so they travel as an array: `new Svg(...$options)` and
`get_object_vars($svg)`.

## Errors

| Exception | When |
|---|---|
| `\LengthException` | the data does not fit the largest symbol the options allow, or is over the 80 characters of a Code 128, 48 with `gs1`, or of a Code 39 |
| `\InvalidArgumentException` | an option out of range or that excludes another, a character outside the mode of a `Segment`, an EAN that is not 13 or 8 digits, or 12 for a UPC-A, or has a wrong check digit, an ITF-14 that is not 14 or has a wrong one, a `margin` that would cut its digits, a byte above 127 for a Code 128, fields of a GS1-128 that cannot be told apart, a character that Code 39 does not have, no data for either, a Data Matrix, a PDF417 or an Aztec Code, a `Png` smaller than the symbol or over 100 million pixels; through `Barcode`, also a name or an option not known, a required option missing or one of the wrong type |

Nothing else is thrown for data and configurations. Calling a constructor directly with an unknown option is an `\Error` and
with a wrong type a `\TypeError`, as anywhere in PHP. The library writes nothing to disk, reads nothing and keeps no
global state but the tables it computes.

## Speed

Measured on PHP 8.4 CLI in the test image, default settings, best of five runs:

| | QR code | Data Matrix | PDF417 | Aztec Code |
|---|---|---|---|---|
| a 64-character URL encoded | 0.7 ms | 0.11 ms | 0.04 ms | 0.17 ms |
| the same, encoded and drawn as SVG | 0.8 ms | 0.16 ms | 0.15 ms | 0.21 ms |
| 1000 characters of text encoded | | 1.8 ms | 0.8 ms | 2.2 ms |
| random bytes, about the most it holds | 9.5 ms (2953, level L) | 3.1 ms (1555) | 0.9 ms (1033, level 5) | 6.7 ms (1900) |

A QR code of a URL is drawn as a PNG of 300 px in 0.25 ms, of 1000 px in 0.65 ms.

An EAN-13 is encoded in 0.003 ms, encoded and drawn as SVG in 0.06 ms, and drawn as a PNG of 351 px in 0.6 ms, of 1000 px in
2 ms, most of it for the digits.

A Code 128 of 11 characters is encoded in 0.015 ms, encoded and drawn as SVG in 0.05 ms, and drawn as a PNG of 616 px, 4 pixels
a module, in 0.7 ms; one of 80 characters takes 0.1, 0.3 and 2.1 ms, a GS1-128
of four fields 0.05, 0.2 and 1.9 ms. A Code 39 of 8 characters is encoded
in 0.004 ms, with SVG in 0.03 ms, and drawn as a PNG of 358 px in 0.3 ms. An ITF-14 is encoded in 0.008 ms, with SVG in 0.06 ms, and drawn as a PNG of 562 px in 1.0 ms.

The work is done on whole strings: a QR mask is one XOR of a row and its penalty regular expressions and `substr_count`, a
step of Reed-Solomon over bytes is one XOR, a PNG row is packed with one `strtr`.

## What it does not do

- **Any symbology:** reading a code; colours, a logo in the middle, rounded modules, which lower the contrast or cover data
  and are paid for out of the error correction; an inverted code, light on dark, which many readers do not read.
- **QR code:** Kanji, mixed segments chosen automatically, Micro QR, Structured Append.
- **EAN and UPC:** UPC-E, the add-ons of 2 and 5 digits, the `<` and `>` marks of the quiet
  zone; the GS1 prefix is not checked, nor that the number is assigned.
- **Code 128:** characters above 127 (FNC4), joining symbols (FNC2), reader programming (FNC3), code sets chosen by hand; the full
  check of GS1 data, GS1 Composite.
- **Data Matrix:** the long rectangles (DMRE), Structured Append, Macro 05 and 06, reader programming.
- **Code 39:** Full ASCII; another ratio of wide to narrow; other check characters, which the caller adds to the data.
- **ITF-14:** general ITF, of another count of digits; the full frame of bearer bars; digits in groups.
- **PDF417:** Compact PDF417, Macro PDF417 (data over several symbols), MicroPDF417.
- **Aztec Code:** GS1, Aztec Runes, Structured Append, reader initialisation.

## Tests

PHP and the tools run in a container:

```sh
docker compose run --rm test composer install
docker compose run --rm test composer test                              # unit
docker compose run --rm test vendor/bin/phpunit --testsuite live        # read back by zbarimg and ZXingReader
```

## Credits

- **QR code** follows Project Nayuki's QR Code generator (MIT); the mask penalty is bacon/bacon-qr-code's reading of the
  four rules, after ZXing, so both choose the same mask.
- **EAN-13, UPC-A and EAN-8** are not written from the full text of their standard, ISO/IEC 15420:2025, which was not read. The digit
  patterns, the parities and the dimensions are those of the GS1 General Specifications, release 26.0, chapter 5.2. Checked by
  results: the same bars as zint, and read back by zxing-cpp and ZBar, on clean images; no printed symbol was tried. No code
  comes from them, and the shapes of the digits, as of all the text, are our own, not OCR-B, which GS1 recommends but does not require.
- **Code 128 and GS1-128** are not written from the standard, ISO/IEC 15417:2007, of which only the publisher's preview was read, without the
  rules. The table of characters, most of the rules and all those of GS1-128 are from the GS1 General Specifications, release 26.0, chapters 4.14, 5.4 and 7.8; the
  usual module and height of the bars are general knowledge. Checked by results: symbols as wide as those of zint, and read back
  by zxing-cpp and ZBar, on clean images; no printed symbol was tried. No code comes from them.
- **Data Matrix** is not written from the full text of its standard, ISO/IEC 16022:2024, of which only the public sample
  was read: it covers the ASCII and C40 encodation. The rest comes from general knowledge of the symbology and was checked
  by results: the same symbols as zint in all 30 sizes, and read back by ZXing-cpp, on clean images. No code comes from them.
- **Code 39** is not written from its current standard, ISO/IEC 16388:2023, of which only the publisher's preview was read, without
  the rules; where it may differ is not known. The patterns, the check character and the dimensions are those of MIL-STD-1189B of
  1989, since cancelled. Checked by results: the same wide and narrow elements as zint, and read back by zxing-cpp and ZBar, on
  clean images; no printed symbol was tried. No code comes from them.
- **ITF-14** is not written from the standard of the symbology, ISO/IEC 16390:2007, of which only the publisher's preview was read,
  without the rules. The patterns, the dimensions and the rules are those of the GS1 General Specifications, release 26.0, chapter
  5.3. Checked by results: the same wide and narrow elements as zint, and read back by zxing-cpp and ZBar, on clean images; no
  printed symbol was tried. No code comes from them.
- **PDF417** is written from the standard, ISO/IEC 15438:2006, its tables included; ZXing and zint were used to check it,
  not as a source of code.
- **Aztec Code** is not written from the full text of its standard, ISO/IEC 24778:2024, which was not consulted: only the
  publisher's preview, without the rules, was read. They come from the behaviour of ZXing, zxing-cpp and zint and were checked
  by results: the same symbols as zint in all 36 sizes, and read back by zxing-cpp, on clean images. No code comes from them.

"QR Code" is a registered trademark of DENSO WAVE INCORPORATED.

## Licence

MIT, see [LICENSE](LICENSE).
