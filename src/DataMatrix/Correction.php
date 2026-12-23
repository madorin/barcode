<?php

declare(strict_types=1);

namespace Madorin\Barcode\DataMatrix;

use Madorin\Barcode\ReedSolomon;

/** @internal The error correction: its blocks and their interleaving. */
final class Correction
{

    /** x⁸ + x⁵ + x³ + x² + 1, the field polynomial of the standard. */
    private const int POLYNOMIAL = 0x12D;

    static private ?ReedSolomon $reedSolomon = null;

    /**
     * @param list<int> $data the pads included; each block takes one codeword in turn
     * @param int $count the EC codewords, of all the blocks
     * @return list<int> the EC codewords that follow the data, a block in turn too
     */
    static public function codewords(array $data, int $count, int $blocks): array
    {
        $reedSolomon = self::$reedSolomon ??= new ReedSolomon(self::POLYNOMIAL, 1);
        $parts = array_fill(0, $blocks, []);
        foreach ($data as $i => $codeword) {
            $parts[$i % $blocks][] = $codeword;
        }

        // From block 1 at 144 × 144 too, where the data ends at block 8: many older encoders go on from block 9,
        // but the 2024 edition says block 1.
        $out = [];
        foreach ($parts as $block => $part) {
            foreach ($reedSolomon->codewords($part, intdiv($count, $blocks)) as $i => $codeword) {
                $out[$i * $blocks + $block] = $codeword;
            }
        }
        ksort($out);

        return $out;
    }
}
