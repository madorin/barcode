# ITF-14

[All symbologies](../README.md#symbologies) · [Drawing and printing](rendering.md)

![ITF-14](images/itf-14.svg)

```php
use Madorin\Barcode\Itf\Code;

$code = Code::encode('15400141288763');
$code = Code::encode('1540014128876', addCheckDigit: true);        // the last digit computed
$code->digits;                                                     // '15400141288763'
```

## Options

| Option | |
|---|---|
| `addCheckDigit` | `false` by default: the data is complete, 14 digits, and its check digit is verified; `true`: it comes without one, 13 digits, and it is computed |
| `barHeight` | 20–400 modules, **two to a narrow bar**, without the bearer bars and the digits; `null`, the default, is 130 |
| `bearerBars` | `true` by default; `false` leaves out the bars above and below, for a carton that has them printed already |
| `text` | `true` by default; `false` leaves the digits out |

## Notes

- **A module is half a narrow bar here**, as GS1 targets wide bars 2.5 times the narrow ones: 5 modules and 2. So everything in
  modules counts double: the quiet zone is 20, for ten narrow bars.
- **A shorter GTIN** takes zeros in front, which are not added silently: the first digit says the level of packaging.
- **A complete EAN-13 has 13 digits too**, so never ask for `addCheckDigit` with one: it would become another valid number, with no
  error. Without the option it is refused.
- **Bearer bars:** they keep a slanted scan from reading a part of the digits as a shorter number, which any ITF allows, so GS1
  requires them where they can be printed. The full frame, for printing plates, is left out.

## Print sizes

GS1 asks for a narrow bar of 0.495 to 1.016 mm, at least 0.635 when printed directly on corrugated board, and bars 31.75 mm high,
which the default is. With the default margin, print at these sizes, without scaling:

| Printer | Pixels a module | Narrow bar | `size` |
|---|---|---|---|
| 203 dpi | 2 | 0.500 mm | 562 |
| 300 dpi | 3 | 0.508 mm | 843 |
| 600 dpi | 6 | 0.508 mm | 1686 |
| any, from SVG | | 0.495 mm | 69.55 mm wide |

## Not supported

General ITF, of another count of digits; the full frame of bearer bars; digits in groups.

## Sources

**ITF-14** is not written from the standard of the symbology, ISO/IEC 16390:2007, of which only the publisher's preview was read,
without the rules. The patterns, the dimensions and the rules are those of the GS1 General Specifications, release 26.0, chapter
5.3. Checked by results: the same wide and narrow elements as zint, and read back by zxing-cpp and ZBar, on clean images; no
printed symbol was tried. No code comes from them.
