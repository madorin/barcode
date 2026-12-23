# QR code

[All symbologies](../README.md#symbologies) · [Drawing and printing](rendering.md)

![QR code](images/qr-code.svg)

```php
use Madorin\Barcode\Qr\{Code, Level, Segment};

$code = Code::encode('https://example.com/invoice/1', Level::Q);
$code = Code::of([Segment::alphanumeric('INV-'), Segment::numeric('000123')], minVersion: 5);
```

## Options

| Option | |
|---|---|
| `level` | `Level::L`, `M` (default), `Q`, `H`: about 7, 15, 25, 30% of the code restored |
| `minVersion`, `maxVersion` | 1–40; the smallest version that fits is used, from `minVersion` up (the same size on a batch of documents) |
| `mask` | 0–7 to force one; `null`, the default, picks the one with the lowest penalty |
| `eci` | `true` declares UTF-8 with an ECI, only before data with bytes above 127; `false` by default, as today's readers detect UTF-8 themselves, and some scanners do not read a code with an ECI or paste its prefix into the text |

## Notes

`encode()` picks one mode for the whole text: numeric for digits only, alphanumeric for `0-9 A-Z space $ % * + - . / :` only,
bytes otherwise. `Code::of()` takes segments made by hand, mixed modes included, and the same options but `eci`.

The level asked is the level written, even when a higher one fits the same version.

A `Segment` refuses a character outside its mode.

## Not supported

Kanji, mixed segments chosen automatically, Micro QR, Structured Append.

## Sources

**QR code** follows Project Nayuki's QR Code generator (MIT); the mask penalty is bacon/bacon-qr-code's reading of the
four rules, after ZXing, so both choose the same mask.

"QR Code" is a registered trademark of DENSO WAVE INCORPORATED.
