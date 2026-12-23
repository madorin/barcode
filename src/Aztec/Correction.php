<?php

declare(strict_types=1);

namespace Madorin\Barcode\Aztec;

/** @internal Reed-Solomon error correction over the fields of 4 to 12 bits, the whole message as one block. */
final class Correction
{

    /** Bits of a codeword => the polynomial of the field; 2 is a primitive root of each. */
    private const array POLYNOMIALS = [4 => 0x13, 6 => 0x43, 8 => 0x12D, 10 => 0x409, 12 => 0x1069];

    /** @var array<int, array{list<int>, array<int, int>}> by bits, the powers of 2 and the logarithms */
    static private array $fields = [];

    /**
     * @param list<int> $data
     * @param int $bits of a codeword: 4, 6, 8, 10 or 12
     * @return list<int> the $count codewords that follow them
     */
    static public function codewords(array $data, int $count, int $bits): array
    {
        [$exp, $log] = self::$fields[$bits] ??= self::field($bits);
        $generator = self::generator($count, $exp, $log);
        $multiple = function (int $factor) use ($exp, $log, $generator): string {
            $shift = $log[$factor];
            $coefficients = [];
            foreach ($generator as $coefficient) {
                $coefficients[] = $exp[$coefficient + $shift];
            }

            return pack('n*', ...$coefficients);
        };

        // The multiple by a factor is the one by its low 6 bits XOR the one by the others: 126 to make at most, not 4095.
        $multiples = [];
        $rest = str_repeat("\0\0", $count);
        foreach ($data as $codeword) {
            $factor = $codeword ^ (ord($rest[0]) << 8 | ord($rest[1]));
            $rest = substr($rest, 2) . "\0\0";
            $low = $factor & 0x3F;
            $high = $factor ^ $low;
            if ($low !== 0) {
                $rest ^= $multiples[$low] ??= $multiple($low);
            }
            if ($high !== 0) {
                $rest ^= $multiples[$high] ??= $multiple($high);
            }
        }

        return array_values(unpack('n*', $rest));
    }

    /** @return array{list<int>, array<int, int>} */
    static private function field(int $bits): array
    {
        // Powers of 2 twice over, so a sum of two logarithms needs no modulo.
        $exp = $log = [];
        $order = (1 << $bits) - 1;
        $x = 1;
        for ($i = 0; $i < $order; $i++) {
            $exp[] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x > $order) {
                $x ^= self::POLYNOMIALS[$bits];
            }
        }

        return [[...$exp, ...$exp], $log];
    }

    /**
     * By the q-binomial theorem, as the roots are consecutive powers: each coefficient is the one before it times
     * 2^k (2^(count − k + 1) − 1) / (2^k − 1), so none is zero.
     * @param list<int> $exp
     * @param array<int, int> $log
     * @return list<int> the logarithms of the coefficients of (x − 2¹)(x − 2²)…(x − 2^count), the leading one left out
     */
    static private function generator(int $count, array $exp, array $log): array
    {
        $order = count($log);
        $last = 0;
        $result = [];
        for ($k = 1; $k <= $count; $k++) {
            $last = ($last + $k + $log[$exp[$count - $k + 1] ^ 1] - $log[$exp[$k] ^ 1] + $order) % $order;
            $result[] = $last;
        }

        return $result;
    }
}
