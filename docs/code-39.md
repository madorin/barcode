# Code 39

[All symbologies](../README.md#symbologies) · [Drawing and printing](rendering.md)

![Code 39](images/code-39.svg)

```php
use Madorin\Barcode\Code39\Code;

$code = Code::encode('INV-0001');
$code = Code::encode('12345/ABCDE', addCheckCharacter: true);
$code->text;                                                       // '12345/ABCDET'
```

## Options

| Option | |
|---|---|
| `addCheckCharacter` | `true` adds the check character of modulo 43, to the bars and to the text; `false` by default |
| `barHeight` | 10–200 modules, without the text; `null`, the default, is 50 |
| `text` | `true` by default; `false` leaves the text out |

## Notes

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

## Print sizes

With the default margin `size` is (`$code->width` + 20) × the pixels of a module, and the width 16 modules a character and 31 more:

| Printer | Pixels a module | Module | `size` of `INV-0001`, 159 modules |
|---|---|---|---|
| 203 dpi | 2 | 0.250 mm | 358 |
| 300 dpi | 3 | 0.254 mm | 537 |
| 600 dpi | 6 | 0.254 mm | 1074 |
| any, from SVG | | 0.25 mm | 44.75 mm wide |

MIL-STD-1189B, where it applies, asks for more: a quiet zone of at least 6.35 mm, so `margin: 25` at 0.254 mm; a text of at least
2.39 mm, so a module of 0.3 mm or more; and at most 30 characters.

## Not supported

Full ASCII; another ratio of wide to narrow; other check characters, which the caller adds to the data.

## Sources

**Code 39** is not written from its current standard, ISO/IEC 16388:2023, of which only the publisher's preview was read, without
the rules; where it may differ is not known. The patterns, the check character and the dimensions are those of MIL-STD-1189B of
1989, since cancelled. Checked by results: the same wide and narrow elements as zint, and read back by zxing-cpp and ZBar, on
clean images; no printed symbol was tried. No code comes from them.
