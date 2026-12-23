# Project conventions


## Comments

- No comment by default.
- Comment only what the code cannot say, e.g. why not the obvious alternative.
- Keep it short, one line preferred. Longer rationale goes in the commit message.


## Tests

- Commit only tests of general behaviour a plausible code change can break; not pins of a fixed bug, duplicates, trivial or library checks.
- Checks that only confirm a specific fix go in `tests/.local/` (git-ignored, skipped by the suites) and are deleted at the end of the session.
- PHP runs in the container: `docker compose run --rm test composer test` (suite `unit`); `… vendor/bin/phpunit --testsuite live` needs `zbarimg` and `ZXingReader`, which the image has.


## Project

- Everything is in English: code, comments, commit messages, README, docs.
- The README is the overview; what concerns one symbology (options, print sizes, limits, sources) goes in its page in `docs/`.
- No dependency and no required extension; `ext-zlib` is only suggested.
- One namespace a symbology (`Qr\`, `Ean\`, `Code128\`, `DataMatrix\`, `Code39\`, `Itf\`, `Pdf417\`, `Aztec\`), UPC-A in `Ean\`; `Render\` draws any `Symbol`. The public API is `Barcode`, `Symbol`, `Label`, `Symbology`, `Qr\Level`, `Qr\Mode`, `Qr\Segment`, `Qr\Code`, `Qr\Encoder`, `Ean\Code`, `Ean\Encoder`,
  `Code128\Code`, `Code128\Encoder`, `DataMatrix\Code`, `DataMatrix\Encoder`, `DataMatrix\Shape`, `Code39\Code`, `Code39\Encoder`, `Itf\Code`, `Itf\Encoder`, `Pdf417\Code`, `Pdf417\Encoder`, `Aztec\Code`, `Aztec\Encoder` and `Render\*` but `Render\Glyphs`; everything else is `@internal`.
- Symbologies are listed by popularity everywhere: QR code, EAN, Code 128, Data Matrix, Code 39, ITF-14, PDF417, Aztec Code.
- `@internal` members of public types (`Segment::$bits`, `Mode::indicator()`, `Level::formatBits()`, …) may change in any release.
- A new symbology or renderer gets its name in `Barcode`. Nothing shared between symbologies beyond `Symbol`, `Label`, `Symbology`, `ReedSolomon` (GF(256), for `Qr\` and `DataMatrix\`) and `CheckDigit` (of GS1) before a second one needs it: the guard bars are in `Ean\`.
- Text that goes with a symbol is a `Label` in `Symbol::$labels`, never dark modules in `rows`; `Render\Glyphs` has its shapes, all of visible ASCII.
- `declare(strict_types=1);` in every file; all classes `final`, value classes `readonly`.
