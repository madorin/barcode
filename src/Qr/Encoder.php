<?php

declare(strict_types=1);

namespace Madorin\Barcode\Qr;

use Madorin\Barcode\Symbology;

/** QR as a Symbology: the options of Code::encode() kept in an object. */
final readonly class Encoder implements Symbology
{

    public Level $level;

    /**
     * @param Level|string $level a Level, or its letter in either case, as a config holds it
     * @throws \InvalidArgumentException for a level, a version range or a mask out of range
     */
    public function __construct(
        Level|string $level = Level::M,
        public bool $eci = false,
        public int $minVersion = 1,
        public int $maxVersion = 40,
        public ?int $mask = null,
    ) {
        $this->level = $level instanceof Level ? $level : Level::tryFrom(strtoupper($level))
            ?? throw new \InvalidArgumentException("level must be L, M, Q or H, got '$level'");
        Spec::check($minVersion, $maxVersion, $mask);
    }

    public function encode(string $data): Code
    {
        return Code::encode($data, $this->level, $this->eci, $this->minVersion, $this->maxVersion, $this->mask);
    }
}
