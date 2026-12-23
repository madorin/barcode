# Code 128 and GS1-128

[All symbologies](../README.md#symbologies) · [Drawing and printing](rendering.md)

![Code 128](images/code-128.svg)

```php
use Madorin\Barcode\Code128\Code;

$code = Code::encode('INV-0001');
$code = Code::encode('INV-0001', barHeight: 40, text: false);
$code = Code::encode("01095011015300031726063010AB-123\x1D21456", gs1: true);
$code->text;                                                       // '(01)09501101530003(17)260630(10)AB-123(21)456'
```

## Options

| Option | |
|---|---|
| `gs1` | `true` makes it a GS1-128; `false` by default |
| `barHeight` | 10–200 modules, without the text; `null`, the default, is 50, or 65 with `gs1` |
| `text` | `true` by default; `false` leaves the text out |

## Notes

- **Data:** ASCII, control characters included, at most 80 characters; that limit is ours, for print, as the standard has none.
  Bytes above 127 are refused: ZBar would read them wrong with no error, so take a 2D code for them.
- **Code sets:** it switches between the three by itself, for the shortest symbol: 11 modules a character, 5.5 a digit in a run
  of them, and 35 more.
- **Text:** a control character is shown as a space. A long number is written smaller, to stay under its bars.

## Print sizes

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

## GS1-128

![GS1-128](images/gs1-128.svg)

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

## Not supported

Characters above 127 (FNC4), joining symbols (FNC2), reader programming (FNC3), code sets chosen by hand; the full check of GS1
data, GS1 Composite.

## Sources

**Code 128 and GS1-128** are not written from the standard, ISO/IEC 15417:2007, of which only the publisher's preview was read,
without the rules. The table of characters, most of the rules and all those of GS1-128 are from the GS1 General Specifications,
release 26.0, chapters 4.14, 5.4 and 7.8; the usual module and height of the bars are general knowledge. Checked by results:
symbols as wide as those of zint, and read back by zxing-cpp and ZBar, on clean images; no printed symbol was tried. No code
comes from them.
