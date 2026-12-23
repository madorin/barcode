<?php

declare(strict_types=1);

namespace Madorin\Barcode\Aztec;

/** @internal */
final class Spec
{

    /** The symbology needs none, in modules. */
    public const int QUIET_ZONE = 0;

    private const int MAX_COMPACT = 4;

    private const int MAX_LAYERS = 32;

    /** @throws \InvalidArgumentException for an option out of range */
    static public function check(int $level, ?bool $compact, ?int $layers): void
    {
        if ($level < 5 || $level > 95) {
            throw new \InvalidArgumentException("level must be 5–95, got $level");
        }
        $most = $compact === true ? self::MAX_COMPACT : self::MAX_LAYERS;
        if ($layers !== null && ($layers < 1 || $layers > $most)) {
            throw new \InvalidArgumentException(
                "layers must be 1–$most or null" . ($compact === true ? ' when compact' : '') . ", got $layers",
            );
        }
    }

    /**
     * The sizes allowed, the smallest first, the compact one first of two as large.
     * @return non-empty-list<Size>
     */
    static public function sizes(?bool $compact, ?int $layers): array
    {
        $sizes = [];
        foreach ([true, false] as $format) {
            if ($compact === null || $compact === $format) {
                $most = $format ? self::MAX_COMPACT : self::MAX_LAYERS;
                for ($n = $layers ?? 1; $n <= ($layers ?? $most) && $n <= $most; $n++) {
                    $sizes[] = new Size($format, $n);
                }
            }
        }
        usort($sizes, fn (Size $a, Size $b) => $a->side <=> $b->side);

        return $sizes;
    }
}
