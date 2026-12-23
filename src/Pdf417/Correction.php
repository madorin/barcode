<?php

declare(strict_types=1);

namespace Madorin\Barcode\Pdf417;

/** @internal Reed-Solomon error correction over GF(929), the whole symbol as one block. */
final class Correction
{

    private const int PRIME = 929;

    /** A primitive root of the field; the generator has the roots 3¹, 3², … */
    private const int ROOT = 3;

    /** @var array<int, list<int>> */
    static private array $generators = [];

    /**
     * @param list<int> $data the length, the data and the pads
     * @return list<int> the 2^(level+1) codewords that follow them
     */
    static public function codewords(array $data, int $level): array
    {
        $degree = Spec::correctionCodewords($level);
        $generator = self::$generators[$degree] ??= self::generator($degree);
        $count = count($data);
        $rest = [...$data, ...array_fill(0, $degree, 0)];
        for ($i = 0; $i < $count; $i++) {
            $factor = $rest[$i] % self::PRIME;
            // Reduced only here: at most 512 products under 929² add up in a cell, less than 2³¹.
            $at = $i;
            foreach ($generator as $coefficient) {
                $rest[++$at] += $factor * $coefficient;
            }
        }

        return array_map(
            fn (int $r) => (self::PRIME - $r % self::PRIME) % self::PRIME,
            array_slice($rest, $count),
        );
    }

    /** @return list<int> the coefficients of (x − 3¹)(x − 3²)…(x − 3^degree), negated, the leading one left out */
    static private function generator(int $degree): array
    {
        $result = [1];
        $root = 1;
        for ($n = 1; $n <= $degree; $n++) {
            $root = $root * self::ROOT % self::PRIME;
            $negative = self::PRIME - $root;
            $result[$n] = 0;
            for ($j = $n; $j > 0; $j--) {
                $result[$j] = ($result[$j] + $negative * $result[$j - 1]) % self::PRIME;
            }
        }

        return array_map(fn (int $c) => (self::PRIME - $c) % self::PRIME, array_slice($result, 1));
    }
}
