# Aztec Code

[All symbologies](../README.md#symbologies) · [Drawing and printing](rendering.md)

![Aztec Code](images/aztec-code.svg)

```php
use Madorin\Barcode\Aztec\Code;

$code = Code::encode('https://example.com/invoice/1');                              // 23%, the smallest size
$code = Code::encode('https://example.com/invoice/1', level: 33, compact: false, layers: 8);
```

## Options

| Option | |
|---|---|
| `level` | 5–95: the least error correction, in percent of the symbol; 23 by default, the usual recommendation |
| `compact` | `true` for the compact format, `false` for the full one; `null`, the default, takes whichever is smaller |
| `layers` | 1–32, 1–4 when compact, exactly that many; `null`, the default, takes what is needed |
| `eci` | `true` declares UTF-8 with an ECI, only before data with bytes above 127; `false` by default, as today's readers detect UTF-8 themselves, and some scanners do not read a code with an ECI or paste its prefix into the text |

## Sizes

| Format | Layers | Modules a side | The largest holds, at level 23 | at level 5 |
|---|---|---|---|---|
| compact | 1–4 | 15, 19, 23, 27 | 108 digits, 88 capitals, 52 bytes | 126 digits, 102 capitals, 61 bytes |
| full | 1–32 | 19–151 | 3832 digits, 3067 capitals, 1914 bytes | 4729 digits, 3784 capitals, 2360 bytes |

## Notes

- **Modes:** it switches between the five modes and bytes by itself, for the fewest bits. A few contents, long runs of zero
  bits or of ones, take a little more, so at the limit not all data of the same length fits.
- **Level:** all the room that data leaves goes to error correction, so the real level is usually above the one asked. ZXing
  counts the percentage from the data and not from the symbol, so the same number there means less.
- **The same size on a batch:** give both `compact` and `layers`, as 1 to 4 layers alone may be of either format. What was
  chosen is in the properties of the same names.
- **Quiet zone:** it needs none, so by default the image has no margin; where the page around is dark, take a `margin` of 1
  or 2.

## Not supported

GS1, Aztec Runes, Structured Append, reader initialisation.

## Sources

**Aztec Code** is not written from the full text of its standard, ISO/IEC 24778:2024, which was not consulted: only the
publisher's preview, without the rules, was read. They come from the behaviour of ZXing, zxing-cpp and zint and were checked
by results: the same symbols as zint in all 36 sizes, and read back by zxing-cpp, on clean images. No code comes from them.
