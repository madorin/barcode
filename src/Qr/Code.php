<?php

declare(strict_types=1);

namespace Madorin\Barcode\Qr;

use Madorin\Barcode\Symbol;

/** A QR symbol: the matrix of dark and light modules, without the quiet zone. */
final readonly class Code implements Symbol
{

    private const string PAD = '1110110000010001';

    /** What the standard asks, in modules. */
    private const int QUIET_ZONE = 4;

    /** modules a side: 17 + 4 × version */
    public int $width;

    public int $height;

    public int $quietZone;

    /** none: the text of a 2D code is not shown */
    public array $labels;

    /**
     * @param list<string> $rows a string a row, $width characters, '1' a dark module
     */
    private function __construct(
        /** 1–40 */
        public int $version,
        public Level $level,
        /** 0–7, the one applied */
        public int $mask,
        public array $rows,
    ) {
        $this->width = $this->height = Spec::size($version);
        $this->quietZone = self::QUIET_ZONE;
        $this->labels = [];
    }

    /**
     * The code of a text, in the mode it fits: Code::of(Segment::text($data, $eci), …).
     * @throws \LengthException when the data does not fit $maxVersion at $level
     * @throws \InvalidArgumentException
     */
    static public function encode(string $data, Level $level = Level::M, bool $eci = false,
                                  int $minVersion = 1, int $maxVersion = 40, ?int $mask = null): self
    {
        return self::of(Segment::text($data, $eci), $level, $minVersion, $maxVersion, $mask);
    }

    /**
     * @param list<Segment> $segments in the order they are read
     * @param int $minVersion the smallest version that fits is used, from this one up
     * @param ?int $mask 0–7 to force one; null picks the one with the lowest penalty
     * @throws \LengthException when the segments do not fit $maxVersion at $level
     * @throws \InvalidArgumentException
     */
    static public function of(array $segments, Level $level = Level::M,
                              int $minVersion = 1, int $maxVersion = 40, ?int $mask = null): self
    {
        Spec::check($minVersion, $maxVersion, $mask);
        foreach ($segments as $i => $segment) {
            if (!$segment instanceof Segment) {
                throw new \InvalidArgumentException("segments[$i] must be a Segment, got " . get_debug_type($segment));
            }
        }

        [$version, $capacity] = self::fit($segments, $level, $minVersion, $maxVersion);

        $bits = '';
        foreach ($segments as $segment) {
            $width = $segment->mode->countBits($version);
            $bits .= sprintf('%04b', $segment->mode->indicator())
                . ($width > 0 ? sprintf("%0{$width}b", $segment->count) : '')
                . $segment->bits;
        }
        $bits .= str_repeat('0', min(4, $capacity - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
        $bits .= substr(str_repeat(self::PAD, intdiv($capacity, 16) + 1), 0, $capacity - strlen($bits));

        $data = array_map(bindec(...), str_split($bits, 8));
        $grid = new Grid($version, $level);
        $grid->place(Correction::interleave($data, $version, $level));
        $mask = $grid->mask($mask);

        return new self($version, $level, $mask, $grid->rows());
    }

    public function dark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->width && $y < $this->height && $this->rows[$y][$x] === '1';
    }

    /**
     * @param list<Segment> $segments
     * @return array{int, int} the version and its capacity in bits
     */
    static private function fit(array $segments, Level $level, int $minVersion, int $maxVersion): array
    {
        for ($version = $minVersion; $version <= $maxVersion; $version++) {
            $capacity = Spec::dataCodewords($version, $level) * 8;
            $used = 0;
            $fits = true;
            foreach ($segments as $segment) {
                $width = $segment->mode->countBits($version);
                $fits = $fits && $segment->count < 1 << $width;
                $used += 4 + $width + strlen($segment->bits);
            }
            if ($fits && $used <= $capacity) {
                return [$version, $capacity];
            }
        }

        throw new \LengthException("data too long: $used bits, version $maxVersion at level $level->name holds $capacity");
    }
}
