<?php

declare(strict_types=1);

namespace Madorin\Barcode\Qr;

enum Mode
{

    case Numeric;
    case Alphanumeric;
    case Byte;
    case Eci;

    /** @internal The 4-bit mode indicator: 1, 2, 4, 7. */
    public function indicator(): int
    {
        return match ($this) {
            self::Numeric      => 1,
            self::Alphanumeric => 2,
            self::Byte         => 4,
            self::Eci          => 7,
        };
    }

    /** @internal The width of the character count, by version: 1–9, 10–26, 27–40. */
    public function countBits(int $version): int
    {
        $range = $version <= 9 ? 0 : ($version <= 26 ? 1 : 2);

        return match ($this) {
            self::Numeric      => [10, 12, 14][$range],
            self::Alphanumeric => [9, 11, 13][$range],
            self::Byte         => [8, 16, 16][$range],
            self::Eci          => 0,
        };
    }
}
