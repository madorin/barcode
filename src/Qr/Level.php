<?php

declare(strict_types=1);

namespace Madorin\Barcode\Qr;

/** The error correction level: the share of the code that can be restored. Backed by its letter. */
enum Level: string
{

    case L = 'L';   // ~7%
    case M = 'M';   // ~15%
    case Q = 'Q';   // ~25%
    case H = 'H';   // ~30%

    /** @internal The two bits of the level in the format information: L 1, M 0, Q 3, H 2. */
    public function formatBits(): int
    {
        return match ($this) {
            self::L => 1,
            self::M => 0,
            self::Q => 3,
            self::H => 2,
        };
    }
}
