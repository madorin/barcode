<?php

declare(strict_types=1);

namespace Madorin\Barcode;

/** @internal The check digit of GS1, one rule for all its numbers. */
final class CheckDigit
{

    /** @param string $digits those before it */
    static public function of(string $digits): string
    {
        $sum = 0;
        foreach (str_split(strrev($digits)) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 3 : 1);
        }

        return (string) ((10 - $sum % 10) % 10);
    }
}
