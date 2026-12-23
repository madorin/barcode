<?php

declare(strict_types=1);

namespace Madorin\Barcode\Qr;

use Madorin\Barcode\ReedSolomon;

/** @internal The error correction: its blocks and their interleaving. */
final class Correction
{

    /** x⁸ + x⁴ + x³ + x² + 1, the field polynomial of the standard. */
    private const int POLYNOMIAL = 0x11D;

    static private ?ReedSolomon $reedSolomon = null;

    /**
     * The data codewords cut in blocks, each with its EC codewords, interleaved as the standard orders them.
     * @param list<int> $data
     * @return list<int>
     */
    static public function interleave(array $data, int $version, Level $level): array
    {
        $blocks = Spec::BLOCKS[$level->name][$version - 1];
        $ecLen = Spec::ECC[$level->name][$version - 1];
        $total = Spec::totalCodewords($version);
        $short = $blocks - $total % $blocks;
        $shortLen = intdiv($total, $blocks) - $ecLen;
        $reedSolomon = self::$reedSolomon ??= new ReedSolomon(self::POLYNOMIAL, 0);

        $d = [];
        $e = [];
        $k = 0;
        for ($i = 0; $i < $blocks; $i++) {
            $len = $shortLen + ($i < $short ? 0 : 1);
            $d[$i] = array_slice($data, $k, $len);
            $e[$i] = $reedSolomon->codewords($d[$i], $ecLen);
            $k += $len;
        }

        $out = [];
        for ($j = 0; $j <= $shortLen; $j++) {
            for ($i = 0; $i < $blocks; $i++) {
                if ($j < $shortLen || $i >= $short) {
                    $out[] = $d[$i][$j];
                }
            }
        }
        for ($j = 0; $j < $ecLen; $j++) {
            for ($i = 0; $i < $blocks; $i++) {
                $out[] = $e[$i][$j];
            }
        }

        return $out;
    }
}
