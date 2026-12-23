# Speed

[Back to the README](../README.md)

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

The other linear codes, each PNG at the size given:

| | encoded | encoded and drawn as SVG | drawn as PNG |
|---|---|---|---|
| Code 128, 11 characters | 0.015 ms | 0.05 ms | 0.7 ms (616 px) |
| Code 128, 80 characters | 0.1 ms | 0.3 ms | 2.1 ms (3740 px) |
| GS1-128, four fields | 0.05 ms | 0.2 ms | 1.9 ms (1364 px) |
| Code 39, 8 characters | 0.004 ms | 0.03 ms | 0.3 ms (358 px) |
| ITF-14 | 0.008 ms | 0.06 ms | 1.0 ms (562 px) |

The work is done on whole strings: a QR mask is one XOR of a row and its penalty regular expressions and `substr_count`, a
step of Reed-Solomon over bytes is one XOR, a PNG row is packed with one `strtr`.
