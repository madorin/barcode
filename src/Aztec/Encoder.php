<?php

declare(strict_types=1);

namespace Madorin\Barcode\Aztec;

use Madorin\Barcode\Symbology;

/** Aztec Code as a Symbology: the options of Code::encode() kept in an object. */
final readonly class Encoder implements Symbology
{

    /** @throws \InvalidArgumentException for an option out of range */
    public function __construct(
        public int $level = 23,
        public bool $eci = false,
        public ?bool $compact = null,
        public ?int $layers = null,
    ) {
        Spec::check($level, $compact, $layers);
    }

    public function encode(string $data): Code
    {
        return Code::encode($data, $this->level, $this->eci, $this->compact, $this->layers);
    }
}
