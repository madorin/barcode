# Data Matrix

[All symbologies](../README.md#symbologies) · [Drawing and printing](rendering.md)

![Data Matrix, square](images/data-matrix.svg) ![Data Matrix, rectangle](images/data-matrix-rectangle.svg)

```php
use Madorin\Barcode\DataMatrix\{Code, Shape};

$code = Code::encode('INV-0001');                                  // the smallest square
$code = Code::encode('INV-0001', Shape::Rectangle);                // the smallest rectangle
$code = Code::encode('INV-0001', rows: 32, columns: 32);           // exactly that size
$code = Code::encode("01095011015300031726063010AB-123\x1D21456", gs1: true);
```

## Options

| Option | |
|---|---|
| `shape` | `Shape::Square` (default) or `Shape::Rectangle`: the smallest size of it that holds the data is used |
| `rows`, `columns` | given together, exactly that size, of either shape, filled with pads (the same size on a batch of labels); `null`, the default, picks it |
| `gs1` | `true` makes it a GS1 DataMatrix; `false` by default; not together with `eci` |
| `eci` | `true` declares UTF-8 with an ECI, only before data with bytes above 127; `false` by default, as today's readers detect UTF-8 themselves, and some scanners do not read a code with an ECI or paste its prefix into the text |

## Sizes

| Shape | Sizes, rows × columns | The largest holds |
|---|---|---|
| square | 10, 12, 14, 16, 18, 20, 22, 24, 26, 32, 36, 40, 44, 48, 52, 64, 72, 80, 88, 96, 104, 120, 132, 144 a side | 3116 digits, 2335 capitals, 1555 bytes |
| rectangle | 8 × 18, 8 × 32, 12 × 26, 12 × 36, 16 × 36, 16 × 48 | 98 digits, 72 capitals, 47 bytes |

## Notes

- **Encodation:** ECC 200, the only kind in the current standard; it switches between the six schemes by itself, for the
  fewest codewords.
- **Error correction:** the size fixes it, from 62% of the codewords in a 10 × 10 to 28% in a 144 × 144. For more ask for a
  larger size, though the room it adds is filled with pads, and its correction covers them too.
- **GS1:** the data is the element string as it is transmitted: without parentheses, and with `"\x1D"` after a field of
  variable length that is not the last. The application identifiers, their lengths and check digits are not checked.
- **Quiet zone:** the one module the standard asks is little on a crowded label; `margin` raises it.
- **144 × 144:** the error correction is laid out as the 2024 edition of the standard clarifies; an old reader may know
  only the other layout, which many encoders write. Without a size asked, it matters over 1304 codewords of data.

## Not supported

The long rectangles (DMRE), Structured Append, Macro 05 and 06, reader programming.

## Sources

**Data Matrix** is not written from the full text of its standard, ISO/IEC 16022:2024, of which only the public sample
was read: it covers the ASCII and C40 encodation. The rest comes from general knowledge of the symbology and was checked
by results: the same symbols as zint in all 30 sizes, and read back by ZXing-cpp, on clean images. No code comes from them.
