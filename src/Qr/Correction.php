<?php

declare(strict_types=1);

namespace Madorin\Barcode\Qr;

/** @internal Reed-Solomon error correction over GF(256). */
final class Correction
{

    /** x⁸ + x⁴ + x³ + x² + 1, the field polynomial of the standard. */
    private const int POLYNOMIAL = 0x11D;

    /** @var array<int, list<int>> */
    static private array $divisors = [];

    /** @var array<int, int> */
    static private array $exp = [];

    /** @var array<int, int> */
    static private array $log = [];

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
        $divisor = self::divisor($ecLen);

        $d = [];
        $e = [];
        $k = 0;
        for ($i = 0; $i < $blocks; $i++) {
            $len = $shortLen + ($i < $short ? 0 : 1);
            $d[$i] = array_slice($data, $k, $len);
            $e[$i] = self::remainder($d[$i], $divisor);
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

    /** @return list<int> the logarithms of the coefficients of (x − 2⁰)(x − 2¹)…(x − 2^(degree−1)), the leading one left out */
    static private function divisor(int $degree): array
    {
        if (isset(self::$divisors[$degree])) {
            return self::$divisors[$degree];
        }
        if (self::$exp === []) {
            self::tables();
        }
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;
        for ($n = 0; $n < $degree; $n++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::multiply($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::multiply($root, 2);
        }

        // No coefficient of these generators is zero, so each has a logarithm.
        return self::$divisors[$degree] = array_map(fn (int $c) => self::$log[$c], $result);
    }

    /**
     * @param list<int> $data
     * @param list<int> $divisor the logarithms of its coefficients
     * @return list<int>
     */
    static private function remainder(array $data, array $divisor): array
    {
        $exp = self::$exp;
        $log = self::$log;
        $degree = count($divisor);
        $result = array_fill(0, $degree, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($result);
            $result[] = 0;
            if ($factor === 0) {
                continue;
            }
            $shift = $log[$factor];
            for ($i = 0; $i < $degree; $i++) {
                $result[$i] ^= $exp[$divisor[$i] + $shift];
            }
        }

        return $result;
    }

    static private function multiply(int $x, int $y): int
    {
        return $x === 0 || $y === 0 ? 0 : self::$exp[self::$log[$x] + self::$log[$y]];
    }

    /** Powers of 2 in the field, twice over so a sum of two logarithms needs no modulo, and their logarithms. */
    static private function tables(): void
    {
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            self::$exp[$i] = self::$exp[$i + 255] = $x;
            self::$log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= self::POLYNOMIAL;
            }
        }
    }
}
