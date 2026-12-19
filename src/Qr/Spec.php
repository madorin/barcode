<?php

declare(strict_types=1);

namespace Madorin\Barcode\Qr;

/** @internal */
final class Spec
{

    /** EC codewords a block, by level, versions 1–40. */
    public const array ECC = [
        'L' => [
            7, 10, 15, 20, 26, 18, 20, 24, 30, 18, 20, 24, 26, 30, 22, 24, 28, 30, 28, 28,
            28, 28, 30, 30, 26, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30,
        ],
        'M' => [
            10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26,
            26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28,
        ],
        'Q' => [
            13, 22, 18, 26, 18, 24, 18, 22, 20, 24, 28, 26, 24, 20, 30, 24, 28, 28, 26, 30,
            28, 30, 30, 30, 30, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30,
        ],
        'H' => [
            17, 28, 22, 16, 22, 28, 26, 26, 24, 28, 24, 28, 22, 24, 24, 30, 28, 28, 26, 28,
            30, 24, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30,
        ],
    ];

    /** EC blocks, by level, versions 1–40. */
    public const array BLOCKS = [
        'L' => [
            1, 1, 1, 1, 1, 2, 2, 2, 2, 4, 4, 4, 4, 4, 6, 6, 6, 6, 7, 8,
            8, 9, 9, 10, 12, 12, 12, 13, 14, 15, 16, 17, 18, 19, 19, 20, 21, 22, 24, 25,
        ],
        'M' => [
            1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16,
            17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49,
        ],
        'Q' => [
            1, 1, 2, 2, 4, 4, 6, 6, 8, 8, 8, 10, 12, 16, 12, 17, 16, 18, 21, 20,
            23, 23, 25, 27, 29, 34, 34, 35, 38, 40, 43, 45, 48, 51, 53, 56, 59, 62, 65, 68,
        ],
        'H' => [
            1, 1, 2, 4, 4, 4, 5, 6, 8, 8, 11, 11, 16, 16, 18, 16, 19, 21, 25, 25,
            25, 34, 30, 32, 35, 37, 40, 42, 45, 48, 51, 54, 57, 60, 63, 66, 70, 74, 77, 81,
        ],
    ];

    /** @throws \InvalidArgumentException for a version range or a mask the standard does not have */
    static public function check(int $minVersion, int $maxVersion, ?int $mask): void
    {
        if ($minVersion < 1 || $minVersion > 40) {
            throw new \InvalidArgumentException("minVersion must be 1–40, got $minVersion");
        }
        if ($maxVersion < $minVersion || $maxVersion > 40) {
            throw new \InvalidArgumentException("maxVersion must be {$minVersion}–40, got $maxVersion");
        }
        if ($mask !== null && ($mask < 0 || $mask > 7)) {
            throw new \InvalidArgumentException("mask must be 0–7 or null, got $mask");
        }
    }

    static public function size(int $version): int
    {
        return 17 + 4 * $version;
    }

    static public function totalCodewords(int $version): int
    {
        $raw = (16 * $version + 128) * $version + 64;
        if ($version >= 2) {
            $n = intdiv($version, 7) + 2;
            $raw -= (25 * $n - 10) * $n - 55;
        }
        if ($version >= 7) {
            $raw -= 36;
        }

        return intdiv($raw, 8);
    }

    static public function dataCodewords(int $version, Level $level): int
    {
        return self::totalCodewords($version)
            - self::ECC[$level->name][$version - 1] * self::BLOCKS[$level->name][$version - 1];
    }

    /** @return list<int> the centres of the alignment patterns, on either axis; none for version 1 */
    static public function alignment(int $version): array
    {
        if ($version === 1) {
            return [];
        }
        $n = intdiv($version, 7) + 2;
        $step = intdiv(8 * $version + 3 * $n + 5, 4 * $n - 4) * 2;
        $last = self::size($version) - 7;
        $centres = [6];
        for ($i = $n - 2; $i >= 0; $i--) {
            $centres[] = $last - $i * $step;
        }

        return $centres;
    }
}
