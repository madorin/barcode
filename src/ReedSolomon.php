<?php

declare(strict_types=1);

namespace Madorin\Barcode;

/** @internal Reed-Solomon error correction over GF(256), for the symbologies whose codewords are bytes. */
final class ReedSolomon
{

    /** @var array<int, list<int>> */
    private array $divisors = [];

    /** @var array<int, array<int, string>> by degree and factor: the generator multiplied, a byte a coefficient */
    private array $multiples = [];

    /** @var array<int, int> */
    private array $exp = [];

    /** @var array<int, int> */
    private array $log = [];

    /**
     * @param int $polynomial the one of the field, which must have 2 as a primitive root
     * @param int $firstRoot the exponent of the first root of the generators: 2^$firstRoot, then the powers after it
     */
    public function __construct(int $polynomial, private readonly int $firstRoot)
    {
        // Powers of 2 twice over, so a sum of two logarithms needs no modulo.
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $this->exp[$i] = $this->exp[$i + 255] = $x;
            $this->log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= $polynomial;
            }
        }
    }

    /**
     * @param list<int> $data
     * @return list<int> the $degree codewords that follow them
     */
    public function codewords(array $data, int $degree): array
    {
        $this->multiples[$degree] ??= [];
        $multiples = &$this->multiples[$degree];
        $rest = str_repeat("\0", $degree);
        foreach ($data as $byte) {
            $factor = $byte ^ ord($rest[0]);
            $rest = substr($rest, 1) . "\0";
            if ($factor !== 0) {
                $rest ^= $multiples[$factor] ??= $this->multiple($degree, $factor);
            }
        }

        return array_values(unpack('C*', $rest));
    }

    private function multiple(int $degree, int $factor): string
    {
        $exp = $this->exp;
        $shift = $this->log[$factor];
        $bytes = '';
        foreach ($this->divisors[$degree] ??= $this->divisor($degree) as $coefficient) {
            $bytes .= chr($exp[$coefficient + $shift]);
        }

        return $bytes;
    }

    /** @return list<int> the logarithms of the coefficients of the generator of that degree, the leading one left out */
    private function divisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = $this->exp[$this->firstRoot];
        for ($n = 0; $n < $degree; $n++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = $this->multiply($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = $this->multiply($root, 2);
        }

        // No coefficient of the generators in use is zero, so each has a logarithm.
        return array_map(fn (int $c) => $this->log[$c], $result);
    }

    private function multiply(int $x, int $y): int
    {
        return $x === 0 || $y === 0 ? 0 : $this->exp[$this->log[$x] + $this->log[$y]];
    }
}
