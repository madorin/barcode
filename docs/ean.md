# EAN-13, UPC-A and EAN-8

[All symbologies](../README.md#symbologies) · [Drawing and printing](rendering.md)

![EAN-13](images/ean-13.svg) ![UPC-A](images/upc-a.svg) ![EAN-8](images/ean-8.svg)

```php
use Madorin\Barcode\Ean\Code;

$code = Code::encode('4006381333931');                             // EAN-13
$code = Code::encode('036000291452');                              // UPC-A
$code = Code::encode('96385074');                                  // EAN-8
$code = Code::encode('400638133393', addCheckDigit: true);         // EAN-13, the last digit computed
$code->digits;                                                     // '4006381333931'
```

## Options

| Option | |
|---|---|
| `addCheckDigit` | `false` by default: the data is complete, 13, 12 or 8 digits, and its check digit is verified; `true`: it comes without one, 12, 11 or 7 digits, and it is computed |
| `barHeight` | 10–200 modules, without the ends of the guard bars and the digits; `null`, the default, is the nominal height: 70 for EAN-13 and UPC-A, 56 for EAN-8 |
| `text` | `true` by default; `false` leaves out the digits, which GS1 requires, for a caller that sets them itself; the guard bars stay long |

## Notes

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

## Print sizes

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

## Not supported

UPC-E, the add-ons of 2 and 5 digits, the `<` and `>` marks of the quiet zone. The GS1 prefix is not checked, nor that the
number is assigned.

## Sources

**EAN-13, UPC-A and EAN-8** are not written from the full text of their standard, ISO/IEC 15420:2025, which was not read. The digit
patterns, the parities and the dimensions are those of the GS1 General Specifications, release 26.0, chapter 5.2. Checked by
results: the same bars as zint, and read back by zxing-cpp and ZBar, on clean images; no printed symbol was tried. No code
comes from them, and the shapes of the digits, as of all the text, are our own, not OCR-B, which GS1 recommends but does not
require.
