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

- Everything is in English: code, comments, commit messages, README.
- No dependency and no required extension; `ext-zlib` is only suggested.
- One namespace a symbology (`Qr\`, `DataMatrix\`, `Pdf417\`, `Aztec\`); `Render\` draws any `Symbol`. The public API is `Barcode`, `Symbol`, `Symbology`, `Qr\Level`, `Qr\Mode`, `Qr\Segment`, `Qr\Code`, `Qr\Encoder`,
  `DataMatrix\Code`, `DataMatrix\Encoder`, `DataMatrix\Shape`, `Pdf417\Code`, `Pdf417\Encoder`, `Aztec\Code`, `Aztec\Encoder` and `Render\*`; everything else is `@internal`.
- `@internal` members of public types (`Segment::$bits`, `Mode::indicator()`, `Level::formatBits()`, …) may change in any release.
- A new symbology or renderer gets its name in `Barcode`. Nothing shared between symbologies beyond `Symbol`, `Symbology` and `ReedSolomon` (GF(256), for `Qr\` and `DataMatrix\`) before a second one needs it (guard bars and the text under a linear code come with the first linear code).
- `declare(strict_types=1);` in every file; all classes `final`, value classes `readonly`.
